<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\ChatSession;
use App\Models\Sale;
use App\Services\Ai\AgentOrchestratorService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiChatController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public AgentOrchestratorService $orchestrator,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $prefillPrompt = trim((string) $request->query('prompt', ''));
        $requestedSessionId = (string) $request->query('session', '');

        $sessions = ChatSession::forRestaurant($restaurant)
            ->latest('updated_at')
            ->get();

        $activeSession = null;
        if ($requestedSessionId !== '') {
            $activeSession = $sessions->firstWhere('id', $requestedSessionId);
        }

        if (! $activeSession && $prefillPrompt !== '') {
            $activeSession = ChatSession::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $request->user()->id,
                'title' => mb_substr($prefillPrompt, 0, 70),
            ]);
            $sessions->prepend($activeSession);
        }

        if (! $activeSession) {
            $activeSession = $sessions->first();
        }

        if (! $activeSession) {
            $activeSession = ChatSession::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $request->user()->id,
                'title' => 'Percakapan Baru',
            ]);
            $sessions->prepend($activeSession);
        }

        $activeSession->load('messages');

        $groupedSessions = [
            'Hari Ini' => [],
            'Minggu Ini' => [],
            'Sebelumnya' => [],
        ];

        $now = now('Asia/Jakarta');
        foreach ($sessions as $s) {
            $updated = $s->updated_at?->copy()->timezone('Asia/Jakarta') ?? $now;
            if ($updated->isSameDay($now)) {
                $groupedSessions['Hari Ini'][] = [
                    'session' => $s,
                    'time_label' => $updated->format('H:i'),
                ];
            } elseif ($updated->greaterThanOrEqualTo($now->copy()->subDays(7))) {
                $groupedSessions['Minggu Ini'][] = [
                    'session' => $s,
                    'time_label' => Format::dateShort($updated),
                ];
            } else {
                $groupedSessions['Sebelumnya'][] = [
                    'session' => $s,
                    'time_label' => Format::dateShort($updated),
                ];
            }
        }

        $analyzedSalesCount = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->count();

        $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        return view('ai.chat', [
            'restaurant' => $restaurant,
            'activeSession' => $activeSession,
            'groupedSessions' => $groupedSessions,
            'analyzedSalesCount' => $analyzedSalesCount,
            'pendingCount' => $pendingCount,
            'maxSlots' => $maxSlots,
            'prefillPrompt' => $prefillPrompt,
        ]);
    }

    public function createSession(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $session = ChatSession::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'title' => 'Percakapan Baru',
        ]);

        return redirect()->route('ai.chat', ['session' => $session->id]);
    }

    public function deleteSession(Request $request, ChatSession $session): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($session->restaurant_id === $restaurant->id, 403);

        $session->delete();

        return redirect()
            ->route('ai.chat')
            ->with('status', 'Riwayat percakapan berhasil dihapus.');
    }

    public function sendMessage(Request $request, ChatSession $session): JsonResponse|RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($session->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
        ], [
            'message.required' => 'Tulis pertanyaan terlebih dahulu sebelum mengirim.',
        ]);

        $aiMessage = $this->orchestrator->runChatTurn($session, $request->user(), $validated['message']);
        $session->touch();

        if ($request->expectsJson()) {
            $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
            $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

            return response()->json([
                'session_title' => $session->refresh()->title,
                'pending_count' => $pendingCount,
                'max_slots' => $maxSlots,
                'ai_message' => [
                    'id' => $aiMessage->id,
                    'message' => $aiMessage->message,
                    'metadata' => $aiMessage->metadata,
                    'created_at' => Format::dateTimeShort($aiMessage->created_at),
                ],
            ]);
        }

        return redirect()->route('ai.chat', ['session' => $session->id]);
    }

    public function queueBundle(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $rec = $this->orchestrator->generateBundlingRecommendation($restaurant, $request->user());

        return redirect()
            ->route('ai.bundling', ['status' => 'pending'])
            ->with('status', "Usulan \"{$rec->title}\" berhasil dimasukkan ke antrean persetujuan AI.");
    }
}
