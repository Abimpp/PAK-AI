<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreChatMessageRequest;
use App\Http\Requests\Api\V1\StoreChatSessionRequest;
use App\Http\Resources\Api\V1\AiRecommendationResource;
use App\Http\Resources\Api\V1\ChatMessageResource;
use App\Http\Resources\Api\V1\ChatSessionResource;
use App\Models\AiRecommendation;
use App\Models\ChatSession;
use App\Models\Restaurant;
use App\Services\Ai\AgentOrchestratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatSessionController extends ApiController
{
    public function __construct(
        public AgentOrchestratorService $orchestrator,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        $sessions = ChatSession::forRestaurant($restaurant)
            ->withCount('messages')
            ->latest('updated_at')
            ->get();

        return $this->ok(
            ChatSessionResource::collection($sessions)->resolve($request),
            'Daftar sesi percakapan berhasil dimuat.',
        );
    }

    public function store(StoreChatSessionRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $title = trim((string) ($request->validated('title') ?? '')) ?: 'Percakapan Baru';

        $session = ChatSession::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'title' => $title,
        ]);

        return $this->created(
            new ChatSessionResource($session->loadCount('messages')),
            'Sesi percakapan baru berhasil dibuat.',
        );
    }

    public function destroy(Request $request, ChatSession $session): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($session, $restaurant);

        $session->delete();

        return $this->ok(null, 'Riwayat percakapan berhasil dihapus.');
    }

    public function messages(Request $request, ChatSession $session): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($session, $restaurant);

        $session->load('messages')->loadCount('messages');

        return $this->ok(
            [
                'session' => (new ChatSessionResource($session))->resolve($request),
                'messages' => ChatMessageResource::collection($session->messages)->resolve($request),
            ],
            'Riwayat pesan berhasil dimuat.',
            ['quota' => $this->quotaMeta($restaurant)],
        );
    }

    public function sendMessage(StoreChatMessageRequest $request, ChatSession $session): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($session, $restaurant);

        $aiMessage = $this->orchestrator->runChatTurn(
            $session,
            $request->user(),
            $request->validated('message'),
        );
        $session->touch();
        $session->refresh()->loadCount('messages');

        return $this->ok(
            [
                'session' => (new ChatSessionResource($session))->resolve($request),
                'ai_message' => (new ChatMessageResource($aiMessage))->resolve($request),
            ],
            'Pesan berhasil diproses oleh Asisten AI.',
            ['quota' => $this->quotaMeta($restaurant)],
        );
    }

    public function queueBundle(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $rec = $this->orchestrator->generateBundlingRecommendation($restaurant, $request->user());

        return $this->created(
            new AiRecommendationResource($rec),
            "Usulan \"{$rec->title}\" berhasil dimasukkan ke antrean persetujuan AI.",
            ['quota' => $this->quotaMeta($restaurant)],
        );
    }

    /**
     * @return array{pending_count: int, max_slots: int, remaining_slots: int}
     */
    private function quotaMeta(Restaurant $restaurant): array
    {
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
        $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();

        return [
            'pending_count' => $pendingCount,
            'max_slots' => $maxSlots,
            'remaining_slots' => max(0, $maxSlots - $pendingCount),
        ];
    }
}
