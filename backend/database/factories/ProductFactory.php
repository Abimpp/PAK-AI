<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'category_id' => Category::factory(),
            'name' => 'Menu '.fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'image_url' => null,
            'selling_price' => fake()->numberBetween(10, 35) * 1000,
            'packaging_cost' => 1000,
            'batch_portions' => 1,
            'labor_cost' => 0,
            'overhead_cost' => 0,
            'fixed_cost_monthly' => 0,
            'target_margin' => 0.3000,
            'is_active' => true,
        ];
    }
}
