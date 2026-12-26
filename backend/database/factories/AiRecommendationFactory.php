<?php

namespace Database\Factories;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRecommendation>
 */
class AiRecommendationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'user_id' => User::factory(),
            'session_id' => null,
            'profit_target_id' => null,
            'type' => AiRecommendationType::Bundling,
            'status' => RecommendationStatus::Pending,
            'title' => 'Paket Bundling '.fake()->words(2, true),
            'explanation' => fake()->sentence(),
            'cost_snapshot' => null,
            'recommendation_data' => [
                'normal_price' => 25000,
                'promo_price' => 22000,
                'estimated_margin' => 0.42,
            ],
        ];
    }
}
