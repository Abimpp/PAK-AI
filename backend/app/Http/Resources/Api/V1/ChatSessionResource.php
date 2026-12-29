<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ChatSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ChatSession
 */
class ChatSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'messages_count' => $this->whenCounted('messages', fn (): int => (int) $this->messages_count),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
