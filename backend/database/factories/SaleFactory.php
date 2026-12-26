<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        $total = fake()->numberBetween(20, 80) * 1000;

        return [
            'restaurant_id' => Restaurant::factory(),
            'cashier_id' => User::factory(),
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('????')),
            'total' => $total,
            'discount' => 0,
            'grand_total' => $total,
            'payment_method' => PaymentMethod::Cash,
            'paid_amount' => $total,
            'change_amount' => 0,
            'status' => SaleStatus::Paid,
            'note' => null,
            'transaction_date' => now(),
        ];
    }
}
