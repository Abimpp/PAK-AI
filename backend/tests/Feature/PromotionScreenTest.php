<?php

namespace Tests\Feature;

use App\Enums\PromotionStatus;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_promotions_summary_ai_shortcut_and_filters(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/promotions')
            ->assertOk()
            ->assertSee('Promo &amp; Bundling Produk', false)
            ->assertSee('4 / 5 Usulan Promo AI Menunggu Persetujuan')
            ->assertSee('Paket Hemat Siang — Geprek Original &amp; Es Teh', false)
            ->assertSee('Promo Akhir Pekan Ramean');

        $this->actingAs($owner)->get('/promotions?source=manual')
            ->assertOk()
            ->assertSee('Promo Akhir Pekan Ramean')
            ->assertDontSee('Paket Hemat Siang — Geprek Original &amp; Es Teh', false);
    }

    public function test_owner_can_create_update_toggle_and_delete_promotion(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $geprek = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->firstOrFail();
        $esJeruk = Product::forRestaurant($restaurant)->where('name', 'Es Jeruk Segar')->firstOrFail();

        $this->actingAs($owner)
            ->post('/promotions', [
                'name' => 'Paket Sore Segar',
                'type' => 'bundling',
                'description' => 'Bundling hemat sore.',
                'promo_price' => 22000,
                'start_date' => now('Asia/Jakarta')->toDateString(),
                'end_date' => now('Asia/Jakarta')->addDays(14)->toDateString(),
                'items' => [
                    ['product_id' => $geprek->id, 'quantity' => 1, 'item_role' => 'item'],
                    ['product_id' => $esJeruk->id, 'quantity' => 1, 'item_role' => 'item'],
                ],
            ])
            ->assertRedirect(route('promotions.index'))
            ->assertSessionHas('status');

        $promo = Promotion::forRestaurant($restaurant)->where('name', 'Paket Sore Segar')->firstOrFail();
        $this->assertEquals(22000.0, (float) $promo->promo_price);
        $this->assertSame(2, $promo->details()->count());

        // Toggle off -> Ended
        $this->actingAs($owner)
            ->patch("/promotions/{$promo->id}/toggle")
            ->assertRedirect();
        $this->assertSame(PromotionStatus::Ended, $promo->refresh()->status);

        // Update price & name
        $this->actingAs($owner)
            ->put("/promotions/{$promo->id}", [
                'name' => 'Paket Sore Segar Baru',
                'type' => 'bundling',
                'promo_price' => 21000,
                'items' => [
                    ['product_id' => $geprek->id, 'quantity' => 1],
                    ['product_id' => $esJeruk->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('promotions.index'));

        $this->assertSame('Paket Sore Segar Baru', $promo->refresh()->name);
        $this->assertEquals(21000.0, (float) $promo->promo_price);

        // Delete
        $this->actingAs($owner)->delete("/promotions/{$promo->id}")->assertRedirect(route('promotions.index'));
        $this->assertDatabaseMissing('promotions', ['id' => $promo->id]);
    }

    public function test_cross_tenant_promotion_mutations_are_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $promo = Promotion::forRestaurant($restaurant)->firstOrFail();

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)->patch("/promotions/{$promo->id}/toggle")->assertForbidden();
        $this->actingAs($otherOwner)->delete("/promotions/{$promo->id}")->assertForbidden();
    }
}
