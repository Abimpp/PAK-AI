<?php

namespace Tests\Feature;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PromotionSource;
use App\Enums\RecommendationStatus;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Ai\AgentToolRegistry;
use App\Services\Ai\GeminiClientService;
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

        $cash = $registry->execute($restaurant, $owner, 'query_cashflow_and_target', ['period' => 'month']);
        $this->assertArrayHasKey('cash_summary', $cash);
        $this->assertNotNull($cash['profit_target']);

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

    public function test_propose_bundling_promo_rejects_empty_products_zero_price_and_low_margin(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $registry = app(AgentToolRegistry::class);

        $emptyProducts = $registry->execute($restaurant, $owner, 'propose_bundling_promo', [
            'title' => 'Paket Kosong',
            'explanation' => 'Tanpa produk.',
            'promo_price' => 20000,
            'product_names' => [],
        ]);
        $this->assertArrayHasKey('error', $emptyProducts);

        $zeroPrice = $registry->execute($restaurant, $owner, 'propose_bundling_promo', [
            'title' => 'Paket Gratis',
            'explanation' => 'Harga nol.',
            'promo_price' => 0,
            'product_names' => ['Ayam Geprek Original'],
        ]);
        $this->assertArrayHasKey('error', $zeroPrice);

        $lossBundle = $registry->execute($restaurant, $owner, 'propose_bundling_promo', [
            'title' => 'Paket Rugi',
            'explanation' => 'Margin di bawah 30%.',
            'promo_price' => 5000,
            'product_names' => ['Ayam Geprek Original'],
        ]);
        $this->assertSame('margin_too_low', $lossBundle['status']);
        $this->assertGreaterThan(0, $lossBundle['min_safe_price']);
    }

    public function test_query_cashflow_and_target_adjusts_opening_balance_for_prior_transactions(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $registry = app(AgentToolRegistry::class);

        CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => null,
            'type' => CashTransactionType::In,
            'category' => CashCategory::Penjualan,
            'description' => 'Penjualan periode sebelumnya',
            'amount' => 500000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now('Asia/Jakarta')->subMonths(2)->startOfMonth(),
        ]);

        $cash = $registry->execute($restaurant, $owner, 'query_cashflow_and_target', ['period' => 'today']);
        $expectedPriorNet = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->where('transaction_date', '<', now('Asia/Jakarta')->startOfDay())
            ->get()
            ->reduce(fn (float $carry, $tx): float => $carry + ($tx->type === CashTransactionType::In ? (float) $tx->amount : -(float) $tx->amount), 0.0);

        $this->assertEqualsWithDelta(
            round((float) $restaurant->opening_cash_balance + $expectedPriorNet, 2),
            $cash['cash_summary']['opening_balance'],
            0.01
        );
    }

    public function test_gemini_client_sets_temperature_and_thinking_config_per_model_generation(): void
    {
        config([
            'pakai.gemini.api_key' => 'test-key',
            'pakai.gemini.model' => 'gemini-3.5-flash-lite',
            'pakai.gemini.fallback_models' => ['gemini-2.5-flash'],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response(
                ['error' => ['message' => 'Temporary overload']],
                503
            ),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'OK']]],
                ]],
            ], 200),
        ]);

        $resp = app(GeminiClientService::class)->generateContent(
            [['role' => 'user', 'parts' => [['text' => 'Halo']]]],
            'Sistem.',
            [],
            1024,
            'minimal'
        );

        $this->assertTrue($resp['ok']);
        Http::assertSent(function (Request $req): bool {
            if (str_contains($req->url(), 'gemini-3.5-flash-lite')) {
                return ($req['generationConfig']['temperature'] ?? null) === 1.0
                    && ($req['generationConfig']['thinkingConfig']['thinkingLevel'] ?? null) === 'MINIMAL';
            }

            if (str_contains($req->url(), 'gemini-2.5-flash')) {
                return ($req['generationConfig']['temperature'] ?? null) === 0.4
                    && ! isset($req['generationConfig']['thinkingConfig']);
            }

            return true;
        });
    }
}
