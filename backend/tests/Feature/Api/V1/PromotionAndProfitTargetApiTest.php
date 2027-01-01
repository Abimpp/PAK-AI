<?php

namespace Tests\Feature\Api\V1;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionAndProfitTargetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_crud_and_toggle_promotions_with_filters(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $products = Product::forRestaurant($restaurant)->where('is_active', true)->take(2)->get();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/promotions?status=all&source=all')
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'counts' => ['active', 'scheduled', 'ended'],
                    'ai_quota' => ['pending_count', 'max_slots', 'remaining_slots'],
                ],
            ]);

        $created = $this->withToken($token)->postJson('/api/v1/promotions', [
            'name' => 'Paket Hemat Sore',
            'description' => 'Promo khusus jam sore',
            'type' => 'bundling',
            'promo_price' => 21000,
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(14)->toDateString(),
            'items' => [
                ['product_id' => $products[0]->id, 'quantity' => 1, 'item_role' => 'item'],
                ['product_id' => $products[1]->id, 'quantity' => 1, 'item_role' => 'item'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Paket Hemat Sore')
            ->assertJsonPath('data.source', 'manual')
            ->assertJsonPath('data.status', 'approved');

        $promoId = $created->json('data.id');

        $this->withToken($token)->getJson("/api/v1/promotions/{$promoId}")
            ->assertOk()
            ->assertJsonPath('data.id', $promoId);

        $this->withToken($token)->putJson("/api/v1/promotions/{$promoId}", [
            'name' => 'Paket Hemat Sore Baru',
            'type' => 'bundling',
            'promo_price' => 22000,
            'items' => [
                ['product_id' => $products[0]->id, 'quantity' => 1, 'item_role' => 'item'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Paket Hemat Sore Baru')
            ->assertJsonPath('data.promo_price', 22000);

        $this->withToken($token)->patchJson("/api/v1/promotions/{$promoId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.status', 'ended');

        $this->withToken($token)->deleteJson("/api/v1/promotions/{$promoId}")
            ->assertOk();
    }

    public function test_owner_can_get_and_save_profit_target(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/profit-targets')
            ->assertOk()
            ->assertJsonStructure(['data' => ['active_target', 'history']]);

        $this->withToken($token)->postJson('/api/v1/profit-targets', [
            'target_amount' => 25000000,
            'start_date' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
            'end_date' => now('Asia/Jakarta')->endOfMonth()->toDateString(),
        ])->assertOk()
            ->assertJsonPath('data.target_amount', 25000000);

        // Tenant baru tanpa target sebelumnya -> 201 Created
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Sari']);
        $otherToken = $otherOwner->createToken('other')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->postJson('/api/v1/profit-targets', [
            'target_amount' => 8000000,
            'start_date' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
            'end_date' => now('Asia/Jakarta')->endOfMonth()->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('data.target_amount', 8000000);
    }

    public function test_cross_tenant_promotion_mutations_return_403(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $promo = Promotion::forRestaurant($restaurant)->firstOrFail();

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Sari']);
        $otherToken = $otherOwner->createToken('other')->plainTextToken;

        $this->withToken($otherToken)->getJson("/api/v1/promotions/{$promo->id}")->assertForbidden();
        $this->withToken($otherToken)->patchJson("/api/v1/promotions/{$promo->id}/toggle")->assertForbidden();
        $this->withToken($otherToken)->deleteJson("/api/v1/promotions/{$promo->id}")->assertForbidden();
    }
}
