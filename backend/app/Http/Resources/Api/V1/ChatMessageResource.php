<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ChatMessage
 */
class ChatMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_id' => $this->session_id,
            'sender' => $this->sender->value,
            'message' => $this->message,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
