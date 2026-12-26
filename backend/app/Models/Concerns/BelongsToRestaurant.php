<?php

namespace App\Models\Concerns;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToRestaurant
{
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    #[Scope]
    protected function forRestaurant(Builder $query, Restaurant|string $restaurant): Builder
    {
        $restaurantId = $restaurant instanceof Restaurant ? $restaurant->getKey() : $restaurant;

        return $query->where($this->qualifyColumn('restaurant_id'), $restaurantId);
    }
}
