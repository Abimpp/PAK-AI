<?php

namespace Database\Factories;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\QrisMode;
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
            'qris_mode' => QrisMode::Local,
            'qris_static_payload' => null,
            'qris_image_path' => null,
            'payment_gateway_provider' => PaymentGatewayProvider::Midtrans,
            'payment_gateway_environment' => PaymentGatewayEnvironment::Sandbox,
            'payment_gateway_credentials' => null,
        ];
    }

    public function withMidtransSandbox(?string $serverKey = null, ?string $clientKey = null): static
    {
        $credentials = $serverKey !== null
            ? ['sandbox' => ['server_key' => $serverKey, 'client_key' => $clientKey]]
            : null;

        return $this->state(fn (): array => [
            'qris_mode' => QrisMode::Gateway,
            'payment_gateway_provider' => PaymentGatewayProvider::Midtrans,
            'payment_gateway_environment' => PaymentGatewayEnvironment::Sandbox,
            'payment_gateway_credentials' => $credentials,
        ]);
    }

    public function withLocalQrisPayload(string $payload): static
    {
        return $this->state(fn (): array => [
            'qris_mode' => QrisMode::Local,
            'qris_static_payload' => $payload,
        ]);
    }
}
