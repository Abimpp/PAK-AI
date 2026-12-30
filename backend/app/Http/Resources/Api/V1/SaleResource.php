<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Restaurant;
use App\Models\Sale;
use App\Services\Pos\PosPaymentService;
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
        $restaurant = $this->relationLoaded('restaurant') && $this->restaurant !== null
            ? $this->restaurant
            : Restaurant::find($this->restaurant_id);

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'payment_provider' => $this->payment_provider,
            'payment_provider_label' => $this->paymentProviderLabel(),
            'payment_status' => $this->payment_status?->value,
            'payment_reference' => $this->payment_reference,
            'estimated_mdr_fee' => (float) $this->estimated_mdr_fee,
            'total' => (float) $this->total,
            'discount' => (float) $this->discount,
            'grand_total' => (float) $this->grand_total,
            'paid_amount' => (float) $this->paid_amount,
            'change_amount' => (float) $this->change_amount,
            'note' => $this->note,
            'transaction_date' => $this->transaction_date?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'paid_at' => $this->paid_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'payment_expires_at' => $this->payment_expires_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'payment' => $restaurant
                ? app(PosPaymentService::class)->serializePaymentPayload($this->resource, $restaurant, absoluteUrls: true)
                : null,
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
