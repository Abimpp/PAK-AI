<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Promotion
 */
class PromotionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $normalPrice = 0.0;
        $items = [];

        if ($this->relationLoaded('details')) {
            foreach ($this->details as $detail) {
                $unitSelling = (float) ($detail->product?->selling_price ?? 0);
                $normalPrice += $unitSelling * $detail->quantity;
                $items[] = [
                    'product_id' => $detail->product_id,
                    'product_name' => $detail->product?->name,
                    'quantity' => (int) $detail->quantity,
                    'item_role' => $detail->item_role->value,
                    'unit_selling_price' => $unitSelling,
                ];
            }
        }

        $promoPrice = (float) $this->promo_price;

        return [
            'id' => $this->id,
            'recommendation_id' => $this->recommendation_id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'source' => $this->source->value,
            'status' => $this->status->value,
            'display_state' => $this->displayState(),
            'normal_price' => round($normalPrice, 2),
            'promo_price' => $promoPrice,
            'savings' => max(0.0, round($normalPrice - $promoPrice, 2)),
            'start_date' => $this->start_date?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'end_date' => $this->end_date?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'items' => $this->whenLoaded('details', fn (): array => $items),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
