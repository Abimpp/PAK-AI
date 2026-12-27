<?php

namespace Tests\Feature;

use App\Enums\ChatSender;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\PakAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiChatScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_seeded_sessions_sales_ranking_widget_and_approval_queue_status(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/ai/chat')
            ->assertOk()
            ->assertSee('AI Chatbot Bisnis')
            ->assertSee('Ayam Geprek Mas Beni')
            ->assertSee('Best Seller &amp; Worst Seller Bulan Ini', false)
            ->assertSee('Evaluasi Kenaikan Harga Cabai Rawit')
            ->assertSee('Top 3 Best Seller Bulan Ini')
            ->assertSee('Top 3 Worst Seller Bulan Ini')
            ->assertSee('Buat Promo Bundling dari Data Ini')
            ->assertSee('Masukkan ke Antrean Approval AI (4/5)');
    }

    public function test_owner_can_create_and_delete_sessions_with_cross_tenant_isolation(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $response = $this->actingAs($owner)->post('/ai/chat/sessions');
        $response->assertRedirect();

        $newSession = ChatSession::forRestaurant($restaurant)
            ->where('title', 'Percakapan Baru')
            ->firstOrFail();

        // Pemilik restoran lain tidak boleh mengirim pesan atau menghapus sesi Beni
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)
            ->postJson("/ai/chat/sessions/{$newSession->id}/messages", ['message' => 'Cek omzet'])
            ->assertForbidden();

        $this->actingAs($otherOwner)
            ->delete("/ai/chat/sessions/{$newSession->id}")
            ->assertForbidden();

        // Pemilik asli dapat menghapus sesinya sendiri
        $this->actingAs($owner)
            ->delete("/ai/chat/sessions/{$newSession->id}")
            ->assertRedirect(route('ai.chat'));

        $this->assertDatabaseMissing('chat_sessions', ['id' => $newSession->id]);
    }

    public function test_chat_executes_gemini_function_calling_loop_and_persists_tool_traces(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        config(['pakai.gemini.api_key' => 'test-fake-gemini-key']);

        $session = ChatSession::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'title' => 'Percakapan Baru',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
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
                            'role' => 'model',
                            'parts' => [[
                                'text' => 'Berdasarkan data kasir bulan ini, **Es Teh Manis** dan **Ayam Geprek Original** memimpin penjualan.',
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/ai/chat/sessions/{$session->id}/messages", [
                'message' => 'Siapa menu paling laris bulan ini?',
            ]);

        $response->assertOk()
            ->assertJsonPath('session_title', 'Siapa menu paling laris bulan ini?')
            ->assertJsonPath('ai_message.metadata.tool_traces.0.tool_name', 'query_sales_performance');

        $this->assertStringContainsString('Es Teh Manis', (string) $response->json('ai_message.message'));

        $this->assertDatabaseHas('chat_messages', [
            'session_id' => $session->id,
            'sender' => ChatSender::User->value,
            'message' => 'Siapa menu paling laris bulan ini?',
        ]);

        $this->assertDatabaseHas('agent_execution_logs', [
            'restaurant_id' => $restaurant->id,
            'session_id' => $session->id,
            'workflow_type' => 'chatbot',
            'tool_name' => 'query_sales_performance',
        ]);
    }

    public function test_chat_fallback_handles_delivery_commission_simulation_and_ingredient_widget(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        config(['pakai.gemini.api_key' => '']);

        $session = ChatSession::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'title' => 'Simulasi & Bahan',
        ]);

        // 1) Simulasi komisi ojol GoFood 20%
        $resDelivery = $this->actingAs($owner)
            ->postJson("/ai/chat/sessions/{$session->id}/messages", [
                'message' => 'Simulasi harga GoFood komisi 20% untuk target Rp 20.000',
            ]);

        $resDelivery->assertOk()
            ->assertJsonPath('ai_message.metadata.tool_traces.0.tool_name', 'simulate_delivery_price');
        $this->assertStringContainsString('25.000', (string) $resDelivery->json('ai_message.message'));

        // 2) Anomali bahan baku memunculkan embedded widget ingredient_alerts
        $resIngredient = $this->actingAs($owner)
            ->postJson("/ai/chat/sessions/{$session->id}/messages", [
                'message' => 'Bahan baku mana yang harganya paling naik?',
            ]);

        $resIngredient->assertOk()
            ->assertJsonPath('ai_message.metadata.widget_type', 'ingredient_alerts');

        $this->assertGreaterThanOrEqual(
            2,
            AgentExecutionLog::where('session_id', $session->id)->where('workflow_type', 'chatbot')->count()
        );
        $this->assertSame(4, ChatMessage::where('session_id', $session->id)->count());
    }

    public function test_queue_bundle_from_chat_respects_max_five_pending_approval_slots(): void
    {
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        config(['pakai.gemini.api_key' => '']);

        // Seeder memiliki 4 slot pending -> antrekan slot ke-5 berhasil
        $this->assertSame(4, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());

        $this->actingAs($owner)
            ->post('/ai/chat/queue-bundle')
            ->assertRedirect(route('ai.bundling', ['status' => 'pending']));

        $this->assertSame(5, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());

        // Slot ke-6 wajib ditolak oleh guard kuota 5 slot pending
        $this->actingAs($owner)
            ->from('/ai/chat')
            ->post('/ai/chat/queue-bundle')
            ->assertRedirect('/ai/chat')
            ->assertSessionHasErrors('quota');

        $this->assertSame(5, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());
    }
}
