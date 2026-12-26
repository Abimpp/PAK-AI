<?php

namespace Database\Factories;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashTransaction;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashTransaction>
 */
class CashTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'user_id' => User::factory(),
            'sale_id' => null,
            'type' => CashTransactionType::Out,
            'category' => CashCategory::Operasional,
            'description' => fake()->sentence(),
            'amount' => fake()->numberBetween(50, 500) * 1000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now(),
        ];
    }
}
