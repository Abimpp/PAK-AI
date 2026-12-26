<?php

namespace Database\Factories;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => 'Warung '.fake()->unique()->words(2, true),
            'address' => fake()->address(),
            'phone' => '08'.fake()->numerify('##########'),
            'opening_cash_balance' => 2000000,
        ];
    }
}
