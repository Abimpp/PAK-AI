<?php

namespace Tests\Feature;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Models\PurchaseDetail;
use App\Models\Restaurant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashflowScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_cashflow_ledger_summary_and_source_badges(): void
    {
        $this->travelTo(Carbon::create(2027, 1, 28, 12, 0, 0, 'Asia/Jakarta'));
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/cashflow')
            ->assertOk()
            ->assertSee('Buku Arus Kas (Masuk &amp; Keluar)', false)
            ->assertSee('Total Kas Masuk')
            ->assertSee('Total Kas Keluar')
            ->assertSee('Saldo Kas Bersih')
            ->assertSee('Kasir Otomatis')
            ->assertSee('Input Manual');

        $this->actingAs($owner)
            ->get('/cashflow?type=out&category=belanja_bahan')
            ->assertOk()
            ->assertSee('Belanja Bahan Baku');
    }

    public function test_owner_can_record_manual_ingredient_purchase_and_restock_automatically(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $ayam = Ingredient::forRestaurant($restaurant)->where('name', 'Ayam Potong Segar')->firstOrFail();

        $stockBefore = (float) $ayam->stock;
        $historyCountBefore = IngredientPriceHistory::where('ingredient_id', $ayam->id)->count();

        $this->actingAs($owner)
            ->post('/cashflow', [
                'type' => 'out',
                'category' => 'belanja_bahan',
                'amount' => 180000,
                'transaction_date' => now('Asia/Jakarta')->format('Y-m-d\TH:i'),
                'description' => 'Belanja pasar pagi ayam potong 5 kg',
                'purchase_items' => [
                    [
                        'ingredient_id' => $ayam->id,
                        'quantity' => 5,
                        'input_unit' => 'kg',
                        'unit_price' => 36000,
                    ],
                ],
            ])
            ->assertRedirect(route('cashflow.index'))
            ->assertSessionHas('status');

        $tx = CashTransaction::forRestaurant($restaurant)
            ->whereNull('sale_id')
            ->where('description', 'Belanja pasar pagi ayam potong 5 kg')
            ->firstOrFail();

        $this->assertSame(CashTransactionType::Out, $tx->type);
        $this->assertSame(CashCategory::BelanjaBahan, $tx->category);
        $this->assertEquals(180000.0, (float) $tx->amount);
        $this->assertSame(1, PurchaseDetail::where('cash_transaction_id', $tx->id)->count());

        $ayam->refresh();
        $this->assertEquals($stockBefore + 5000.0, (float) $ayam->stock);
        $this->assertEquals(36.0, (float) $ayam->current_price);
        $this->assertSame($historyCountBefore + 1, IngredientPriceHistory::where('ingredient_id', $ayam->id)->count());
    }

    public function test_owner_can_void_manual_cash_only_and_cross_tenant_is_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $manualTx = CashTransaction::forRestaurant($restaurant)
            ->whereNull('sale_id')
            ->where('status', CashTransactionStatus::Posted)
            ->firstOrFail();

        $posTx = CashTransaction::forRestaurant($restaurant)
            ->whereNotNull('sale_id')
            ->where('status', CashTransactionStatus::Posted)
            ->firstOrFail();

        // Tenant lain ditolak 403
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)
            ->post("/cashflow/{$manualTx->id}/void")
            ->assertForbidden();

        // Kas dari POS tidak bisa di-void dari buku kas
        $this->actingAs($owner)
            ->from('/cashflow')
            ->post("/cashflow/{$posTx->id}/void")
            ->assertSessionHasErrors('cash_transaction');

        // Kas manual berhasil di-void
        $this->actingAs($owner)
            ->post("/cashflow/{$manualTx->id}/void")
            ->assertRedirect();

        $this->assertSame(CashTransactionStatus::Void, $manualTx->refresh()->status);
    }

    public function test_owner_can_export_cashflow_csv(): void
    {
        $this->travelTo(Carbon::create(2027, 1, 28, 12, 0, 0, 'Asia/Jakarta'));
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $response = $this->actingAs($owner)->get('/cashflow/export');

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Kasir Otomatis', $csv);
        $this->assertStringContainsString('Input Manual', $csv);
    }
}
