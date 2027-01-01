<?php

namespace Tests\Feature;

use App\Enums\PromotionSource;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Catalog\HppCalculatorService;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiStrategyScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_profit_target_decoy_happy_hour_and_price_evaluations(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/ai/strategy')
            ->assertOk()
            ->assertSee('Target Profit Bulanan')
            ->assertSee('Strategi Decoy Product')
            ->assertSee('DECOY PRODUCT')
            ->assertSee('TARGET UTAMA AI')
            ->assertSee('Strategi Promo Jam Sepi')
            ->assertSee('Evaluasi Harga Menu');
    }

    public function test_owner_can_update_target_apply_decoy_bundle_and_stale_checked_price(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        // Update Profit Target
        $this->actingAs($owner)
            ->post('/ai/strategy/target', [
                'target_amount' => 20000000,
                'start_date' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
                'end_date' => now('Asia/Jakarta')->endOfMonth()->toDateString(),
            ])
            ->assertRedirect(route('ai.strategy'));

        $target = ProfitTarget::forRestaurant($restaurant)->latest('end_date')->firstOrFail();
        $this->assertEquals(20000000.0, (float) $target->target_amount);

        // Apply Decoy Bundle -> creates Promotion source=ai
        $geprek = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->firstOrFail();
        $esTeh = Product::forRestaurant($restaurant)->where('name', 'Es Teh Manis')->firstOrFail();

        $this->actingAs($owner)
            ->post('/ai/strategy/apply-bundle', [
                'name' => 'Paket Komplit Juara (Decoy AI)',
                'type' => 'decoy',
                'promo_price' => 27000,
                'items' => [
                    ['product_id' => $geprek->id, 'quantity' => 1, 'item_role' => 'target'],
                    ['product_id' => $esTeh->id, 'quantity' => 1, 'item_role' => 'item'],
                ],
            ])
            ->assertRedirect(route('ai.strategy'));

        $promo = Promotion::forRestaurant($restaurant)->where('name', 'Paket Komplit Juara (Decoy AI)')->first();
        $this->assertNotNull($promo);
        $this->assertSame(PromotionSource::Ai, $promo->source);

        // Stale-check price adjustment: drifted snapshot rejected!
        $mozza = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Keju Mozza')->firstOrFail();
        $liveHpp = app(HppCalculatorService::class)->calculateProduct($mozza)['hpp'];

        $this->actingAs($owner)
            ->from('/ai/strategy')
            ->post("/ai/strategy/apply-price/{$mozza->id}", [
                'new_price' => 26000,
                'cost_snapshot' => round($liveHpp * 0.5, 2), // 50% drift -> stale!
            ])
            ->assertSessionHasErrors('price');

        // Matching snapshot passes stale-check and updates price
        $this->actingAs($owner)
            ->post("/ai/strategy/apply-price/{$mozza->id}", [
                'new_price' => 26000,
                'cost_snapshot' => $liveHpp,
            ])
            ->assertRedirect(route('ai.strategy'));

        $this->assertEquals(26000.0, (float) $mozza->refresh()->selling_price);

        // Cross-tenant rejected 403
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);
        $this->actingAs($otherOwner)
            ->post("/ai/strategy/apply-price/{$mozza->id}", ['new_price' => 30000])
            ->assertForbidden();
    }
}
