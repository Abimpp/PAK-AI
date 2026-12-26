<?php

namespace App\Support;

use App\Models\Restaurant;
use App\Models\User;
use RuntimeException;

class ActiveRestaurantContext
{
    public function resolve(?User $user): ?Restaurant
    {
        if (! $user) {
            return null;
        }

        return $user->restaurants()->oldest('created_at')->first();
    }

    public function resolveOrFail(?User $user): Restaurant
    {
        $restaurant = $this->resolve($user);

        if (! $restaurant) {
            throw new RuntimeException('Profil restoran untuk pemilik ini belum tersedia.');
        }

        return $restaurant;
    }
}
