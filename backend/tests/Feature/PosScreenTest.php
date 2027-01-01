<?php

namespace Tests\Feature;

use App\Enums\CashTransactionType;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_pos_screen_with_active_products_and_promos(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $response = $this->actingAs($owner)->get('/pos');

        $response->assertOk()
            ->assertSee('Kasir — Ayam Geprek Mas Beni')
            ->assertSee('Ayam Geprek Original')
            ->assertSee('Es Teh Manis')
            ->assertSee('Paket Hemat Siang — Geprek Original &amp; Es Teh', false)
            ->assertDontSee('Paket Geprek Komplit Juara (Decoy Target)')
            ->assertSee('Keranjang Pesanan')
            ->assertSee('Tunai')
            ->assertSee('QRIS')
            ->assertDontSee('Transfer')
            ->assertSee('Midtrans Sandbox')
            ->assertSee('Proses Pembayaran &amp; Simpan Transaksi', false);
    }

    public function test_pos_checkout_creates_multi_item_and_promo_sale_with_auto_cashflow(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $geprek = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->firstOrFail();
        $esTeh = Product::forRestaurant($restaurant)->where('name', 'Es Teh Manis')->firstOrFail();
        $promo = Promotion::forRestaurant($restaurant)->activeNow()->firstOrFail();

        $response = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [
                ['product_id' => $geprek->id, 'quantity' => 2],
                ['product_id' => $esTeh->id, 'quantity' => 1],
            ],
            'promotions' => [
                ['promotion_id' => $promo->id, 'quantity' => 1],
            ],
            'payment_method' => 'cash',
            'discount' => 2000,
            'paid_amount' => 100000,
            'note' => 'Level pedas 2',
        ]);

        $response->assertCreated()
            ->assertJsonPath('sale.payment_method', 'cash')
            ->assertJsonPath('sale.payment_method_label', 'Tunai')
            ->assertJsonPath('sale.note', 'Level pedas 2')
            ->assertJsonPath('restaurant.name', 'Ayam Geprek Mas Beni');

        $saleId = $response->json('sale.id');
        $sale = Sale::with('details')->findOrFail($saleId);

        // 2x 18.000 + 1x 5.000 + promo normal (23.000) = 64.000; promo disc 3.000 + manual 2.000 = 5.000 -> grand total 59.000
        $this->assertEquals(64000.0, (float) $sale->total);
        $this->assertEquals(5000.0, (float) $sale->discount);
        $this->assertEquals(59000.0, (float) $sale->grand_total);
        $this->assertEquals(41000.0, (float) $sale->change_amount);

        $cashTx = CashTransaction::where('sale_id', $sale->id)->first();
        $this->assertNotNull($cashTx);
        $this->assertSame(CashTransactionType::In, $cashTx->type);
        $this->assertEquals(59000.0, (float) $cashTx->amount);
    }

    public function test_pos_checkout_rejects_underpaid_cash_and_cross_tenant_products(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $geprek = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->firstOrFail();

        $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $geprek->id, 'quantity' => 2]],
            'payment_method' => 'cash',
            'paid_amount' => 10000,
        ])->assertUnprocessable()->assertJsonValidationErrors('paid_amount');

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $geprek->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
    }
}
