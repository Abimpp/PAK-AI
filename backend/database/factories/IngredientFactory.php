<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'name' => 'Bahan '.fake()->unique()->word(),
            'brand' => null,
            'unit' => 'gram',
            'stock' => 5000,
            'minimum_stock' => 1000,
            'current_price' => 35,
            'waste_rate' => 0.0500,
            'quality_score' => 7.50,
        ];
    }
}
