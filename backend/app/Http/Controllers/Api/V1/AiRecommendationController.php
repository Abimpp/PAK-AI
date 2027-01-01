<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Http\Requests\Api\V1\ApplyIngredientRecommendationRequest;
use App\Http\Requests\Api\V1\ApproveAiRecommendationRequest;
use App\Http\Resources\Api\V1\AiRecommendationResource;
use App\Http\Resources\Api\V1\IngredientResource;
use App\Http\Resources\Api\V1\PromotionResource;
use App\Models\AiRecommendation;
use App\Models\Ingredient;
use App\Models\Restaurant;
use App\Services\Ai\AgentOrchestratorService;
use App\Services\Ai\IngredientSimulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AiRecommendationController extends ApiController
{
    public function __construct(
        public AgentOrchestratorService $orchestrator,
        public IngredientSimulationService $simulationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $typeFilter = (string) $request->query('type', 'promo');
        $statusFilter = (string) $request->query('status', 'pending');
        $productId = trim((string) $request->query('product_id', ''));
        $wCost = max(10, min(90, (int) $request->query('w_cost', 50)));
        $wQuality = 100 - $wCost;

        $promoTypes = [AiRecommendationType::Bundling->value, AiRecommendationType::SalesStrategy->value];

        $query = AiRecommendation::forRestaurant($restaurant)
            ->with('executionLogs')
            ->latest('created_at');

        match ($typeFilter) {
            'promo' => $query->whereIn('type', $promoTypes),
            'bundling' => $query->where('type', AiRecommendationType::Bundling),
            'sales_strategy' => $query->where('type', AiRecommendationType::SalesStrategy),
            'ingredient' => $query->where('type', AiRecommendationType::Ingredient),
            'price_adjustment' => $query->where('type', AiRecommendationType::PriceAdjustment),
            default => null,
        };

        if ($statusFilter !== 'all' && RecommendationStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        $recommendations = $query->get();

        $ingredientIds = $recommendations
            ->filter(fn (AiRecommendation $rec): bool => $rec->type === AiRecommendationType::Ingredient)
            ->map(fn (AiRecommendation $rec): ?string => $rec->recommendation_data['ingredient_id'] ?? null)
            ->filter()
            ->unique()
            ->all();

        $ingredientsById = $ingredientIds !== []
            ? Ingredient::forRestaurant($restaurant)->whereIn('id', $ingredientIds)->get()->keyBy('id')
            : collect();

        $filtered = $recommendations->filter(function (AiRecommendation $rec) use ($restaurant, $ingredientsById, $wCost, $wQuality, $productId): bool {
            if ($rec->type !== AiRecommendationType::Ingredient) {
                return true;
            }

            $data = (array) ($rec->recommendation_data ?? []);
            $ingredient = $ingredientsById->get((string) ($data['ingredient_id'] ?? ''));

            $liveSim = $ingredient
                ? $this->simulationService->simulate($restaurant, $ingredient, [
                    'alternative_name' => (string) ($data['alternative_name'] ?? 'Alternatif AI'),
                    'estimated_price_per_unit' => (float) ($data['estimated_price_per_unit'] ?? $ingredient->current_price),
                    'quality_score' => (float) ($data['quality_score'] ?? 8.0),
                    'quality_impact_note' => (string) ($data['quality_impact_note'] ?? $rec->explanation),
                ], $wCost, $wQuality)
                : $data;

            $rec->setAttribute('live_simulation', $liveSim);

            if ($productId !== '' && $productId !== 'all') {
                $affectedIds = (array) ($liveSim['affected_product_ids'] ?? []);

                return in_array($productId, $affectedIds, true);
            }

            return true;
        })->values();

        $counts = [
            'pending' => AiRecommendation::forRestaurant($restaurant)->whereIn('type', $promoTypes)->where('status', RecommendationStatus::Pending)->count(),
            'approved' => AiRecommendation::forRestaurant($restaurant)->whereIn('type', $promoTypes)->where('status', RecommendationStatus::Approved)->count(),
            'rejected' => AiRecommendation::forRestaurant($restaurant)->whereIn('type', $promoTypes)->where('status', RecommendationStatus::Rejected)->count(),
        ];

        return $this->ok(
            AiRecommendationResource::collection($filtered)->resolve($request),
            'Daftar rekomendasi AI berhasil dimuat.',
            [
                'quota' => $this->quotaMeta($restaurant),
                'counts' => $counts,
                'weights' => ['w_cost' => $wCost, 'w_quality' => $wQuality],
            ],
        );
    }

    public function generateBundling(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $rec = $this->orchestrator->generateBundlingRecommendation($restaurant, $request->user());

        return $this->created(
            new AiRecommendationResource($rec),
            "Usulan baru \"{$rec->title}\" berhasil dibuat oleh Asisten AI dan menunggu persetujuan Anda.",
            ['quota' => $this->quotaMeta($restaurant)],
        );
    }

    public function approve(ApproveAiRecommendationRequest $request, AiRecommendation $recommendation): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($recommendation, $restaurant);

        if (! in_array($recommendation->type, [AiRecommendationType::Bundling, AiRecommendationType::SalesStrategy], true)) {
            throw ValidationException::withMessages([
                'recommendation' => 'Hanya rekomendasi promo bundling atau strategi penjualan yang dapat disetujui melalui endpoint ini.',
            ]);
        }

        $overrides = array_filter(
            $request->validated(),
            fn (mixed $value): bool => $value !== null && $value !== '',
        );

        $promotion = $this->orchestrator->approveBundlingRecommendation($recommendation, $request->user(), $overrides);
        $promotion->load('details.product:id,name,selling_price');
        $recommendation->refresh()->load('executionLogs');

        return $this->ok(
            [
                'promotion' => (new PromotionResource($promotion))->resolve($request),
                'recommendation' => (new AiRecommendationResource($recommendation))->resolve($request),
            ],
            "Promo \"{$promotion->name}\" disetujui dan langsung aktif.",
            ['quota' => $this->quotaMeta($restaurant)],
        );
    }

    public function reject(Request $request, AiRecommendation $recommendation): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($recommendation, $restaurant);

        $rejected = $this->orchestrator->rejectRecommendation($recommendation);
        $rejected->load('executionLogs');

        return $this->ok(
            new AiRecommendationResource($rejected),
            "Usulan \"{$rejected->title}\" ditolak.",
            ['quota' => $this->quotaMeta($restaurant)],
        );
    }

    public function analyzeIngredients(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $validated = $request->validate([
            'w_cost' => ['nullable', 'integer', 'min:10', 'max:90'],
        ], [
            'w_cost.min' => 'Bobot hemat biaya minimal 10.',
            'w_cost.max' => 'Bobot hemat biaya maksimal 90.',
        ]);

        $wCost = (int) ($validated['w_cost'] ?? 50);
        $wQuality = 100 - $wCost;

        $created = $this->orchestrator->analyzeIngredientAlternatives($restaurant, $request->user(), $wCost, $wQuality);

        return $this->created(
            AiRecommendationResource::collection(collect($created))->resolve($request),
            'Analisis selesai: Asisten AI menyiapkan '.count($created).' rekomendasi alternatif bahan baku.',
            ['weights' => ['w_cost' => $wCost, 'w_quality' => $wQuality]],
        );
    }

    public function applyIngredient(ApplyIngredientRecommendationRequest $request, AiRecommendation $recommendation): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($recommendation, $restaurant);

        $result = $this->orchestrator->applyIngredientAlternative(
            $recommendation,
            $request->user(),
            $request->validated('product_ids') ?? [],
        );

        $altIngredient = $result['alternative_ingredient']->load([
            'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
            'recipes.product:id,name',
        ]);

        return $this->ok(
            [
                'alternative_ingredient' => (new IngredientResource($altIngredient))->resolve($request),
                'updated_recipes_count' => $result['updated_recipes_count'],
                'recommendation' => (new AiRecommendationResource($recommendation->refresh()))->resolve($request),
            ],
            "Alternatif \"{$altIngredient->name}\" berhasil diterapkan ke {$result['updated_recipes_count']} resep menu.",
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
