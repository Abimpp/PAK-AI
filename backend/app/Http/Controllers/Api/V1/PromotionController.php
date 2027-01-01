<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Http\Requests\StorePromotionRequest;
use App\Http\Resources\Api\V1\PromotionResource;
use App\Models\AiRecommendation;
use App\Models\Promotion;
use App\Services\Promotion\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends ApiController
{
    public function __construct(
        public PromotionService $promotionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $statusFilter = (string) $request->query('status', 'all');
        $sourceFilter = (string) $request->query('source', 'all');

        $allPromotions = Promotion::forRestaurant($restaurant)
            ->with('details.product:id,name,selling_price')
            ->latest('created_at')
            ->get();

        $counts = [
            'active' => 0,
            'scheduled' => 0,
            'ended' => 0,
        ];

        $filtered = $allPromotions->filter(function (Promotion $promo) use (&$counts, $statusFilter, $sourceFilter): bool {
            $stateKey = match ($promo->displayState()) {
                'Aktif' => 'active',
                'Terjadwal' => 'scheduled',
                default => 'ended',
            };
            $counts[$stateKey]++;

            if ($statusFilter !== 'all' && $stateKey !== $statusFilter) {
                return false;
            }
            if ($sourceFilter !== 'all' && $promo->source->value !== $sourceFilter) {
                return false;
            }

            return true;
        })->values();

        $pendingAiCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        return $this->ok(
            PromotionResource::collection($filtered)->resolve($request),
            'Daftar promo berhasil dimuat.',
            [
                'counts' => $counts,
                'ai_quota' => [
                    'pending_count' => $pendingAiCount,
                    'max_slots' => $maxSlots,
                    'remaining_slots' => max(0, $maxSlots - $pendingAiCount),
                ],
            ],
        );
    }

    public function store(StorePromotionRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $data = $request->validated();

        $promo = $this->promotionService->create($restaurant, $request->user(), [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'source' => PromotionSource::Manual,
            'promo_price' => $data['promo_price'],
            'status' => PromotionStatus::Approved,
            'start_date' => ! empty($data['start_date']) ? $data['start_date'].' 00:00:00' : null,
            'end_date' => ! empty($data['end_date']) ? $data['end_date'].' 23:59:59' : null,
            'items' => $data['items'],
        ]);

        return $this->created(
            new PromotionResource($promo->load('details.product:id,name,selling_price')),
            "Promo \"{$promo->name}\" berhasil dibuat dan langsung tersedia di Kasir (POS).",
        );
    }

    public function show(Request $request, Promotion $promotion): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($promotion, $restaurant);

        $promotion->load('details.product:id,name,selling_price');

        return $this->ok(new PromotionResource($promotion), 'Detail promo berhasil dimuat.');
    }

    public function update(StorePromotionRequest $request, Promotion $promotion): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($promotion, $restaurant);

        $data = $request->validated();

        $updated = $this->promotionService->update($promotion, [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'promo_price' => $data['promo_price'],
            'start_date' => ! empty($data['start_date']) ? $data['start_date'].' 00:00:00' : null,
            'end_date' => ! empty($data['end_date']) ? $data['end_date'].' 23:59:59' : null,
            'items' => $data['items'],
        ]);

        return $this->ok(
            new PromotionResource($updated->load('details.product:id,name,selling_price')),
            "Promo \"{$updated->name}\" berhasil diperbarui.",
        );
    }

    public function toggle(Request $request, Promotion $promotion): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($promotion, $restaurant);

        $updated = $this->promotionService->toggleStatus($promotion);
        $updated->load('details.product:id,name,selling_price');
        $label = $updated->status === PromotionStatus::Approved ? 'diaktifkan' : 'diakhiri';

        return $this->ok(
            new PromotionResource($updated),
            "Promo \"{$updated->name}\" berhasil {$label}.",
        );
    }

    public function destroy(Request $request, Promotion $promotion): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($promotion, $restaurant);

        $promotion->delete();

        return $this->ok(null, 'Promo berhasil dihapus.');
    }
}
