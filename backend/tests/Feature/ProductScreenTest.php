<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_products_with_hpp_margin_and_category_filter(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $minuman = Category::forRestaurant($restaurant)->where('name', 'Minuman')->firstOrFail();

        $this->actingAs($owner)->get('/products')
            ->assertOk()
            ->assertSee('Produk &amp; Resep Menu', false)
            ->assertSee('Ayam Geprek Original')
            ->assertSee('Es Teh Manis')
            ->assertSee('Atur Resep')
            ->assertSee('Kelola Kategori');

        $this->actingAs($owner)->get("/products?category={$minuman->id}")
            ->assertOk()
            ->assertSee('Es Teh Manis')
            ->assertDontSee('Ayam Geprek Original');
    }

    public function test_owner_can_manage_categories_products_photos_toggle_and_recipes(): void
    {
        Storage::fake('public');
        $this->seed(SerbaiSeeder::class);

        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $ayam = Ingredient::forRestaurant($restaurant)->where('name', 'Ayam Potong Segar')->firstOrFail();
        $cabai = Ingredient::forRestaurant($restaurant)->where('name', 'Cabai Rawit Merah')->firstOrFail();

        // Create category
        $this->actingAs($owner)
            ->post('/categories', ['name' => 'Menu Spesial'])
            ->assertRedirect(route('products.index'));

        $category = Category::forRestaurant($restaurant)->where('name', 'Menu Spesial')->firstOrFail();

        // Create product with fake photo upload (no GD required)
        $photo = UploadedFile::fake()->create('geprek-ijo.jpg', 120, 'image/jpeg');

        $this->actingAs($owner)
            ->post('/products', [
                'name' => 'Ayam Geprek Sambal Ijo',
                'category_id' => $category->id,
                'selling_price' => 22000,
                'packaging_cost' => 1000,
                'batch_portions' => 1,
                'target_margin_percent' => 35,
                'photo' => $photo,
            ])
            ->assertRedirect();

        $product = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Sambal Ijo')->firstOrFail();
        $this->assertNotNull($product->image_url);

        // Update BOM recipes
        $this->actingAs($owner)
            ->put("/products/{$product->id}/recipes", [
                'recipes' => [
                    ['ingredient_id' => $ayam->id, 'quantity' => 140],
                    ['ingredient_id' => $cabai->id, 'quantity' => 20],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, Recipe::where('product_id', $product->id)->count());

        // Toggle active status
        $this->actingAs($owner)
            ->patch("/products/{$product->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($product->refresh()->is_active);

        // Deleting non-empty category is blocked
        $this->actingAs($owner)
            ->delete("/categories/{$category->id}")
            ->assertSessionHasErrors('category');

        // Delete product then delete now-empty category
        $this->actingAs($owner)->delete("/products/{$product->id}")->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->actingAs($owner)->delete("/categories/{$category->id}")->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_cross_tenant_product_and_recipe_mutations_are_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $product = Product::forRestaurant($restaurant)->firstOrFail();

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)
            ->patch("/products/{$product->id}/toggle")
            ->assertForbidden();

        $this->actingAs($otherOwner)
            ->put("/products/{$product->id}/recipes", ['recipes' => []])
            ->assertForbidden();
    }
}
