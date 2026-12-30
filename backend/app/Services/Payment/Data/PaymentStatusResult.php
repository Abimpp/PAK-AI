<?php

namespace App\Services\Payment\Data;

use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;

readonly class PaymentStatusResult
{
    /**
     * @param  array<string, mixed>  $rawMeta
     */
    public function __construct(
        public PaymentStatus $status,
        public ?string $gatewayTransactionId = null,
        public ?string $rawStatus = null,
        public ?CarbonInterface $paidAt = null,
        public array $rawMeta = [],
    ) {}
}
