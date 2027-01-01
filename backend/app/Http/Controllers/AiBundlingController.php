<?php

namespace App\Http\Controllers;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Services\Ai\AgentOrchestratorService;
use App\Support\ActiveRestaurantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiBundlingController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public AgentOrchestratorService $orchestrator,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $statusFilter = (string) $request->query('status', 'pending');
        if (! in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $statusFilter = 'pending';
        }

        $promoTypes = [AiRecommendationType::Bundling->value, AiRecommendationType::SalesStrategy->value];

        $pendingCount = AiRecommendation::forRestaurant($restaurant)
            ->whereIn('type', $promoTypes)
            ->where('status', RecommendationStatus::Pending)
            ->count();

        $approvedCount = AiRecommendation::forRestaurant($restaurant)
            ->whereIn('type', $promoTypes)
            ->where('status', RecommendationStatus::Approved)
            ->count();

        $rejectedCount = AiRecommendation::forRestaurant($restaurant)
            ->whereIn('type', $promoTypes)
            ->where('status', RecommendationStatus::Rejected)
            ->count();

        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
        $remainingSlots = max(0, $maxSlots - $pendingCount);

        $recommendations = AiRecommendation::forRestaurant($restaurant)
            ->whereIn('type', $promoTypes)
            ->where('status', $statusFilter)
            ->with('executionLogs')
            ->latest('created_at')
            ->get();

        $editPayloads = $recommendations->mapWithKeys(function (AiRecommendation $rec): array {
            $data = (array) ($rec->recommendation_data ?? []);

            return [
                $rec->id => [
                    'id' => $rec->id,
                    'title' => $rec->title,
                    'normal_price' => (float) ($data['normal_price'] ?? 0),
                    'promo_price' => (float) ($data['promo_price'] ?? 0),
                    'approve_url' => route('ai.recommendations.approve', $rec),
                ],
            ];
        })->all();

        return view('ai.bundling', [
            'restaurant' => $restaurant,
            'recommendations' => $recommendations,
            'editPayloads' => $editPayloads,
            'statusFilter' => $statusFilter,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'maxSlots' => $maxSlots,
            'remainingSlots' => $remainingSlots,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $rec = $this->orchestrator->generateBundlingRecommendation($restaurant, $request->user());

        return redirect()
            ->route('ai.bundling', ['status' => 'pending'])
            ->with('status', "Usulan baru \"{$rec->title}\" berhasil dibuat oleh Asisten AI dan menunggu persetujuan Anda.");
    }

    public function approve(Request $request, AiRecommendation $recommendation): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($recommendation->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'promo_price' => ['nullable', 'numeric', 'min:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'promo_price.min' => 'Harga promo minimal Rp 100.',
            'end_date.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $overrides = array_filter($validated, fn ($v): bool => $v !== null && $v !== '');
        $promotion = $this->orchestrator->approveBundlingRecommendation($recommendation, $request->user(), $overrides);

        return redirect()
            ->route('ai.bundling', ['status' => 'pending'])
            ->with('status', "Promo \"{$promotion->name}\" disetujui dan langsung aktif di Kasir (POS) serta Promo Manager.");
    }

    public function reject(Request $request, AiRecommendation $recommendation): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($recommendation->restaurant_id === $restaurant->id, 403);

        $this->orchestrator->rejectRecommendation($recommendation);

        return redirect()
            ->route('ai.bundling', ['status' => 'pending'])
            ->with('status', "Usulan \"{$recommendation->title}\" ditolak. 1 slot pending kini tersedia kembali.");
    }
}
