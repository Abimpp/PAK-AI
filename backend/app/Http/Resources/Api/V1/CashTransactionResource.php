<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CashTransaction
 */
class CashTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->sale_id,
            'invoice_number' => $this->whenLoaded('sale', fn (): ?string => $this->sale?->invoice_number),
            'source' => $this->isFromPos() ? 'pos' : 'manual',
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'transaction_date' => $this->transaction_date?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'purchase_details' => $this->whenLoaded('purchaseDetails', fn (): array => $this->purchaseDetails->map(fn ($detail): array => [
                'id' => $detail->id,
                'ingredient_id' => $detail->ingredient_id,
                'ingredient_name' => $detail->ingredient?->name,
                'unit' => $detail->ingredient?->unit,
                'quantity' => (float) $detail->quantity,
                'unit_price' => (float) $detail->unit_price,
            ])->values()->all()),
        ];
    }
}
