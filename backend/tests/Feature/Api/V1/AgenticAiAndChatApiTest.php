<?php

namespace Tests\Feature\Api\V1;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Models\ChatSession;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Catalog\HppCalculatorService;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgenticAiAndChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_bundling_generate_enforces_hard_cap_5_and_reports_gemini_errors(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        // 1) Gemini tidak dikonfigurasi -> 422
        config()->set('serbai.gemini.api_key', '');
        $this->withToken($token)->postJson('/api/v1/ai/bundling/generate')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ai');

        // 2) Gemini sukses -> isi slot ke-5 (5/5)
        config()->set('serbai.gemini.api_key', 'test-fake-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'Paket Hemat Malam API',
                                'explanation' => 'Mengangkat menu sepi dengan margin terjaga.',
                                'strategy_tag' => 'Best + Worst Seller',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $this->withToken($token)->postJson('/api/v1/ai/bundling/generate')
            ->assertCreated()
            ->assertJsonPath('data.title', 'Paket Hemat Malam API')
            ->assertJsonPath('meta.quota.pending_count', 5)
            ->assertJsonPath('meta.quota.remaining_slots', 0);

        // 3) Percobaan ke-6 WAJIB ditolak 422
        $this->withToken($token)->postJson('/api/v1/ai/bundling/generate')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quota');

        // 4) Reject 1 -> slot turun jadi 4/5
        $pending = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/ai/recommendations/{$pending->id}/reject")
            ->assertOk()
            ->assertJsonPath('meta.quota.pending_count', 4);

        // 5) Approve 1 dengan overrides -> aktif di promotions
        $second = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/ai/recommendations/{$second->id}/approve", [
            'title' => 'Paket Disetujui Mobile',
            'promo_price' => 23500,
        ])->assertOk()
            ->assertJsonPath('data.promotion.name', 'Paket Disetujui Mobile')
            ->assertJsonPath('data.promotion.promo_price', 23500)
            ->assertJsonPath('data.promotion.source', 'ai')
            ->assertJsonPath('meta.quota.pending_count', 3);

        // 6) Paginated execution logs
        $this->withToken($token)->getJson('/api/v1/ai/execution-logs?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonStructure(['data', 'meta', 'links']);
    }

    public function test_ingredient_recommendations_live_simulation_analyze_and_apply(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/ai/recommendations?type=ingredient&status=pending&w_cost=70')
            ->assertOk()
            ->assertJsonPath('meta.weights.w_cost', 70)
            ->assertJsonPath('meta.weights.w_quality', 30)
            ->assertJsonStructure(['data' => [['id', 'type', 'live_simulation']]]);

        config()->set('serbai.gemini.api_key', 'test-fake-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'alternative_name' => 'Bahan Alternatif Hemat API',
                                'price_discount_percent' => 18,
                                'quality_score' => 8.4,
                                'quality_impact_note' => 'Kualitas tetap konsisten dan lebih hemat.',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $analyzed = $this->withToken($token)->postJson('/api/v1/ai/ingredients/analyze', [
            'w_cost' => 60,
        ])->assertCreated()
            ->assertJsonPath('meta.weights.w_cost', 60);

        $firstRecId = $analyzed->json('data.0.id');
        $this->assertNotEmpty($firstRecId);

        $this->withToken($token)->postJson("/api/v1/ai/ingredients/{$firstRecId}/apply")
            ->assertOk()
            ->assertJsonPath('data.recommendation.status', RecommendationStatus::Approved->value)
            ->assertJsonStructure(['data' => ['alternative_ingredient', 'updated_recipes_count']]);

        // Pastikan endpoint approve promo menolak tipe ingredient
        $ingRec = AiRecommendation::forRestaurant($restaurant)
            ->where('type', AiRecommendationType::Ingredient)
            ->where('status', RecommendationStatus::Pending)
            ->first();

        if ($ingRec) {
            $this->withToken($token)->postJson("/api/v1/ai/recommendations/{$ingRec->id}/approve")
                ->assertUnprocessable()
                ->assertJsonValidationErrors('recommendation');
        }
    }

    public function test_strategy_apply_bundle_and_apply_price_with_hpp_stale_check(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $product = Product::forRestaurant($restaurant)->where('is_active', true)->with('recipes.ingredient')->firstOrFail();
        $liveHpp = app(HppCalculatorService::class)->calculateProduct($product)['hpp'];
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/ai/strategy')
            ->assertOk()
            ->assertJsonStructure(['data' => ['strategy' => ['profit_target', 'decoy', 'happy_hour', 'price_evaluations'], 'recent_logs'], 'meta' => ['quota']]);

        $this->withToken($token)->postJson('/api/v1/ai/strategy/apply-bundle', [
            'name' => 'Paket Decoy API',
            'type' => 'decoy',
            'promo_price' => 27000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'item_role' => 'target'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.type', 'decoy')
            ->assertJsonPath('data.source', 'ai');

        // Stale-check: HPP berubah >5% wajib ditolak 422
        $staleSnapshot = round($liveHpp * 0.8, 2);
        $this->withToken($token)->postJson("/api/v1/ai/strategy/apply-price/{$product->id}", [
            'new_price' => 29000,
            'cost_snapshot' => $staleSnapshot,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cost_snapshot');

        // Snapshot cocok -> berhasil diperbarui
        $this->withToken($token)->postJson("/api/v1/ai/strategy/apply-price/{$product->id}", [
            'new_price' => 29000,
            'cost_snapshot' => $liveHpp,
        ])->assertOk()
            ->assertJsonPath('data.selling_price', 29000);
    }

    public function test_chat_sessions_send_message_and_cross_tenant_isolation(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/chat-sessions')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'title', 'messages_count']]]);

        $created = $this->withToken($token)->postJson('/api/v1/chat-sessions', [
            'title' => 'Evaluasi Menu API',
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Evaluasi Menu API');

        $sessionId = $created->json('data.id');

        config()->set('serbai.gemini.api_key', 'test-fake-key');
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'functionCall' => [
                                'name' => 'query_sales_performance',
                                'args' => ['period' => 'month'],
                            ],
                        ]],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Menu terlaris bulan ini sudah dicek dari data aktual restoran Anda.',
                        ]],
                    ],
                ]],
            ], 200);

        $this->withToken($token)->postJson("/api/v1/chat-sessions/{$sessionId}/messages", [
            'message' => 'Apa menu paling laris bulan ini?',
        ])->assertOk()
            ->assertJsonPath('data.ai_message.sender', 'ai')
            ->assertJsonPath('data.ai_message.message', 'Menu terlaris bulan ini sudah dicek dari data aktual restoran Anda.');

        $this->withToken($token)->getJson("/api/v1/chat-sessions/{$sessionId}/messages")
            ->assertOk()
            ->assertJsonCount(2, 'data.messages');

        // Cross-tenant isolation
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Sari']);
        $otherToken = $otherOwner->createToken('other')->plainTextToken;

        $beniRec = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->firstOrFail();
        $beniSession = ChatSession::forRestaurant($restaurant)->firstOrFail();

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->postJson("/api/v1/ai/recommendations/{$beniRec->id}/approve")->assertForbidden();
        $this->withToken($otherToken)->postJson("/api/v1/ai/recommendations/{$beniRec->id}/reject")->assertForbidden();
        $this->withToken($otherToken)->getJson("/api/v1/chat-sessions/{$beniSession->id}/messages")->assertForbidden();
        $this->withToken($otherToken)->deleteJson("/api/v1/chat-sessions/{$beniSession->id}")->assertForbidden();

        // Hapus sesi milik Beni
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson("/api/v1/chat-sessions/{$sessionId}")->assertOk();
    }
}
