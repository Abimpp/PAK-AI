<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ingredient
 */
class IngredientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stock = (float) $this->stock;
        $minStock = (float) $this->minimum_stock;
        $isLowStock = $stock <= $minStock;
        $isCritical = $isLowStock && $minStock > 0 && $stock <= ($minStock * 0.5);

        $changeRatio = 0.0;
        if ($this->relationLoaded('priceHistories')) {
            $latestHistory = $this->priceHistories->first();
            $previousPrice = $latestHistory?->old_price !== null
                ? (float) $latestHistory->old_price
                : ($this->priceHistories->get(1)?->price !== null ? (float) $this->priceHistories->get(1)->price : null);

            if ($previousPrice !== null && $previousPrice > 0) {
                $changeRatio = round(((float) $this->current_price - $previousPrice) / $previousPrice, 4);
            }
        }

        $spikeThreshold = (float) config('serbai.ai.price_spike_threshold', 0.15);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'brand' => $this->brand,
            'unit' => $this->unit,
            'stock' => $stock,
            'minimum_stock' => $minStock,
            'current_price' => (float) $this->current_price,
            'waste_rate' => (float) $this->waste_rate,
            'quality_score' => (float) $this->quality_score,
            'is_low_stock' => $isLowStock,
            'is_critical' => $isCritical,
            'change_ratio' => $changeRatio,
            'is_price_spike' => $changeRatio >= $spikeThreshold,
            'price_histories' => $this->whenLoaded('priceHistories', fn (): array => $this->priceHistories->map(fn ($history): array => [
                'id' => $history->id,
                'old_price' => $history->old_price !== null ? (float) $history->old_price : null,
                'price' => (float) $history->price,
                'recorded_at' => $history->recorded_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            ])->values()->all()),
            'affected_products' => $this->whenLoaded('recipes', fn (): array => $this->recipes
                ->map(fn ($recipe): ?array => $recipe->product ? [
                    'id' => $recipe->product->id,
                    'name' => $recipe->product->name,
                ] : null)
                ->filter()
                ->unique('id')
                ->values()
                ->all()),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
