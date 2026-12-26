<?php

namespace App\Models;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'restaurant_id',
    'user_id',
    'session_id',
    'profit_target_id',
    'type',
    'status',
    'title',
    'explanation',
    'cost_snapshot',
    'recommendation_data',
])]
class AiRecommendation extends Model
{
    use BelongsToRestaurant, HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AiRecommendationType::class,
            'status' => RecommendationStatus::class,
            'cost_snapshot' => 'decimal:2',
            'recommendation_data' => 'array',
        ];
    }

    #[Scope]
    protected function pendingPromoQueue(Builder $query): Builder
    {
        return $query
            ->where('status', RecommendationStatus::Pending)
            ->whereIn('type', [
                AiRecommendationType::Bundling,
                AiRecommendationType::SalesStrategy,
            ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'session_id');
    }

    public function profitTarget(): BelongsTo
    {
        return $this->belongsTo(ProfitTarget::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class, 'recommendation_id');
    }

    public function executionLogs(): HasMany
    {
        return $this->hasMany(AgentExecutionLog::class, 'recommendation_id')->orderBy('step_order');
    }
}
