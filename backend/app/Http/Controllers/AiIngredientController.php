<?php

namespace App\Http\Controllers;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Models\Ingredient;
use App\Models\Product;
use App\Services\Ai\AgentOrchestratorService;
use App\Services\Ai\IngredientSimulationService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiIngredientController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public AgentOrchestratorService $orchestrator,
        public IngredientSimulationService $simulationService,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $productFilter = (string) $request->query('product', 'all');
        $wCost = max(10, min(90, (int) $request->query('w_cost', 50)));
        $wQuality = 100 - $wCost;

        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $pendingPromoCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        $rawRecs = AiRecommendation::forRestaurant($restaurant)
            ->where('type', AiRecommendationType::Ingredient)
            ->where('status', RecommendationStatus::Pending)
            ->with('executionLogs')
            ->latest('created_at')
            ->get();

        $ingredientIds = $rawRecs->map(fn (AiRecommendation $r): ?string => $r->recommendation_data['ingredient_id'] ?? null)
            ->filter()
            ->unique()
            ->all();

        $ingredientsById = Ingredient::forRestaurant($restaurant)
            ->whereIn('id', $ingredientIds)
            ->get()
            ->keyBy('id');

        $cards = [];
        $applyPayloads = [];

        foreach ($rawRecs as $rec) {
            $data = (array) ($rec->recommendation_data ?? []);
            $ingId = (string) ($data['ingredient_id'] ?? '');
            $ingredient = $ingredientsById->get($ingId);

            if ($ingredient) {
                $liveSim = $this->simulationService->simulate($restaurant, $ingredient, [
                    'alternative_name' => (string) ($data['alternative_name'] ?? 'Alternatif AI'),
                    'estimated_price_per_unit' => (float) ($data['estimated_price_per_unit'] ?? $ingredient->current_price),
                    'quality_score' => (float) ($data['quality_score'] ?? 8.0),
                    'quality_impact_note' => (string) ($data['quality_impact_note'] ?? $rec->explanation),
                ], $wCost, $wQuality);
            } else {
                $liveSim = $data;
            }

            $affectedIds = (array) ($liveSim['affected_product_ids'] ?? []);
            if ($productFilter !== 'all' && ! in_array($productFilter, $affectedIds, true)) {
                continue;
            }

            $unit = (string) ($liveSim['unit'] ?? 'gram');
            [$mult, $unitLabel] = match (mb_strtolower($unit)) {
                'gram' => [1000.0, 'kg'],
                'ml' => [1000.0, 'L'],
                default => [1.0, $unit],
            };

            $currentDisplayPrice = Format::rupiah((float) ($liveSim['current_price_per_unit'] ?? 0) * $mult).'/'.$unitLabel;
            $altDisplayPrice = Format::rupiah((float) ($liveSim['estimated_price_per_unit'] ?? 0) * $mult).'/'.$unitLabel;

            $affectedNames = (array) ($liveSim['affected_product_names'] ?? []);
            $affectedSummary = count($affectedNames) > 1
                ? $affectedNames[0].' & '.(count($affectedNames) - 1).' lainnya'
                : ($affectedNames[0] ?? 'Menu Terkait');

            $lead = $liveSim['lead_product'] ?? null;

            $cards[] = [
                'rec' => $rec,
                'sim' => $liveSim,
                'ingredient_name' => (string) ($liveSim['ingredient_name'] ?? 'Bahan Baku'),
                'current_price_label' => $currentDisplayPrice,
                'alt_name' => (string) ($liveSim['alternative_name'] ?? $rec->title),
                'alt_price_label' => $altDisplayPrice,
                'alert_badge' => (string) ($data['alert_badge'] ?? 'Kenaikan Harga'),
                'affected_summary' => $affectedSummary,
                'lead_product' => $lead,
                'apply_url' => route('ai.ingredients.apply', $rec),
                'reject_url' => route('ai.ingredients.reject', $rec),
            ];

            $applyPayloads[$rec->id] = [
                'id' => $rec->id,
                'ingredient_name' => (string) ($liveSim['ingredient_name'] ?? 'Bahan Baku'),
                'alt_name' => (string) ($liveSim['alternative_name'] ?? $rec->title),
                'alt_price_label' => $altDisplayPrice,
                'apply_url' => route('ai.ingredients.apply', $rec),
                'products' => array_map(fn (array $p): array => [
                    'id' => $p['product_id'],
                    'name' => $p['name'],
                    'hpp_before' => Format::rupiah($p['hpp_before']),
                    'hpp_after' => Format::rupiah($p['hpp_after']),
                ], (array) ($liveSim['product_impacts'] ?? [])),
            ];
        }

        return view('ai.ingredients', [
            'restaurant' => $restaurant,
            'cards' => $cards,
            'applyPayloads' => $applyPayloads,
            'products' => $products,
            'productFilter' => $productFilter,
            'wCost' => $wCost,
            'wQuality' => $wQuality,
            'pendingCount' => $pendingPromoCount,
            'maxSlots' => $maxSlots,
        ]);
    }

    public function analyze(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $wCost = max(10, min(90, (int) $request->input('w_cost', 50)));
        $wQuality = 100 - $wCost;

        $created = $this->orchestrator->analyzeIngredientAlternatives($restaurant, $request->user(), $wCost, $wQuality);

        return redirect()
            ->route('ai.ingredients', ['w_cost' => $wCost])
            ->with('status', 'Analisis selesai: Asisten AI menyiapkan '.count($created).' rekomendasi alternatif bahan baku dengan Simulasi Skor 0–100.');
    }

    public function apply(Request $request, AiRecommendation $recommendation): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($recommendation->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['uuid'],
        ]);

        $result = $this->orchestrator->applyIngredientAlternative(
            $recommendation,
            $request->user(),
            $validated['product_ids'] ?? []
        );

        return redirect()
            ->route('ai.ingredients')
            ->with('status', "Alternatif \"{$result['alternative_ingredient']->name}\" berhasil diterapkan ke {$result['updated_recipes_count']} resep menu. HPP telah diperbarui.");
    }

    public function reject(Request $request, AiRecommendation $recommendation): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($recommendation->restaurant_id === $restaurant->id, 403);

        $this->orchestrator->rejectRecommendation($recommendation);

        return redirect()
            ->route('ai.ingredients')
            ->with('status', 'Rekomendasi alternatif bahan telah diabaikan.');
    }
}
