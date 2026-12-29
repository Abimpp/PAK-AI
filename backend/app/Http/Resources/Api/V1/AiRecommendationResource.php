<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AiRecommendation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiRecommendation
 */
class AiRecommendationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $liveSimulation = $this->resource->getAttribute('live_simulation');

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'title' => $this->title,
            'explanation' => $this->explanation,
            'cost_snapshot' => $this->cost_snapshot !== null ? (float) $this->cost_snapshot : null,
            'recommendation_data' => $this->recommendation_data,
            'live_simulation' => is_array($liveSimulation) ? $liveSimulation : null,
            'execution_logs' => $this->whenLoaded(
                'executionLogs',
                fn (): array => AgentExecutionLogResource::collection($this->executionLogs)->resolve($request),
            ),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
