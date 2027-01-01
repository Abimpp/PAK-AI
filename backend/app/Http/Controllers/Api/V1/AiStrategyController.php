<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AgentExecutionStatus;
use App\Enums\AiRecommendationType;
use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\RecommendationStatus;
use App\Http\Requests\Api\V1\ApplyStrategyBundleRequest;
use App\Http\Requests\Api\V1\ApplyStrategyPriceRequest;
use App\Http\Resources\Api\V1\AgentExecutionLogResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\PromotionResource;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\Product;
use App\Services\Ai\SalesStrategyService;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Promotion\PromotionService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AiStrategyController extends ApiController
{
    public function __construct(
        public SalesStrategyService $strategyService,
        public PromotionService $promotionService,
        public HppCalculatorService $hppCalculator,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $strategy = $this->strategyService->build($restaurant);

        $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        $recentLogs = AgentExecutionLog::forRestaurant($restaurant)
            ->whereIn('workflow_type', ['strategy', 'bundling'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return $this->ok(
            [
                'strategy' => $strategy,
                'recent_logs' => AgentExecutionLogResource::collection($recentLogs)->resolve($request),
            ],
            'Strategi penjualan berhasil dimuat.',
            [
                'quota' => [
                    'pending_count' => $pendingCount,
                    'max_slots' => $maxSlots,
                    'remaining_slots' => max(0, $maxSlots - $pendingCount),
                ],
            ],
        );
    }

    public function applyBundle(ApplyStrategyBundleRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $validated = $request->validated();

        $promo = $this->promotionService->create($restaurant, $request->user(), [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? 'Strategi penjualan hasil persetujuan Owner di Asisten AI.',
            'type' => $validated['type'],
            'source' => PromotionSource::Ai,
            'promo_price' => $validated['promo_price'],
            'status' => PromotionStatus::Approved,
            'start_date' => now('Asia/Jakarta'),
            'end_date' => now('Asia/Jakarta')->addDays(30),
            'items' => $validated['items'],
        ]);

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'workflow_type' => 'strategy',
            'step_order' => 1,
            'tool_name' => 'approve_strategy_promotion',
            'input_payload' => ['type' => $validated['type'], 'promo_price' => (float) $validated['promo_price']],
            'output_summary' => ['promotion_id' => $promo->id, 'status' => 'approved'],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 12,
        ]);

        return $this->created(
            new PromotionResource($promo->load('details.product:id,name,selling_price')),
            "Strategi promo \"{$promo->name}\" berhasil disetujui dan langsung aktif.",
        );
    }

    public function applyPrice(ApplyStrategyPriceRequest $request, Product $product): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($product, $restaurant);

        $validated = $request->validated();
        $liveHpp = $this->hppCalculator->calculateProduct($product)['hpp'];
        $snapshot = isset($validated['cost_snapshot']) ? (float) $validated['cost_snapshot'] : $liveHpp;

        if ($snapshot > 0 && (abs($liveHpp - $snapshot) / $snapshot) > 0.05) {
            throw ValidationException::withMessages([
                'cost_snapshot' => "HPP \"{$product->name}\" telah berubah sejak saran dibuat (dari ".Format::rupiah($snapshot).' menjadi '.Format::rupiah($liveHpp).'). Muat ulang strategi untuk Harga Saran terbaru.',
            ]);
        }

        $oldPrice = (float) $product->selling_price;
        $newPrice = round((float) $validated['new_price'], 2);
        $product->update(['selling_price' => $newPrice]);

        if (! empty($validated['recommendation_id'])) {
            AiRecommendation::forRestaurant($restaurant)
                ->whereKey($validated['recommendation_id'])
                ->where('type', AiRecommendationType::PriceAdjustment)
                ->update(['status' => RecommendationStatus::Approved]);
        }

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'workflow_type' => 'strategy',
            'step_order' => 1,
            'tool_name' => 'approve_suggested_price',
            'input_payload' => ['product' => $product->name, 'old_price' => $oldPrice, 'new_price' => $newPrice],
            'output_summary' => ['stale_check' => 'passed', 'live_hpp' => $liveHpp],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 9,
        ]);

        $product->refresh()->load(['category:id,name', 'recipes.ingredient']);
        $product->setAttribute('hpp_metrics', $this->hppCalculator->calculateProduct($product));

        return $this->ok(
            new ProductResource($product),
            "Harga jual \"{$product->name}\" berhasil diperbarui dari ".Format::rupiah($oldPrice).' menjadi '.Format::rupiah($newPrice).'.',
        );
    }
}
