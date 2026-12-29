<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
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
        $now = now();

        return [
            'restaurant_id' => Restaurant::factory(),
            'cashier_id' => User::factory(),
            'invoice_number' => 'INV-'.$now->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('????')),
            'total' => $total,
            'discount' => 0,
            'grand_total' => $total,
            'payment_method' => PaymentMethod::Cash,
            'payment_provider' => 'cash',
            'payment_reference' => null,
            'gateway_transaction_id' => null,
            'paid_amount' => $total,
            'change_amount' => 0,
            'status' => SaleStatus::Paid,
            'payment_status' => PaymentStatus::Settled,
            'payment_expires_at' => null,
            'paid_at' => $now,
            'stock_deducted_at' => $now,
            'estimated_mdr_fee' => 0,
            'payment_metadata' => null,
            'note' => null,
            'transaction_date' => $now,
        ];
    }

    public function pendingQris(string $provider = 'midtrans', string $environment = 'sandbox'): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::Qris,
            'payment_provider' => $provider,
            'payment_reference' => $attributes['invoice_number'],
            'paid_amount' => 0,
            'change_amount' => 0,
            'status' => SaleStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'payment_expires_at' => now('Asia/Jakarta')->addMinutes(15),
            'paid_at' => null,
            'stock_deducted_at' => null,
            'estimated_mdr_fee' => $provider === 'midtrans'
                ? round((float) $attributes['grand_total'] * 0.007, 2)
                : 0,
            'payment_metadata' => [
                'environment' => $environment,
                'credential_source' => 'local_simulator',
                'is_simulated' => $provider === 'midtrans' && $environment === 'sandbox',
                'attempt_history' => [],
            ],
        ]);
    }
}
