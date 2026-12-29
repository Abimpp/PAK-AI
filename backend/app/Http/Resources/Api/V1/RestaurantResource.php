<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Restaurant;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Restaurant
 */
class RestaurantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paymentSettings = app(PaymentGatewayManager::class)->resolveSummaryForUi($this->resource);
        $paymentSettings['qris_image_url'] = ApiController::absoluteUrl($paymentSettings['qris_image_url'] ?? null);

        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'opening_cash_balance' => (float) $this->opening_cash_balance,
            'payment_settings' => $paymentSettings,
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
