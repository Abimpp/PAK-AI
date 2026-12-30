<?php

namespace Tests\Feature;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PromotionSource;
use App\Enums\RecommendationStatus;
use App\Enums\SaleStatus;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use App\Services\Ai\AgentToolRegistry;
use App\Services\Ai\GeminiClientService;
use Carbon\Carbon;
use Database\Seeders\PakAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiBundlingAndEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_ai_bundling_queue_and_hard_cap_5_is_enforced_with_gemini_and_fallback(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)->get('/ai/bundling')
            ->assertOk()
            ->assertSee('Usulan Promo Bundling Otomatis dari AI')
            ->assertSee('4 / 5 Menunggu Persetujuan')
            ->assertSee('Jejak Eksekusi Agen AI');

        // Mock Gemini API sukses -> generate rekomendasi ke-5 (5/5)
        config()->set('pakai.gemini.api_key', 'test-fake-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'Paket Juara Malam: Geprek + Sup',
                                'explanation' => 'Mengangkat menu sepi dengan menu terlaris sambil menjaga margin aman.',
                                'strategy_tag' => 'Best + Worst Seller',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post('/ai/bundling/generate')
            ->assertRedirect(route('ai.bundling', ['status' => 'pending']))
            ->assertSessionHas('status');

        $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $this->assertSame(5, $pendingCount);

        $latest = AiRecommendation::forRestaurant($restaurant)
            ->where('title', 'Paket Juara Malam: Geprek + Sup')
            ->firstOrFail();
        $this->assertSame(3, AgentExecutionLog::where('recommendation_id', $latest->id)->count());

        // Percobaan generate ke-6 WAJIB ditolak (batas keras 5 slot pending)
        $this->actingAs($owner)
            ->from('/ai/bundling')
            ->post('/ai/bundling/generate')
            ->assertSessionHasErrors('quota');
    }

    public function test_bundling_generation_returns_explicit_error_when_gemini_fails_or_unconfigured(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        // 1) API key kosong -> error eksplisit tanpa membuat rekomendasi palsu
        config()->set('pakai.gemini.api_key', '');
        $this->actingAs($owner)
            ->from('/ai/bundling')
            ->post('/ai/bundling/generate')
            ->assertRedirect('/ai/bundling')
            ->assertSessionHasErrors('ai');

        $this->assertSame(4, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());

        // 2) Gemini mengembalikan 503 -> error eksplisit tanpa fallback palsu
        config()->set('pakai.gemini.api_key', 'test-fake-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'Service Unavailable'], 503),
        ]);

        $this->actingAs($owner)
            ->from('/ai/bundling')
            ->post('/ai/bundling/generate')
            ->assertRedirect('/ai/bundling')
            ->assertSessionHasErrors('ai');

        $this->assertSame(4, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());
    }

    public function test_owner_can_approve_and_reject_recommendations_while_cross_tenant_is_forbidden(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $pending = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->get();
        $first = $pending[0];
        $second = $pending[1];

        // Cross-tenant ditolak 403
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);
        $this->actingAs($otherOwner)->post("/ai/recommendations/{$first->id}/approve")->assertForbidden();
        $this->actingAs($otherOwner)->post("/ai/recommendations/{$second->id}/reject")->assertForbidden();

        // Approve dengan penyesuaian harga -> otomatis membuat Promotion resmi source=ai
        $this->actingAs($owner)
            ->post("/ai/recommendations/{$first->id}/approve", [
                'title' => 'Paket Hemat Sore Disetujui',
                'promo_price' => 21500,
            ])
            ->assertRedirect(route('ai.bundling', ['status' => 'pending']));

        $this->assertSame(RecommendationStatus::Approved, $first->refresh()->status);
        $promo = Promotion::where('recommendation_id', $first->id)->first();
        $this->assertNotNull($promo);
        $this->assertSame(PromotionSource::Ai, $promo->source);
        $this->assertSame('Paket Hemat Sore Disetujui', $promo->name);
        $this->assertEquals(21500.0, (float) $promo->promo_price);
        $this->assertGreaterThanOrEqual(2, $promo->details()->count());

        // Reject membebaskan slot
        $this->actingAs($owner)
            ->post("/ai/recommendations/{$second->id}/reject")
            ->assertRedirect(route('ai.bundling', ['status' => 'pending']));

        $this->assertSame(RecommendationStatus::Rejected, $second->refresh()->status);
        $this->assertSame(2, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());
    }

    public function test_agent_tool_registry_executes_analytics_and_delivery_price_simulation(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $registry = app(AgentToolRegistry::class);

        $sales = $registry->execute($restaurant, $owner, 'query_sales_performance', ['period' => 'month']);
        $this->assertGreaterThan(0, $sales['paid_transactions']);
        $this->assertNotEmpty($sales['best_sellers']);
        $this->assertNotEmpty($sales['transactions_by_hour_wib']);
        $this->assertCount(24, $sales['transactions_by_hour_wib']);
        $this->assertArrayHasKey('Star', $sales['menu_engineering']);
        $this->assertArrayHasKey('Plowhorse', $sales['menu_engineering']);
        $this->assertArrayHasKey('Puzzle', $sales['menu_engineering']);
        $this->assertArrayHasKey('Dog', $sales['menu_engineering']);
        $this->assertArrayHasKey('top_menus_chart', $sales);

        $cash = $registry->execute($restaurant, $owner, 'query_cashflow_and_target', ['period' => 'month']);
        $this->assertArrayHasKey('cash_summary', $cash);
        $this->assertNotNull($cash['profit_target']);
        $this->assertEquals(
            $cash['cash_summary']['opening_balance'] + $cash['cash_summary']['net_cash_flow'],
            $cash['cash_summary']['ending_balance']
        );
        $todayStart = Carbon::now('Asia/Jakarta')->startOfDay();
        $cashBeforeToday = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->where('transaction_date', '<', $todayStart)
            ->get(['type', 'amount']);
        $expectedTodayOpening = (float) $restaurant->opening_cash_balance
            + (float) $cashBeforeToday->where('type', CashTransactionType::In)->sum('amount')
            - (float) $cashBeforeToday->where('type', CashTransactionType::Out)->sum('amount');
        $todayCash = $registry->execute($restaurant, $owner, 'query_cashflow_and_target', ['period' => 'today']);
        $this->assertEquals($expectedTodayOpening, $todayCash['cash_summary']['opening_balance']);
        $weekCash = $registry->execute($restaurant, $owner, 'query_cashflow_and_target', ['period' => 'week']);
        $this->assertSame(
            Carbon::now('Asia/Jakarta')->startOfWeek(Carbon::MONDAY)->toDateString()
                .' s/d '.Carbon::now('Asia/Jakarta')->endOfWeek(Carbon::SUNDAY)->toDateString(),
            $weekCash['date_range']
        );
        $this->assertArrayHasKey('non_operating_outflows', $cash);
        $this->assertArrayHasKey('Prive Pemilik', $cash['non_operating_outflows']);
        $this->assertSame('estimated', $cash['restaurant_break_even']['status']);
        $this->assertSame(20, $cash['profit_projection_revenue_down_20_percent']['revenue_drop_percent']);
        $this->assertEquals(
            round($cash['profit_projection_revenue_down_20_percent']['base_revenue'] * 0.8, 2),
            $cash['profit_projection_revenue_down_20_percent']['projected_revenue']
        );

        $targetCash = $registry->execute($restaurant, $owner, 'query_cashflow_and_target', [
            'period' => 'month',
            'target_amount' => 10000000,
        ]);
        $this->assertSame(10000000.0, $targetCash['profit_target']['target_amount']);
        $this->assertGreaterThan(0, $targetCash['profit_target']['average_profit_per_portion']);
        $this->assertIsInt($targetCash['profit_target']['additional_portions_to_target']);

        $cashWidget = $registry->execute($restaurant, $owner, 'render_analytics_widget', ['widget_type' => 'cashflow']);
        $this->assertSame('cashflow', $cashWidget['widget_type']);
        $this->assertCount(30, $cashWidget['chart_labels']);
        $this->assertCount(30, $cashWidget['cash_in']);
        $this->assertCount(30, $cashWidget['cash_out']);

        $this->assertSame(1063000.0, $cash['food_cost']);
        $this->assertSame(2400000.0, $cash['labor_cost']);
        $this->assertSame(3463000.0, $cash['prime_cost']);
        $this->assertSame($cash['cash_summary']['sales'] > 0
            ? round($cash['prime_cost'] / $cash['cash_summary']['sales'], 4)
            : 0.0, $cash['prime_cost_ratio']);

        // Uji aturan komisi ojol pihak ketiga (Q15-Q16 Audit AI): target Rp 20.000, komisi 20%, diskon 15%
        $delivery = $registry->execute($restaurant, $owner, 'simulate_delivery_price', [
            'target_net_revenue' => 20000,
            'commission_percent' => 20,
            'discount_percent' => 15,
            'packaging_extra' => 1500,
        ]);
        // 21500 / (0.8 * 0.85) = 31617.64 -> ceil to 100 = 31700
        $this->assertSame(31700, $delivery['recommended_display_price']);

        $needsInput = $registry->execute($restaurant, $owner, 'simulate_delivery_price', [
            'target_net_revenue' => 20000,
        ]);
        $this->assertSame('needs_input', $needsInput['status']);
        $this->assertSame(['target_net_revenue', 'commission_percent'], $needsInput['required_fields']);

        $anomalies = $registry->execute($restaurant, $owner, 'detect_ingredient_anomalies');
        $cabaiTrend = collect($anomalies['three_month_trends'])->firstWhere('name', 'Cabai Rawit Merah');
        $this->assertNotNull($cabaiTrend);
        $this->assertSame(48.0, $cabaiTrend['first_price']);
        $this->assertSame(62.0, $cabaiTrend['latest_price']);
        $this->assertEqualsWithDelta(0.2917, $cabaiTrend['change_ratio'], 0.0001);
        $this->assertCount(3, $cabaiTrend['chart_labels']);
        $this->assertSame([48.0, 54.0, 62.0], $cabaiTrend['chart_values']);

        $priceWidget = $registry->execute($restaurant, $owner, 'render_analytics_widget', [
            'widget_type' => 'price_history',
            'ingredient_name' => 'Cabai Rawit Merah',
        ]);
        $this->assertSame('price_history', $priceWidget['widget_type']);
        $this->assertSame('Cabai Rawit Merah', $priceWidget['ingredient_name']);
        $this->assertCount(3, $priceWidget['chart_labels']);
        $this->assertSame([48.0, 54.0, 62.0], $priceWidget['chart_values']);
    }

    public function test_agent_tools_cover_category_7_promotions_bundle_margin_decoy_and_effectiveness(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $registry = app(AgentToolRegistry::class);

        // 1. Cek daftar promo aktif & antrean pending
        $promoSummary = $registry->execute($restaurant, $owner, 'query_promotions_and_effectiveness', [
            'period' => 'month',
        ]);
        $this->assertGreaterThanOrEqual(1, $promoSummary['active_promotions_count']);
        $this->assertSame(4, $promoSummary['pending_ai_queue']['pending_count']);
        $this->assertSame(5, $promoSummary['pending_ai_queue']['max_slots']);

        // 2. Uji efektivitas diskon & promo bulan lalu dengan transaksi nyata
        $lastMonthDate = Carbon::now('Asia/Jakarta')->subMonthNoOverflow()->startOfMonth()->addDays(5)->setTime(13, 0);
        $activePromo = Promotion::forRestaurant($restaurant)->activeNow()->firstOrFail();
        $product = Product::forRestaurant($restaurant)->where('is_active', true)->firstOrFail();

        $discountedSale = Sale::create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'invoice_number' => 'INV-LM-PROMO-001',
            'total' => 50000,
            'discount' => 5000,
            'grand_total' => 45000,
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'change_amount' => 5000,
            'status' => SaleStatus::Paid,
            'transaction_date' => $lastMonthDate,
        ]);

        SaleDetail::create([
            'sale_id' => $discountedSale->id,
            'product_id' => $product->id,
            'promotion_id' => $activePromo->id,
            'quantity' => 2,
            'unit_price' => 22500,
            'unit_cost' => 11000,
            'subtotal' => 45000,
        ]);

        $lastMonthSummary = $registry->execute($restaurant, $owner, 'query_promotions_and_effectiveness', [
            'period' => 'last_month',
        ]);
        $effectiveness = $lastMonthSummary['discount_and_promo_effectiveness'];
        $this->assertTrue($effectiveness['has_discount_or_promo_data']);
        $this->assertSame(1, $effectiveness['discounted_transactions_count']);
        $this->assertSame(5000.0, $effectiveness['total_discount_given']);
        $this->assertSame(45000.0, $effectiveness['discounted_revenue_net']);
        $this->assertNotEmpty($effectiveness['promo_item_sales']);
        $this->assertSame($activePromo->name, $effectiveness['promo_item_sales'][0]['promotion_name']);

        // 3. Simulasi margin bundling diskon 10% & loyalitas beli 5 gratis 1 (16.67%)
        $bundleSim = $registry->execute($restaurant, $owner, 'simulate_bundle_margin', [
            'product_names' => ['Ayam Geprek Original', 'Es Teh Manis'],
            'discount_percent' => 10,
            'min_margin_percent' => 30,
        ]);
        $this->assertCount(2, $bundleSim['matched_products']);
        $this->assertGreaterThan(0, $bundleSim['normal_price']);
        $this->assertArrayHasKey('is_margin_safe', $bundleSim);
        $this->assertArrayHasKey('max_safe_discount_percent', $bundleSim);

        $loyaltySim = $registry->execute($restaurant, $owner, 'simulate_bundle_margin', [
            'product_names' => ['Ayam Geprek Original'],
            'discount_percent' => 16.67,
        ]);
        $this->assertEqualsWithDelta(16.67, $loyaltySim['effective_discount_percent'], 0.05);

        // 4. Strategi Decoy Pricing 3 tier
        $decoy = $registry->execute($restaurant, $owner, 'generate_decoy_pricing', [
            'product_names' => ['Ayam Geprek', 'Es Teh'],
        ]);
        $this->assertArrayHasKey('decoy_strategy', $decoy);
        $this->assertArrayHasKey('tier1', $decoy['decoy_strategy']);
        $this->assertArrayHasKey('tier2', $decoy['decoy_strategy']);
        $this->assertArrayHasKey('tier3', $decoy['decoy_strategy']);
        $this->assertGreaterThan(
            $decoy['decoy_strategy']['tier1']['price'],
            $decoy['decoy_strategy']['tier2']['price']
        );
        $this->assertGreaterThan(
            $decoy['decoy_strategy']['tier2']['price'],
            $decoy['decoy_strategy']['tier3']['price']
        );

        // 5. Propose bundling promo dengan discount_percent fallback masuk ke antrean pending (slot 5/5)
        $proposed = $registry->execute($restaurant, $owner, 'propose_bundling_promo', [
            'title' => 'Paket Uji Kategori 7',
            'explanation' => 'Mengangkat penjualan jam sepi dengan margin aman.',
            'discount_percent' => 10,
            'product_names' => ['Ayam Geprek Original', 'Es Teh Manis'],
        ]);
        $this->assertSame('pending_owner_approval', $proposed['status']);
        $this->assertSame(5, $proposed['pending_count']);
    }

    public function test_agent_tools_cover_category_8_inventory_forecast_and_waste_summary(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $registry = app(AgentToolRegistry::class);

        // 1. Perkiraan belanja akhir pekan (+30%, 2 hari) dari transaksi POS aktual
        $forecast = $registry->execute($restaurant, $owner, 'forecast_ingredient_purchase', [
            'growth_percent' => 30,
            'days' => 2,
            'lookback_days' => 30,
        ]);
        $this->assertTrue($forecast['has_sales_history']);
        $this->assertSame(30.0, $forecast['growth_percent']);
        $this->assertSame(2, $forecast['days']);
        $this->assertNotEmpty($forecast['items']);
        $this->assertGreaterThanOrEqual(0.0, $forecast['total_estimated_purchase_cost_rp']);

        // 2. Ringkasan stok menipis, estimasi teoritis waste, patokan harga, dan status supplier
        $inventorySummary = $registry->execute($restaurant, $owner, 'query_inventory_and_waste_summary', [
            'period' => 'month',
            'ingredient_filter' => 'ayam',
        ]);
        $this->assertArrayHasKey('low_stock_count', $inventorySummary);
        $this->assertTrue($inventorySummary['theoretical_waste_estimate']['is_theoretical_only']);
        $this->assertGreaterThan(0.0, $inventorySummary['theoretical_waste_estimate']['total_estimated_waste_cost_rp']);
        $this->assertNotEmpty($inventorySummary['ingredient_price_benchmarks']);
        $this->assertFalse($inventorySummary['supplier_directory_status']['has_supplier_directory']);

        // 3. Tenant baru tanpa histori penjualan mengembalikan has_sales_history = false
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        $otherRestaurant = Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);
        $emptyForecast = $registry->execute($otherRestaurant, $otherOwner, 'forecast_ingredient_purchase');
        $this->assertFalse($emptyForecast['has_sales_history']);
    }

    public function test_agent_tools_cover_category_9_menu_comparison_widget_and_grounded_market_research(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $restaurant->update(['address' => 'Jl. Kaliurang KM 5, Sleman, Yogyakarta']);
        $registry = app(AgentToolRegistry::class);

        // 1. Widget grafik perbandingan harga jual vs modal (HPP) semua menu
        $comparison = $registry->execute($restaurant, $owner, 'render_analytics_widget', [
            'widget_type' => 'menu_comparison',
        ]);
        $this->assertSame('menu_comparison', $comparison['widget_type']);
        $this->assertGreaterThan(0, $comparison['count']);
        $this->assertArrayHasKey('selling_price', $comparison['products'][0]);
        $this->assertArrayHasKey('hpp', $comparison['products'][0]);
        $this->assertArrayHasKey('margin_percent', $comparison['products'][0]);

        // 2. Riset pasar dengan Google Search Grounding & sumber tautan terverifikasi
        config(['pakai.gemini.api_key' => 'test-fake-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Harga pasaran Ayam Geprek Sambal Matah di Yogyakarta berkisar Rp 18.000 - Rp 25.000 per porsi.',
                        ]],
                    ],
                    'groundingMetadata' => [
                        'groundingChunks' => [
                            ['web' => ['uri' => 'https://example.com/riset-kuliner', 'title' => 'Riset Harga Kuliner Jogja']],
                            ['web' => ['uri' => 'javascript:alert(1)', 'title' => 'Unsafe Link']],
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $research = $registry->execute($restaurant, $owner, 'research_market_and_trends', [
            'query' => 'harga pasaran ayam geprek sambal matah',
        ]);
        $this->assertTrue($research['location_configured']);
        $this->assertSame('Jl. Kaliurang KM 5, Sleman, Yogyakarta', $research['store_address']);
        $this->assertSame(1, $research['sources_count']);
        $this->assertSame('https://example.com/riset-kuliner', $research['sources'][0]['url']);
    }

    public function test_agent_tools_cover_category_10_umkm_tax_and_branch_expansion(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $registry = app(AgentToolRegistry::class);

        // 1. Simulasi PPh Final UMKM 0,5%
        $tax = $registry->execute($restaurant, $owner, 'calculate_umkm_tax_estimate', [
            'period' => 'month',
        ]);
        $this->assertGreaterThan(0.0, $tax['period_revenue_net']);
        $this->assertEqualsWithDelta($tax['period_revenue_net'] * 0.005, $tax['pph_final_05_percent_period_raw'], 0.05);
        $this->assertSame(500000000.0, $tax['wp_op_exempt_threshold_annual']);
        $this->assertFalse($tax['is_tax_advice']);

        // 2. Evaluasi kesiapan ekspansi cabang kedua & BEP cabang baru
        $expansion = $registry->execute($restaurant, $owner, 'evaluate_branch_expansion', [
            'estimated_capex' => 50000000,
            'estimated_monthly_fixed_cost' => 6000000,
        ]);
        $this->assertCount(3, $expansion['monthly_history_3m']);
        $this->assertArrayHasKey('ending_cash_balance', $expansion);
        $this->assertArrayHasKey('recommended_emergency_buffer_3m', $expansion);
        $this->assertFalse($expansion['new_branch_simulation']['needs_capex_and_fixed_cost_input']);
        $this->assertGreaterThan(0.0, $expansion['new_branch_simulation']['estimated_monthly_bep_revenue']);
    }
}
