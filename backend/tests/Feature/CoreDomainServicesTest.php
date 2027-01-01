<?php

namespace Tests\Feature;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PaymentMethod;
use App\Enums\PromotionItemRole;
use App\Enums\PromotionSource;
use App\Enums\PromotionType;
use App\Enums\SaleStatus;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Catalog\InventoryService;
use App\Services\Finance\CashflowService;
use App\Services\Finance\DashboardAnalyticsService;
use App\Services\Pos\PosCheckoutService;
use App\Services\Promotion\PromotionService;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CoreDomainServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_pos_multi_item_dan_bundling_menyimpan_snapshot_hpp_potong_stok_dan_void_pulihkan_stok(): void
    {
        $owner = User::factory()->create(['name' => 'Beni']);
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'name' => 'Ayam Geprek Mas Beni']);
        $category = Category::factory()->create(['restaurant_id' => $restaurant->id, 'name' => 'Utama']);

        $ayam = Ingredient::factory()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Ayam Potong',
            'unit' => 'gram',
            'stock' => 250,
            'minimum_stock' => 200,
            'current_price' => 40,
            'waste_rate' => 0.0,
        ]);

        $geprek = Product::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Ayam Geprek Original',
            'selling_price' => 18000,
            'packaging_cost' => 1000,
            'batch_portions' => 1,
        ]);
        Recipe::create(['product_id' => $geprek->id, 'ingredient_id' => $ayam->id, 'quantity' => 150]);

        $esTeh = Product::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Es Teh Manis',
            'selling_price' => 5000,
            'packaging_cost' => 500,
            'batch_portions' => 1,
        ]);

        $promo = app(PromotionService::class)->create($restaurant, $owner, [
            'name' => 'Paket Hemat Siang',
            'type' => PromotionType::Bundling,
            'source' => PromotionSource::Ai,
            'promo_price' => 20000,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(7),
            'items' => [
                ['product_id' => $geprek->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item],
                ['product_id' => $esTeh->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item],
            ],
        ]);

        // Checkout: 1x reguler Geprek (18.000) + 1x Paket Hemat Siang (normal 23.000 -> 20.000, hemat 3.000)
        // Total normal = 41.000, diskon promo = 3.000, grand_total = 38.000
        // Pemakaian ayam = 2 * 150g = 300g -> stok 250g turun jadi -50g (NON-BLOCKING + warning!)
        $checkout = app(PosCheckoutService::class)->checkout($restaurant, $owner, [
            'items' => [['product_id' => $geprek->id, 'quantity' => 1]],
            'promotions' => [['promotion_id' => $promo->id, 'quantity' => 1]],
            'payment_method' => PaymentMethod::Cash,
            'paid_amount' => 50000,
        ]);

        $sale = $checkout['sale'];
        $this->assertSame(41000.0, (float) $sale->total);
        $this->assertSame(3000.0, (float) $sale->discount);
        $this->assertSame(38000.0, (float) $sale->grand_total);
        $this->assertSame(12000.0, (float) $sale->change_amount);
        $this->assertSame(SaleStatus::Paid, $sale->status);
        $this->assertCount(3, $sale->details);
        $this->assertNotNull($sale->cashTransaction);
        $this->assertSame(38000.0, (float) $sale->cashTransaction->amount);
        $this->assertSame(CashTransactionStatus::Posted, $sale->cashTransaction->status);

        // Non-blocking stok negatif + memicu warning
        $this->assertSame(-50.0, (float) $ayam->fresh()->stock);
        $this->assertCount(1, $checkout['stock_warnings']);
        $this->assertSame('Ayam Potong', $checkout['stock_warnings'][0]['name']);

        // Snapshot unit_cost tetap Rp 7.000 (150*40 + 1000) meski harga ayam naik belakangan ke Rp 60/g
        $snapshotCost = (float) $sale->details->firstWhere('product_id', $geprek->id)->unit_cost;
        $this->assertSame(7000.0, $snapshotCost);

        app(InventoryService::class)->updateStockAndPrice($ayam, null, 60000, 'kg');
        $this->assertSame(7000.0, (float) $sale->fresh()->details->firstWhere('product_id', $geprek->id)->unit_cost);
        $this->assertSame(10000.0, app(HppCalculatorService::class)->calculateProduct($geprek->fresh())['hpp']);

        // Void nota -> status sales & cash menjadi void dan stok ayam pulih kembali (+300g -> 250g)
        app(PosCheckoutService::class)->voidSale($sale, 'Salah input pesanan');

        $this->assertSame(SaleStatus::Void, $sale->fresh()->status);
        $this->assertSame(CashTransactionStatus::Void, $sale->cashTransaction->fresh()->status);
        $this->assertSame(250.0, (float) $ayam->fresh()->stock);
    }

    public function test_belanja_bahan_manual_menambah_stok_konversi_satuan_dan_catat_riwayat_harga(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);

        $cabai = Ingredient::factory()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Cabai Rawit Merah',
            'unit' => 'gram',
            'stock' => 1000,
            'minimum_stock' => 2000,
            'current_price' => 50,
        ]);

        $tx = app(CashflowService::class)->recordManual($restaurant, $owner, [
            'type' => CashTransactionType::Out,
            'category' => CashCategory::BelanjaBahan,
            'amount' => 186000,
            'description' => 'Belanja cabai 3 kg di pasar pagi',
            'purchase_items' => [
                [
                    'ingredient_id' => $cabai->id,
                    'quantity' => 3,
                    'unit_price' => 62000,
                    'input_unit' => 'kg',
                ],
            ],
        ]);

        $this->assertNull($tx->sale_id);
        $this->assertCount(1, $tx->purchaseDetails);
        $this->assertSame(3000.0, (float) $tx->purchaseDetails->first()->quantity);
        $this->assertSame(62.0, (float) $tx->purchaseDetails->first()->unit_price);

        // Stok naik dari 1000g -> 4000g, harga naik dari 50 -> 62 (+24% > 15% spike threshold)
        $this->assertSame(4000.0, (float) $cabai->fresh()->stock);
        $this->assertSame(62.0, (float) $cabai->fresh()->current_price);
        $this->assertSame(1, IngredientPriceHistory::where('ingredient_id', $cabai->id)->count());

        $alerts = app(InventoryService::class)->getAlerts($restaurant);
        $this->assertSame(0, $alerts['summary']['low_stock_count']);
        $this->assertSame(1, $alerts['summary']['price_spike_count']);
        $this->assertEqualsWithDelta(0.24, $alerts['price_spikes'][0]['change_ratio'], 0.001);

        // Koreksi stok fisik (Stock Opname)
        app(InventoryService::class)->adjustPhysicalStock($cabai->fresh(), 1.5, 'kg');
        $this->assertSame(1500.0, (float) $cabai->fresh()->stock);
    }

    public function test_isolasi_multi_tenant_menolak_checkout_produk_restoran_lain(): void
    {
        $ownerA = User::factory()->create();
        $restoA = Restaurant::factory()->create(['owner_id' => $ownerA->id]);

        $restoB = Restaurant::factory()->create();
        $catB = Category::factory()->create(['restaurant_id' => $restoB->id]);
        $prodB = Product::factory()->create(['restaurant_id' => $restoB->id, 'category_id' => $catB->id]);

        $this->expectException(ValidationException::class);

        app(PosCheckoutService::class)->checkout($restoA, $ownerA, [
            'items' => [['product_id' => $prodB->id, 'quantity' => 1]],
            'payment_method' => PaymentMethod::Qris,
        ]);
    }

    public function test_dashboard_analytics_menghasilkan_kpi_grafik_30_hari_ranking_dan_highlight_ai(): void
    {
        $this->seed(SerbaiSeeder::class);

        $restaurant = Restaurant::where('name', 'Ayam Geprek Mas Beni')->firstOrFail();
        $data = app(DashboardAnalyticsService::class)->build(
            $restaurant,
            now('Asia/Jakarta')->subDays(30),
            now('Asia/Jakarta'),
        );

        $this->assertGreaterThan(0, $data['kpis']['total_sales']);
        $this->assertGreaterThan(0, $data['kpis']['estimated_gross_profit']);
        $this->assertSame(25, $data['kpis']['total_transactions']); // 26 seeded - 1 void = 25 paid
        $this->assertCount(30, $data['cashflow_chart']['labels']);
        $this->assertSame(4, $data['ai_highlight']['pending_count']);
        $this->assertSame(5, $data['ai_highlight']['max_slots']);
        $this->assertNotEmpty($data['menu_performance']['best_sellers']);
        $this->assertNotEmpty($data['menu_performance']['worst_sellers']);
        $this->assertGreaterThan(0, $data['ingredient_alerts']['summary']['low_stock_count']);
        $this->assertCount(5, $data['recent_sales']);
    }
}
