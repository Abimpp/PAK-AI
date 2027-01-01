<?php

namespace App\Services\Catalog;

use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Models\Restaurant;
use App\Models\Sale;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    /**
     * @var array<string, array<string, float>>
     */
    private const UNIT_CONVERSIONS = [
        'gram' => [
            'gram' => 1.0,
            'g' => 1.0,
            'gr' => 1.0,
            'ons' => 100.0,
            'kg' => 1000.0,
            'kilogram' => 1000.0,
        ],
        'ml' => [
            'ml' => 1.0,
            'liter' => 1000.0,
            'l' => 1000.0,
        ],
        'pcs' => [
            'pcs' => 1.0,
            'buah' => 1.0,
            'butir' => 1.0,
            'lusin' => 12.0,
            'krat' => 30.0,
        ],
    ];

    /**
     * @return array{quantity: float, factor: float}
     */
    public static function convertToBaseUnit(float $quantity, string $inputUnit, string $baseUnit): array
    {
        $from = mb_strtolower(trim($inputUnit));
        $to = mb_strtolower(trim($baseUnit));

        if ($from === '' || $from === $to) {
            return ['quantity' => round($quantity, 3), 'factor' => 1.0];
        }

        $factor = self::UNIT_CONVERSIONS[$to][$from] ?? null;
        if ($factor === null) {
            throw new InvalidArgumentException("Satuan \"{$inputUnit}\" tidak dapat dikonversi ke satuan dasar \"{$baseUnit}\".");
        }

        return [
            'quantity' => round($quantity * $factor, 3),
            'factor' => $factor,
        ];
    }

    public static function convertUnitPriceToBase(float $pricePerInputUnit, string $inputUnit, string $baseUnit): float
    {
        $conversion = self::convertToBaseUnit(1.0, $inputUnit, $baseUnit);

        return round($pricePerInputUnit / $conversion['factor'], 4);
    }

    public function updateStockAndPrice(
        Ingredient $ingredient,
        ?float $stockDelta = null,
        ?float $newBaseUnitPrice = null,
        ?string $inputUnit = null,
        ?CarbonInterface $recordedAt = null
    ): Ingredient {
        return DB::transaction(function () use ($ingredient, $stockDelta, $newBaseUnitPrice, $inputUnit, $recordedAt): Ingredient {
            $locked = Ingredient::whereKey($ingredient->id)->lockForUpdate()->firstOrFail();
            $unit = $inputUnit ?: $locked->unit;

            if ($stockDelta !== null && abs($stockDelta) > 0.0001) {
                $converted = self::convertToBaseUnit($stockDelta, $unit, $locked->unit);
                $locked->stock = round((float) $locked->stock + $converted['quantity'], 3);
            }

            if ($newBaseUnitPrice !== null && $newBaseUnitPrice > 0) {
                $convertedPrice = self::convertUnitPriceToBase($newBaseUnitPrice, $unit, $locked->unit);
                $oldPrice = (float) $locked->current_price;

                if (abs($oldPrice - $convertedPrice) > 0.0001) {
                    IngredientPriceHistory::create([
                        'ingredient_id' => $locked->id,
                        'old_price' => $oldPrice > 0 ? $oldPrice : null,
                        'price' => $convertedPrice,
                        'recorded_at' => $recordedAt ?? now(),
                    ]);
                    $locked->current_price = $convertedPrice;
                }
            }

            $locked->save();

            return $locked->refresh();
        });
    }

    public function adjustPhysicalStock(Ingredient $ingredient, float $actualStock, ?string $inputUnit = null): Ingredient
    {
        $converted = self::convertToBaseUnit($actualStock, $inputUnit ?: $ingredient->unit, $ingredient->unit);

        $ingredient->update([
            'stock' => max(0, $converted['quantity']),
        ]);

        return $ingredient->refresh();
    }

    /**
     * Non-blocking POS stock deduction: transaksi tetap jalan, mengembalikan daftar peringatan stok kritis/habis.
     *
     * @return array<int, array{ingredient_id: string, name: string, stock: float, minimum_stock: float, unit: string}>
     */
    public function deductForSale(Sale $sale): array
    {
        $sale->loadMissing('details.product.recipes.ingredient');

        $consumption = $this->aggregateSaleIngredientUsage($sale);
        if ($consumption === []) {
            return [];
        }

        $warnings = [];
        $ingredients = Ingredient::whereIn('id', array_keys($consumption))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($consumption as $ingredientId => $usedQty) {
            $ingredient = $ingredients->get($ingredientId);
            if (! $ingredient) {
                continue;
            }

            $ingredient->stock = round((float) $ingredient->stock - $usedQty, 3);
            $ingredient->save();

            if ($ingredient->isLowStock()) {
                $warnings[] = [
                    'ingredient_id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'stock' => (float) $ingredient->stock,
                    'minimum_stock' => (float) $ingredient->minimum_stock,
                    'unit' => $ingredient->unit,
                ];
            }
        }

        return $warnings;
    }

    public function restoreForVoidSale(Sale $sale): void
    {
        $sale->loadMissing('details.product.recipes.ingredient');

        $consumption = $this->aggregateSaleIngredientUsage($sale);
        if ($consumption === []) {
            return;
        }

        $ingredients = Ingredient::whereIn('id', array_keys($consumption))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($consumption as $ingredientId => $usedQty) {
            $ingredient = $ingredients->get($ingredientId);
            if (! $ingredient) {
                continue;
            }

            $ingredient->stock = round((float) $ingredient->stock + $usedQty, 3);
            $ingredient->save();
        }
    }

    /**
     * @return array{
     *     low_stock: array<int, array<string, mixed>>,
     *     price_spikes: array<int, array<string, mixed>>,
     *     summary: array{low_stock_count: int, price_spike_count: int}
     * }
     */
    public function getAlerts(Restaurant $restaurant, ?float $spikeThreshold = null): array
    {
        $threshold = $spikeThreshold ?? (float) config('serbai.ai.price_spike_threshold', 0.15);

        $ingredients = Ingredient::forRestaurant($restaurant)
            ->with(['priceHistories' => fn ($q) => $q->limit(2), 'recipes'])
            ->orderBy('name')
            ->get();

        $lowStock = [];
        $priceSpikes = [];

        foreach ($ingredients as $ingredient) {
            if ($ingredient->isLowStock()) {
                $lowStock[] = [
                    'ingredient_id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'stock' => (float) $ingredient->stock,
                    'minimum_stock' => (float) $ingredient->minimum_stock,
                    'unit' => $ingredient->unit,
                    'is_critical' => (float) $ingredient->stock <= ((float) $ingredient->minimum_stock * 0.5),
                ];
            }

            $latestHistory = $ingredient->priceHistories->first();
            $previousPrice = $latestHistory?->old_price !== null
                ? (float) $latestHistory->old_price
                : ($ingredient->priceHistories->get(1)?->price !== null ? (float) $ingredient->priceHistories->get(1)->price : null);

            if ($previousPrice !== null && $previousPrice > 0) {
                $currentPrice = (float) $ingredient->current_price;
                $changeRatio = ($currentPrice - $previousPrice) / $previousPrice;

                if ($changeRatio >= $threshold) {
                    $priceSpikes[] = [
                        'ingredient_id' => $ingredient->id,
                        'name' => $ingredient->name,
                        'previous_price' => $previousPrice,
                        'current_price' => $currentPrice,
                        'unit' => $ingredient->unit,
                        'change_ratio' => round($changeRatio, 4),
                        'affected_products_count' => $ingredient->recipes->pluck('product_id')->unique()->count(),
                    ];
                }
            }
        }

        usort($priceSpikes, fn (array $a, array $b): int => $b['change_ratio'] <=> $a['change_ratio']);

        return [
            'low_stock' => $lowStock,
            'price_spikes' => $priceSpikes,
            'summary' => [
                'low_stock_count' => count($lowStock),
                'price_spike_count' => count($priceSpikes),
            ],
        ];
    }

    /**
     * @return array<string, float> [ingredient_id => total_qty]
     */
    private function aggregateSaleIngredientUsage(Sale $sale): array
    {
        $usage = [];

        foreach ($sale->details as $detail) {
            $product = $detail->product;
            if (! $product) {
                continue;
            }

            $portionsPerBatch = max(1, (int) $product->batch_portions);
            $factor = $detail->quantity / $portionsPerBatch;

            foreach ($product->recipes as $recipe) {
                $qty = (float) $recipe->quantity * $factor;
                if ($qty <= 0) {
                    continue;
                }

                $usage[$recipe->ingredient_id] = round(($usage[$recipe->ingredient_id] ?? 0.0) + $qty, 3);
            }
        }

        return $usage;
    }
}
