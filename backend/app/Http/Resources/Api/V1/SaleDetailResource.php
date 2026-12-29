<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SaleDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SaleDetail
 */
class SaleDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->name),
            'promotion_id' => $this->promotion_id,
            'promotion_name' => $this->whenLoaded('promotion', fn (): ?string => $this->promotion?->name),
            'quantity' => (int) $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'unit_cost' => (float) $this->unit_cost,
            'subtotal' => (float) $this->subtotal,
        ];
    }
}
