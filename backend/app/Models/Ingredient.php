<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'restaurant_id',
    'name',
    'brand',
    'unit',
    'stock',
    'minimum_stock',
    'current_price',
    'waste_rate',
    'quality_score',
])]
class Ingredient extends Model
{
    use BelongsToRestaurant, HasFactory, HasUuids, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'current_price' => 'decimal:4',
            'waste_rate' => 'decimal:4',
            'quality_score' => 'decimal:2',
        ];
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(IngredientPriceHistory::class)->orderByDesc('recorded_at');
    }

    public function purchaseDetails(): HasMany
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->stock <= (float) $this->minimum_stock;
    }
}
