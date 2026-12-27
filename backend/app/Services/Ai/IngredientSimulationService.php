<?php

namespace App\Services\Ai;

use App\Enums\SaleStatus;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\SaleDetail;
use App\Services\Catalog\HppCalculatorService;

class IngredientSimulationService
{
    public function __construct(
        public HppCalculatorService $hppCalculator,
    ) {}

    /**
     * Menghitung Simulasi Skor 0–100 (bobot hemat biaya vs kualitas rasa) dan dampak HPP nyata Before vs After.
     *
     * @param  array{
     *     alternative_name: string,
     *     estimated_price_per_unit: float,
     *     quality_score: float,
     *     waste_rate?: float,
     *     quality_impact_note?: string
     * }  $candidate
     * @return array<string, mixed>
     */
    public function simulate(
        Restaurant $restaurant,
        Ingredient $ingredient,
        array $candidate,
        float $wCost = 50.0,
        float $wQuality = 50.0
    ): array {
        $weightSum = max(1.0, $wCost + $wQuality);
        $normWCost = $wCost / $weightSum;
        $normWQuality = $wQuality / $weightSum;

        $affectedProducts = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->whereHas('recipes', fn ($q) => $q->where('ingredient_id', $ingredient->id))
            ->with('recipes.ingredient')
            ->get();

        $currentBasePrice = (float) $ingredient->current_price;
        $altBasePrice = max(0.01, (float) $candidate['estimated_price_per_unit']);
        $altQuality = max(1.0, min(10.0, (float) $candidate['quality_score']));

        $priceSavingsRatio = $currentBasePrice > 0
            ? max(0.0, ($currentBasePrice - $altBasePrice) / $currentBasePrice)
            : 0.0;

        // Skor hemat (0-100): penghematan 35% atau lebih mencapai nilai penuh 100
        $costScore = min(100.0, round(($priceSavingsRatio / 0.35) * 100.0, 1));
        // Skor kualitas (0-100): berbasis skala kualitas 1-10
        $qualityScore100 = round(($altQuality / 10.0) * 100.0, 1);
        $finalScore = round(($normWCost * $costScore) + ($normWQuality * $qualityScore100), 1);

        $sales30d = SaleDetail::query()
            ->selectRaw('sale_details.product_id, SUM(sale_details.quantity) as total_qty')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->where('sales.restaurant_id', $restaurant->id)
            ->where('sales.status', SaleStatus::Paid->value)
            ->where('sales.transaction_date', '>=', now('Asia/Jakarta')->subDays(30)->startOfDay())
            ->whereIn('sale_details.product_id', $affectedProducts->pluck('id')->all())
            ->groupBy('sale_details.product_id')
            ->pluck('total_qty', 'product_id');

        $productImpacts = [];
        $totalMonthlySavings = 0.0;
        $leadProduct = null;

        foreach ($affectedProducts as $product) {
            $before = $this->hppCalculator->calculateProduct($product);
            $after = $this->hppCalculator->calculateProduct($product, [
                $ingredient->id => $altBasePrice,
            ]);

            $savingsPerPortion = max(0.0, round($before['hpp'] - $after['hpp'], 2));
            $monthlyQty = max(20, (int) ($sales30d[$product->id] ?? 0));
            $monthlySavings = round($savingsPerPortion * $monthlyQty, 2);
            $totalMonthlySavings += $monthlySavings;

            $impactRow = [
                'product_id' => $product->id,
                'name' => $product->name,
                'hpp_before' => $before['hpp'],
                'hpp_after' => $after['hpp'],
                'margin_before' => $before['margin'],
                'margin_after' => $after['margin'],
                'savings_per_portion' => $savingsPerPortion,
                'estimated_monthly_savings' => $monthlySavings,
            ];
            $productImpacts[] = $impactRow;

            if ($leadProduct === null || $savingsPerPortion > $leadProduct['savings_per_portion']) {
                $leadProduct = $impactRow;
            }
        }

        return [
            'ingredient_id' => $ingredient->id,
            'ingredient_name' => $ingredient->name,
            'unit' => $ingredient->unit,
            'current_price_per_unit' => $currentBasePrice,
            'alternative_name' => (string) $candidate['alternative_name'],
            'estimated_price_per_unit' => $altBasePrice,
            'price_savings_percent' => round($priceSavingsRatio * 100, 1),
            'quality_score' => $altQuality,
            'cost_score' => $costScore,
            'quality_score_100' => $qualityScore100,
            'simulation_score' => $finalScore,
            'quality_impact_note' => (string) ($candidate['quality_impact_note'] ?? 'Kualitas dan cita rasa tetap terjaga pada level ekonomis.'),
            'lead_product' => $leadProduct,
            'affected_product_ids' => $affectedProducts->pluck('id')->values()->all(),
            'affected_product_names' => $affectedProducts->pluck('name')->values()->all(),
            'product_impacts' => $productImpacts,
            'estimated_savings_per_portion' => $leadProduct['savings_per_portion'] ?? 0.0,
            'estimated_monthly_savings' => round($totalMonthlySavings, 2),
        ];
    }
}
