<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'restaurant_id',
    'category_id',
    'name',
    'description',
    'image_url',
    'selling_price',
    'packaging_cost',
    'batch_portions',
    'labor_cost',
    'overhead_cost',
    'fixed_cost_monthly',
    'target_margin',
    'is_active',
])]
class Product extends Model
{
    use BelongsToRestaurant, HasFactory, HasUuids, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'packaging_cost' => 'decimal:2',
            'batch_portions' => 'integer',
            'labor_cost' => 'decimal:2',
            'overhead_cost' => 'decimal:2',
            'fixed_cost_monthly' => 'decimal:2',
            'target_margin' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function promotionDetails(): HasMany
    {
        return $this->hasMany(PromotionDetail::class);
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }
}
