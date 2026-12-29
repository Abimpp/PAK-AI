<?php

namespace App\Services\Payment\Contracts;

use App\Enums\PaymentGatewayProvider;
use App\Models\Restaurant;
use App\Services\Payment\Data\GatewayCredentials;
use App\Services\Payment\Data\PaymentChargeResult;
use App\Services\Payment\Data\PaymentStatusResult;
use App\Services\Payment\Data\WebhookNotification;

interface PaymentGatewayInterface
{
    public function provider(): PaymentGatewayProvider;

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createQrisCharge(
        string $reference,
        int $amount,
        Restaurant $restaurant,
        GatewayCredentials $credentials,
        array $items = [],
        ?string $webhookOverrideUrl = null,
    ): PaymentChargeResult;

    public function checkStatus(string $reference, GatewayCredentials $credentials): PaymentStatusResult;

    public function cancelTransaction(string $reference, GatewayCredentials $credentials): bool;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<int, string>|string>  $headers
     */
    public function parseAndVerifyWebhook(
        array $payload,
        array $headers,
        GatewayCredentials $credentials,
    ): WebhookNotification;

    /**
     * @return array{ok: bool, mode: string, message: string}
     */
    public function testConnection(GatewayCredentials $credentials): array;
}
