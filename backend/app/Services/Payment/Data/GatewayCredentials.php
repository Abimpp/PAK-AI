<?php

namespace App\Services\Payment\Data;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;

readonly class GatewayCredentials
{
    public function __construct(
        public PaymentGatewayProvider $provider,
        public PaymentGatewayEnvironment $environment,
        public string $source,
        public ?string $serverKey,
        public ?string $clientKey,
        public string $baseUrl,
    ) {}
}
