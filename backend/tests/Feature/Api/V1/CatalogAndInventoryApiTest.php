<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogAndInventoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_crud_categories_and_blocks_deleting_non_empty_category(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'products_count']]]);

        $created = $this->withToken($token)->postJson('/api/v1/categories', [
            'name' => 'Camilan Pedas',
        ])->assertCreated()->assertJsonPath('data.name', 'Camilan Pedas');

        $catId = $created->json('data.id');

        $this->withToken($token)->putJson("/api/v1/categories/{$catId}", [
            'name' => 'Camilan Gurih',
        ])->assertOk()->assertJsonPath('data.name', 'Camilan Gurih');

        // Kategori berisi produk wajib ditolak 422
        $usedCategory = Category::forRestaurant($restaurant)->has('products')->firstOrFail();
        $this->withToken($token)->deleteJson("/api/v1/categories/{$usedCategory->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');

        $this->withToken($token)->deleteJson("/api/v1/categories/{$catId}")
            ->assertOk();
    }

    public function test_owner_can_crud_products_with_multipart_photo_and_update_recipes(): void
    {
        Storage::fake('public');
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $category = Category::forRestaurant($restaurant)->firstOrFail();
        $ingredient = Ingredient::forRestaurant($restaurant)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $photo = UploadedFile::fake()->image('geprek-sambal-matah.jpg', 400, 400);

        $created = $this->withToken($token)->post('/api/v1/products', [
            'name' => 'Ayam Geprek Sambal Matah',
            'category_id' => $category->id,
            'description' => 'Menu baru segar',
            'selling_price' => 24000,
            'packaging_cost' => 1500,
            'batch_portions' => 1,
            'target_margin_percent' => 35,
            'photo' => $photo,
        ], ['Accept' => 'application/json'])->assertCreated();

        $productId = $created->json('data.id');
        $imageUrl = (string) $created->json('data.image_url');
        $this->assertTrue(str_starts_with($imageUrl, 'http://') || str_starts_with($imageUrl, 'https://'));

        // Update via POST _method=PUT (multipart untuk Flutter)
        $newPhoto = UploadedFile::fake()->image('geprek-updated.png', 400, 400);
        $this->withToken($token)->post("/api/v1/products/{$productId}", [
            '_method' => 'PUT',
            'name' => 'Ayam Geprek Sambal Matah Spesial',
            'category_id' => $category->id,
            'selling_price' => 26000,
            'packaging_cost' => 2000,
            'batch_portions' => 1,
            'target_margin_percent' => 40,
            'photo' => $newPhoto,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ayam Geprek Sambal Matah Spesial')
            ->assertJsonPath('data.selling_price', 26000);

        // Toggle aktif
        $this->withToken($token)->patchJson("/api/v1/products/{$productId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Update resep BOM (merge duplikat ingredient)
        $this->withToken($token)->putJson("/api/v1/products/{$productId}/recipes", [
            'recipes' => [
                ['ingredient_id' => $ingredient->id, 'quantity' => 100],
                ['ingredient_id' => $ingredient->id, 'quantity' => 50],
            ],
        ])->assertOk()
            ->assertJsonPath('data.recipes.0.quantity', 150)
            ->assertJsonPath('data.hpp_metrics.hpp', fn ($v): bool => is_numeric($v) && $v > 0);

        $this->withToken($token)->getJson("/api/v1/products/{$productId}")
            ->assertOk()
            ->assertJsonPath('data.id', $productId);

        $this->withToken($token)->deleteJson("/api/v1/products/{$productId}")
            ->assertOk();

        $this->assertSoftDeleted('products', ['id' => $productId]);
    }

    public function test_owner_can_crud_ingredients_with_unit_conversion_and_stock_opname(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/ingredients?filter=alerts')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['alerts' => ['low_stock', 'price_spikes']]]);

        // Simpan dalam satuan input kg -> tersimpan sebagai gram
        $created = $this->withToken($token)->postJson('/api/v1/ingredients', [
            'name' => 'Gula Aren Organik',
            'brand' => 'Aren Nusantara',
            'unit' => 'gram',
            'input_unit' => 'kg',
            'stock' => 2,
            'minimum_stock' => 0.5,
            'current_price' => 40000,
            'waste_rate_percent' => 0,
            'quality_score' => 9,
        ])->assertCreated()
            ->assertJsonPath('data.stock', 2000)
            ->assertJsonPath('data.minimum_stock', 500)
            ->assertJsonPath('data.current_price', 40);

        $ingId = $created->json('data.id');

        $this->withToken($token)->postJson("/api/v1/ingredients/{$ingId}/stock-price", [
            'stock_delta' => 1,
            'new_price' => 48000,
            'input_unit' => 'kg',
        ])->assertOk()
            ->assertJsonPath('data.stock', 3000)
            ->assertJsonPath('data.current_price', 48)
            ->assertJsonPath('data.is_price_spike', true);

        $this->withToken($token)->postJson("/api/v1/ingredients/{$ingId}/adjust-stock", [
            'actual_stock' => 2.5,
            'input_unit' => 'kg',
        ])->assertOk()
            ->assertJsonPath('data.stock', 2500);

        // Bahan yang dipakai di resep tidak boleh dihapus
        $usedIngredient = Ingredient::forRestaurant($restaurant)->has('recipes')->firstOrFail();
        $this->withToken($token)->deleteJson("/api/v1/ingredients/{$usedIngredient->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ingredient');

        $this->withToken($token)->deleteJson("/api/v1/ingredients/{$ingId}")
            ->assertOk();
    }

    public function test_cross_tenant_catalog_and_inventory_mutations_return_403(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $category = Category::forRestaurant($restaurant)->firstOrFail();
        $product = Product::forRestaurant($restaurant)->firstOrFail();
        $ingredient = Ingredient::forRestaurant($restaurant)->firstOrFail();

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Sari']);
        $otherToken = $otherOwner->createToken('other')->plainTextToken;

        $this->withToken($otherToken)->putJson("/api/v1/categories/{$category->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->withToken($otherToken)->getJson("/api/v1/products/{$product->id}")->assertForbidden();
        $this->withToken($otherToken)->patchJson("/api/v1/products/{$product->id}/toggle")->assertForbidden();
        $this->withToken($otherToken)->getJson("/api/v1/ingredients/{$ingredient->id}")->assertForbidden();
        $this->withToken($otherToken)->postJson("/api/v1/ingredients/{$ingredient->id}/adjust-stock", ['actual_stock' => 10])->assertForbidden();
    }
}
