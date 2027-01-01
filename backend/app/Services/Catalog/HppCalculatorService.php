<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Support\Collection;

class HppCalculatorService
{
    public static function effectiveUnitPrice(float $unitPrice, float $wasteRate = 0.0): float
    {
        $clampedWaste = max(0.0, min(0.95, $wasteRate));

        return $unitPrice / (1.0 - $clampedWaste);
    }

    public static function margin(float $sellingPrice, float $hpp): float
    {
        return $sellingPrice > 0 ? ($sellingPrice - $hpp) / $sellingPrice : 0.0;
    }

    public static function markup(float $sellingPrice, float $hpp): float
    {
        return $hpp > 0 ? ($sellingPrice - $hpp) / $hpp : 0.0;
    }

    public static function suggestedPrice(float $hpp, float $targetMargin, int $roundingStep = 500): ?int
    {
        $denominator = 1.0 - $targetMargin;

        if ($denominator <= 0 || $roundingStep <= 0) {
            return null;
        }

        return (int) (ceil(round($hpp / $denominator, 2) / $roundingStep) * $roundingStep);
    }

    public static function breakEvenPortions(float $fixedCostMonthly, float $sellingPrice, float $hpp): ?int
    {
        if ($fixedCostMonthly <= 0) {
            return 0;
        }

        $profitPerPortion = $sellingPrice - $hpp;

        return $profitPerPortion > 0 ? (int) ceil($fixedCostMonthly / $profitPerPortion) : null;
    }

    /**
     * Formula simulasi harga tayang untuk platform ojek online pihak ketiga (GoFood/GrabFood/ShopeeFood).
     */
    public static function onlineDeliveryPrice(
        float $targetNetRevenue,
        float $commissionRate,
        float $discountRate = 0.0,
        int $roundingStep = 100
    ): ?int {
        $factor = (1.0 - $commissionRate) * (1.0 - $discountRate);

        if ($targetNetRevenue <= 0 || $factor <= 0 || $roundingStep <= 0) {
            return null;
        }

        return (int) (ceil(($targetNetRevenue / $factor) / $roundingStep) * $roundingStep);
    }

    /**
     * @param  array<string, float>  $ingredientPriceOverrides  [ingredient_id => unit_price]
     * @return array{
     *     product_id: string,
     *     name: string,
     *     selling_price: float,
     *     ingredient_cost: float,
     *     packaging_cost: float,
     *     labor_cost: float,
     *     overhead_cost: float,
     *     batch_cost: float,
     *     batch_portions: int,
     *     hpp: float,
     *     profit_per_portion: float,
     *     margin: float,
     *     markup: float,
     *     target_margin: float,
     *     suggested_price: ?int,
     *     break_even_portions: ?int,
     *     is_below_target: bool,
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function calculateProduct(Product $product, array $ingredientPriceOverrides = []): array
    {
        $product->loadMissing('recipes.ingredient');

        $ingredientCost = 0.0;
        $items = [];

        foreach ($product->recipes as $recipe) {
            $ingredient = $recipe->ingredient;
            if (! $ingredient) {
                continue;
            }

            $basePrice = $ingredientPriceOverrides[$ingredient->id] ?? (float) $ingredient->current_price;
            $wasteRate = (float) $ingredient->waste_rate;
            $effectivePrice = self::effectiveUnitPrice($basePrice, $wasteRate);
            $qty = (float) $recipe->quantity;
            $subtotal = round($qty * $effectivePrice, 2);
            $ingredientCost += $subtotal;

            $items[] = [
                'recipe_id' => $recipe->id,
                'ingredient_id' => $ingredient->id,
                'name' => $ingredient->name,
                'brand' => $ingredient->brand,
                'unit' => $ingredient->unit,
                'quantity' => $qty,
                'unit_price' => $basePrice,
                'waste_rate' => $wasteRate,
                'effective_unit_price' => round($effectivePrice, 4),
                'subtotal' => $subtotal,
            ];
        }

        $packaging = (float) $product->packaging_cost;
        $labor = (float) $product->labor_cost;
        $overhead = (float) $product->overhead_cost;
        $portions = max(1, (int) $product->batch_portions);

        $batchCost = round($ingredientCost + $packaging + $labor + $overhead, 2);
        $hpp = round($batchCost / $portions, 2);

        $sellingPrice = (float) $product->selling_price;
        $profit = round($sellingPrice - $hpp, 2);
        $margin = round(self::margin($sellingPrice, $hpp), 4);
        $markup = round(self::markup($sellingPrice, $hpp), 4);
        $targetMargin = (float) $product->target_margin;
        $roundingStep = (int) config('serbai.business.price_rounding_step', 500);

        return [
            'product_id' => $product->id,
            'name' => $product->name,
            'selling_price' => $sellingPrice,
            'ingredient_cost' => round($ingredientCost, 2),
            'packaging_cost' => $packaging,
            'labor_cost' => $labor,
            'overhead_cost' => $overhead,
            'batch_cost' => $batchCost,
            'batch_portions' => $portions,
            'hpp' => $hpp,
            'profit_per_portion' => $profit,
            'margin' => $margin,
            'markup' => $markup,
            'target_margin' => $targetMargin,
            'suggested_price' => self::suggestedPrice($hpp, $targetMargin, $roundingStep),
            'break_even_portions' => self::breakEvenPortions((float) $product->fixed_cost_monthly, $sellingPrice, $hpp),
            'is_below_target' => $margin < $targetMargin,
            'items' => $items,
        ];
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return array<string, array<string, mixed>>
     */
    public function calculateForCollection(Collection $products): array
    {
        $products->loadMissing('recipes.ingredient');

        $results = [];
        foreach ($products as $product) {
            $results[$product->id] = $this->calculateProduct($product);
        }

        return $results;
    }
}
