<?php

namespace App\Services\Payment\Data;

use Carbon\CarbonInterface;

readonly class PaymentChargeResult
{
    /**
     * @param  array<string, mixed>  $rawMeta
     */
    public function __construct(
        public string $reference,
        public ?string $gatewayTransactionId,
        public ?string $qrString,
        public ?string $qrImageUrl,
        public ?string $qrImageV2Url,
        public ?string $checkoutUrl,
        public ?CarbonInterface $expiresAt,
        public bool $isSimulated,
        public array $rawMeta = [],
    ) {}
}
