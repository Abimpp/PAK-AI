<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ProfitTarget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProfitTarget
 */
class ProfitTargetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'target_amount' => (float) $this->target_amount,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
