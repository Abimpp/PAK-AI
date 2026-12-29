<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Sale
 */
class SaleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'total' => (float) $this->total,
            'discount' => (float) $this->discount,
            'grand_total' => (float) $this->grand_total,
            'paid_amount' => (float) $this->paid_amount,
            'change_amount' => (float) $this->change_amount,
            'note' => $this->note,
            'transaction_date' => $this->transaction_date?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'items_count' => $this->whenLoaded(
                'details',
                fn (): int => $this->details->count(),
                fn (): int => (int) ($this->details_count ?? 0),
            ),
            'items' => $this->whenLoaded(
                'details',
                fn (): array => SaleDetailResource::collection($this->details)->resolve($request),
            ),
            'cash_transaction_status' => $this->whenLoaded(
                'cashTransaction',
                fn (): ?string => $this->cashTransaction?->status->value,
            ),
        ];
    }
}
