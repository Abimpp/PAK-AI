<?php

namespace Tests\Feature;

use App\Enums\CashTransactionStatus;
use App\Enums\SaleStatus;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_sales_history_table_and_filters(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $response = $this->actingAs($owner)->get('/transactions');

        $response->assertOk()
            ->assertSee('Riwayat Transaksi &amp; Arus Kas', false)
            ->assertSee('Riwayat Transaksi Penjualan')
            ->assertSee('Buku Arus Kas (Masuk &amp; Keluar)', false)
            ->assertSee('INV-')
            ->assertSee('Selesai');

        $this->actingAs($owner)
            ->get('/transactions?status=void')
            ->assertOk()
            ->assertSee('Dibatalkan');

        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        Sale::factory()->pendingQris('midtrans', 'sandbox')->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'invoice_number' => 'INV-20261230-PEND1',
        ]);

        $this->actingAs($owner)
            ->get('/transactions?status=pending')
            ->assertOk()
            ->assertSee('INV-20261230-PEND1')
            ->assertSee('Menunggu Bayar');
    }

    public function test_owner_can_void_paid_sale_and_restore_stock_while_other_tenant_is_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $paidSale = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->with('details.product.recipes')
            ->latest('transaction_date')
            ->firstOrFail();

        $firstIngredientId = $paidSale->details->first()->product->recipes->first()->ingredient_id;
        $stockBefore = (float) Ingredient::findOrFail($firstIngredientId)->stock;

        // Tenant lain ditolak 403
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)
            ->post("/transactions/{$paidSale->id}/void", ['reason' => 'Coba akses lintas tenant'])
            ->assertForbidden();

        // Owner asli berhasil void
        $this->actingAs($owner)
            ->post("/transactions/{$paidSale->id}/void", ['reason' => 'Pelanggan batal'])
            ->assertRedirect();

        $paidSale->refresh();
        $this->assertSame(SaleStatus::Void, $paidSale->status);
        $this->assertStringContainsString('Pelanggan batal', (string) $paidSale->note);

        $cashTx = CashTransaction::where('sale_id', $paidSale->id)->firstOrFail();
        $this->assertSame(CashTransactionStatus::Void, $cashTx->status);

        $stockAfter = (float) Ingredient::findOrFail($firstIngredientId)->stock;
        $this->assertGreaterThan($stockBefore, $stockAfter);
    }

    public function test_owner_can_export_filtered_transactions_to_csv(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $response = $this->actingAs($owner)->get('/transactions/export');

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('No. Invoice', $csv);
        $this->assertStringContainsString('Provider Pembayaran', $csv);
        $this->assertStringContainsString('Estimasi MDR (Rp)', $csv);
        $this->assertStringContainsString('INV-', $csv);
    }
}
