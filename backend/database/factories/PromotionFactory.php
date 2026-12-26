<?php

namespace Database\Factories;

use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
use App\Models\Promotion;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'recommendation_id' => null,
            'approved_by' => null,
            'name' => 'Paket Promo '.fake()->words(2, true),
            'description' => fake()->sentence(),
            'type' => PromotionType::Bundling,
            'source' => PromotionSource::Manual,
            'promo_price' => 22000,
            'status' => PromotionStatus::Approved,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(14),
        ];
    }
}
