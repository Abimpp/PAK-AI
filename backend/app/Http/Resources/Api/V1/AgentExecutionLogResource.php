<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AgentExecutionLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AgentExecutionLog
 */
class AgentExecutionLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workflow_type' => $this->workflow_type,
            'step_order' => (int) $this->step_order,
            'tool_name' => $this->tool_name,
            'input_payload' => $this->input_payload,
            'output_summary' => $this->output_summary,
            'status' => $this->status->value,
            'latency_ms' => (int) $this->latency_ms,
            'session_id' => $this->session_id,
            'recommendation_id' => $this->recommendation_id,
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
