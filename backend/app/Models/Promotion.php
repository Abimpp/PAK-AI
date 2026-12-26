<?php

namespace App\Models;

use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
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
    'recommendation_id',
    'approved_by',
    'name',
    'description',
    'type',
    'source',
    'promo_price',
    'status',
    'start_date',
    'end_date',
])]
class Promotion extends Model
{
    use BelongsToRestaurant, HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PromotionType::class,
            'source' => PromotionSource::class,
            'promo_price' => 'decimal:2',
            'status' => PromotionStatus::class,
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    #[Scope]
    protected function activeNow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('status', PromotionStatus::Approved)
            ->where(fn (Builder $q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $now));
    }

    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(AiRecommendation::class, 'recommendation_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PromotionDetail::class);
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function displayState(): string
    {
        if ($this->status !== PromotionStatus::Approved) {
            return $this->status->label();
        }

        $now = now();

        if ($this->start_date && $this->start_date->isFuture()) {
            return 'Terjadwal';
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return 'Berakhir';
        }

        return 'Aktif';
    }
}
