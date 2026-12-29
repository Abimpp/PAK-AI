<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hppMetrics = $this->resource->getAttribute('hpp_metrics');
        $recipes = is_array($hppMetrics) && array_key_exists('items', $hppMetrics)
            ? $hppMetrics['items']
            : $this->whenLoaded('recipes', fn (): array => $this->recipes->map(fn ($recipe): array => [
                'recipe_id' => $recipe->id,
                'ingredient_id' => $recipe->ingredient_id,
                'name' => $recipe->ingredient?->name,
                'unit' => $recipe->ingredient?->unit,
                'quantity' => (float) $recipe->quantity,
            ])->values()->all());

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn (): ?string => $this->category?->name),
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => ApiController::absoluteUrl($this->image_url),
            'selling_price' => (float) $this->selling_price,
            'packaging_cost' => (float) $this->packaging_cost,
            'batch_portions' => (int) $this->batch_portions,
            'labor_cost' => (float) $this->labor_cost,
            'overhead_cost' => (float) $this->overhead_cost,
            'fixed_cost_monthly' => (float) $this->fixed_cost_monthly,
            'target_margin' => (float) $this->target_margin,
            'is_active' => (bool) $this->is_active,
            'hpp_metrics' => is_array($hppMetrics) ? [
                'ingredient_cost' => (float) ($hppMetrics['ingredient_cost'] ?? 0),
                'batch_cost' => (float) ($hppMetrics['batch_cost'] ?? 0),
                'hpp' => (float) ($hppMetrics['hpp'] ?? 0),
                'profit_per_portion' => (float) ($hppMetrics['profit_per_portion'] ?? 0),
                'margin' => (float) ($hppMetrics['margin'] ?? 0),
                'markup' => (float) ($hppMetrics['markup'] ?? 0),
                'suggested_price' => $hppMetrics['suggested_price'] !== null ? (int) $hppMetrics['suggested_price'] : null,
                'break_even_portions' => $hppMetrics['break_even_portions'] !== null ? (int) $hppMetrics['break_even_portions'] : null,
                'is_below_target' => (bool) ($hppMetrics['is_below_target'] ?? false),
            ] : null,
            'recipes' => $recipes,
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
