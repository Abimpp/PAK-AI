<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_ingredients_table_alerts_and_critical_filter(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/ingredients')
            ->assertOk()
            ->assertSee('Stok Bahan Baku &amp; Riwayat Harga', false)
            ->assertSee('Cabai Rawit Merah')
            ->assertSee('Minyak Goreng')
            ->assertSee('Filter Stok Kritis');

        $this->actingAs($owner)->get('/ingredients?filter=alerts')
            ->assertOk()
            ->assertSee('Minyak Goreng')
            ->assertSee('Tampilkan Semua Bahan');
    }

    public function test_owner_can_create_update_stock_price_and_adjust_physical_stock(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        // Create in kg -> converted to gram
        $this->actingAs($owner)
            ->post('/ingredients', [
                'name' => 'Bawang Putih Kating',
                'brand' => 'Pasar Induk',
                'unit' => 'gram',
                'input_unit' => 'kg',
                'stock' => 3,
                'minimum_stock' => 1,
                'current_price' => 42000,
                'waste_rate_percent' => 8,
                'quality_score' => 8.5,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $ing = Ingredient::forRestaurant($restaurant)->where('name', 'Bawang Putih Kating')->firstOrFail();
        $this->assertEquals(3000.0, (float) $ing->stock);
        $this->assertEquals(1000.0, (float) $ing->minimum_stock);
        $this->assertEquals(42.0, (float) $ing->current_price);
        $this->assertSame(1, IngredientPriceHistory::where('ingredient_id', $ing->id)->count());

        // Update stock (+2 kg) & price (Rp 50.000/kg)
        $this->actingAs($owner)
            ->post("/ingredients/{$ing->id}/stock-price", [
                'input_unit' => 'kg',
                'stock_delta' => 2,
                'new_price' => 50000,
            ])
            ->assertRedirect();

        $ing->refresh();
        $this->assertEquals(5000.0, (float) $ing->stock);
        $this->assertEquals(50.0, (float) $ing->current_price);
        $this->assertSame(2, IngredientPriceHistory::where('ingredient_id', $ing->id)->count());

        // Stock opname (1.5 kg -> 1500 gram)
        $this->actingAs($owner)
            ->post("/ingredients/{$ing->id}/adjust-stock", [
                'input_unit' => 'kg',
                'actual_stock' => 1.5,
            ])
            ->assertRedirect();

        $this->assertEquals(1500.0, (float) $ing->refresh()->stock);

        // Delete unused ingredient succeeds
        $this->actingAs($owner)
            ->delete("/ingredients/{$ing->id}")
            ->assertRedirect(route('ingredients.index'));

        $this->assertSoftDeleted('ingredients', ['id' => $ing->id]);
    }

    public function test_deleting_used_ingredient_is_blocked_and_cross_tenant_is_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $cabai = Ingredient::forRestaurant($restaurant)->where('name', 'Cabai Rawit Merah')->firstOrFail();

        // Still referenced in recipes -> blocked with error
        $this->actingAs($owner)
            ->delete("/ingredients/{$cabai->id}")
            ->assertSessionHasErrors('ingredient');

        // Cross-tenant rejected 403
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)
            ->post("/ingredients/{$cabai->id}/adjust-stock", [
                'input_unit' => 'kg',
                'actual_stock' => 10,
            ])
            ->assertForbidden();
    }
}
