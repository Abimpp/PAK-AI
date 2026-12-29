<?php

namespace App\Services\Payment\Data;

use App\Enums\PaymentStatus;

readonly class WebhookNotification
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public string $reference,
        public PaymentStatus $status,
        public ?string $gatewayTransactionId,
        public string $rawGrossAmount,
        public string $rawTransactionStatus,
        public array $rawPayload,
    ) {}
}
