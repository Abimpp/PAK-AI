<?php

namespace App\Services\Pos;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QrisMode;
use App\Enums\SaleStatus;
use App\Models\CashTransaction;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Services\Catalog\InventoryService;
use App\Services\Payment\Exceptions\PaymentGatewayException;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\QrisPayloadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PosPaymentService
{
    public function __construct(
        public InventoryService $inventoryService,
        public QrisPayloadService $qrisPayload,
        public PaymentGatewayManager $gatewayManager,
    ) {}

    /**
     * Prepare QRIS charge BEFORE creating the Sale DB row so gateway failures leave zero orphan Void invoices.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     payment_provider: string,
     *     payment_reference: string,
     *     gateway_transaction_id: ?string,
     *     payment_expires_at: mixed,
     *     estimated_mdr_fee: float,
     *     payment_metadata: array<string, mixed>
     * }
     */
    public function prepareQrisCharge(
        Restaurant $restaurant,
        string $reference,
        int $amount,
        array $items = [],
        ?array $existingAttemptHistory = null,
    ): array {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pembayaran QRIS membutuhkan Grand Total lebih dari Rp 0.',
            ]);
        }

        $mode = $restaurant->qris_mode ?? QrisMode::Local;
        $attemptHistory = $existingAttemptHistory ?? [];

        if ($mode === QrisMode::Local) {
            $staticPayload = trim((string) ($restaurant->qris_static_payload ?? ''));
            $imageUrl = $restaurant->qrisImageUrl();
            $qrString = null;
            $localVariant = 'manual_only';
            $merchantName = $restaurant->name;
            $merchantCity = null;
            $nmid = null;

            if ($staticPayload !== '') {
                try {
                    $info = $this->qrisPayload->validateStaticPayload($staticPayload);
                    $qrString = $this->qrisPayload->convertToDynamic($info['normalized'], $amount);
                    $localVariant = 'dynamic_emvco';
                    $merchantName = $info['merchant_name'];
                    $merchantCity = $info['merchant_city'];
                    $nmid = $info['nmid'];
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Payload QRIS statis restoran tidak valid: '.$e->getMessage(),
                    ]);
                }
            } elseif ($imageUrl !== null) {
                $localVariant = 'static_image';
            }

            return [
                'payment_provider' => 'qris_local',
                'payment_reference' => $reference,
                'gateway_transaction_id' => null,
                'payment_expires_at' => null,
                'estimated_mdr_fee' => 0.0,
                'payment_metadata' => [
                    'qris_mode' => QrisMode::Local->value,
                    'local_variant' => $localVariant,
                    'qr_string' => $qrString,
                    'qr_image_url' => $imageUrl,
                    'qr_image_v2_url' => null,
                    'merchant_name' => $merchantName,
                    'merchant_city' => $merchantCity,
                    'nmid' => $nmid,
                    'is_simulated' => false,
                    'attempt_history' => $attemptHistory,
                ],
            ];
        }

        $provider = $restaurant->payment_gateway_provider ?? PaymentGatewayProvider::Midtrans;
        $environment = $restaurant->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox;

        try {
            $credentials = $this->gatewayManager->resolveCredentials($restaurant, $environment);
            $driver = $this->gatewayManager->driver($provider);
            $webhookUrl = $this->gatewayManager->resolvePublicWebhookUrl();
            $charge = $driver->createQrisCharge($reference, $amount, $restaurant, $credentials, $items, $webhookUrl);
        } catch (PaymentGatewayException $e) {
            throw ValidationException::withMessages([
                'payment_method' => $e->getMessage(),
            ]);
        }

        $mdrRate = (float) config('serbai.payment.mdr_rate', 0.007);

        return [
            'payment_provider' => $provider->value,
            'payment_reference' => $charge->reference,
            'gateway_transaction_id' => $charge->gatewayTransactionId,
            'payment_expires_at' => $charge->expiresAt,
            'estimated_mdr_fee' => round($amount * $mdrRate, 2),
            'payment_metadata' => [
                'qris_mode' => QrisMode::Gateway->value,
                'environment' => $environment->value,
                'credential_source' => $credentials->source,
                'qr_string' => $charge->qrString,
                'qr_image_url' => $charge->qrImageUrl,
                'qr_image_v2_url' => $charge->qrImageV2Url,
                'checkout_url' => $charge->checkoutUrl,
                'is_simulated' => $charge->isSimulated,
                'raw_meta' => $charge->rawMeta,
                'attempt_history' => $attemptHistory,
            ],
        ];
    }

    public function cancelGatewayChargeBestEffort(Restaurant $restaurant, string $reference, ?array $metadata = null): bool
    {
        if (trim($reference) === '') {
            return true;
        }

        $envRaw = $metadata['environment'] ?? null;
        $env = $envRaw !== null ? PaymentGatewayEnvironment::tryFrom((string) $envRaw) : null;
        $source = isset($metadata['credential_source']) ? (string) $metadata['credential_source'] : null;

        try {
            $credentials = $this->gatewayManager->resolveCredentials($restaurant, $env, $source);

            return $this->gatewayManager->driver($credentials->provider)->cancelTransaction($reference, $credentials);
        } catch (PaymentGatewayException) {
            return false;
        }
    }

    /**
     * Idempotently settle a Pending sale: record cash_transactions and deduct inventory exactly once.
     *
     * @param  array<string, mixed>  $extraMeta
     * @return array{sale: Sale, stock_warnings: array<int, array<string, mixed>>, already_settled: bool}
     */
    public function settleSale(Sale $sale, string $source, array $extraMeta = []): array
    {
        return DB::transaction(function () use ($sale, $source, $extraMeta): array {
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SaleStatus::Paid || $locked->stock_deducted_at !== null) {
                $existingMeta = is_array($locked->payment_metadata) ? $locked->payment_metadata : [];

                return [
                    'sale' => $locked->load(['details.product', 'details.promotion', 'cashTransaction']),
                    'stock_warnings' => is_array($existingMeta['stock_warnings'] ?? null) ? $existingMeta['stock_warnings'] : [],
                    'already_settled' => true,
                ];
            }

            if ($locked->status === SaleStatus::Void) {
                throw ValidationException::withMessages([
                    'sale' => 'Transaksi ini sudah dibatalkan dan tidak dapat dilunasi.',
                ]);
            }

            $now = now('Asia/Jakarta');
            $meta = is_array($locked->payment_metadata) ? $locked->payment_metadata : [];
            $meta = array_merge($meta, $extraMeta, [
                'settled_via' => $source,
                'settled_at' => $now->toIso8601String(),
            ]);

            $locked->status = SaleStatus::Paid;
            $locked->payment_status = PaymentStatus::Settled;
            if ((float) $locked->paid_amount < (float) $locked->grand_total) {
                $locked->paid_amount = $locked->grand_total;
                $locked->change_amount = 0;
            }
            $locked->paid_at = $now;
            $locked->stock_deducted_at = $now;
            $locked->payment_metadata = $meta;
            $locked->save();

            CashTransaction::firstOrCreate(
                ['sale_id' => $locked->id],
                [
                    'restaurant_id' => $locked->restaurant_id,
                    'user_id' => $locked->cashier_id,
                    'type' => CashTransactionType::In,
                    'category' => CashCategory::Penjualan,
                    'description' => "Pembayaran Kasir — {$locked->invoice_number} ({$locked->payment_method->label()})",
                    'amount' => $locked->grand_total,
                    'status' => CashTransactionStatus::Posted,
                    'transaction_date' => $now,
                ],
            );

            $stockWarnings = $this->inventoryService->deductForSale($locked);
            $meta['stock_warnings'] = $stockWarnings;
            $locked->payment_metadata = $meta;
            $locked->save();

            return [
                'sale' => $locked->refresh()->load(['details.product', 'details.promotion', 'cashTransaction']),
                'stock_warnings' => $stockWarnings,
                'already_settled' => false,
            ];
        });
    }

    /**
     * @return array{sale: Sale, stock_warnings: array<int, array<string, mixed>>, already_settled: bool}
     */
    public function confirmLocalQris(Sale $sale): array
    {
        if (! $sale->isPending()) {
            throw ValidationException::withMessages([
                'sale' => 'Transaksi ini tidak lagi berstatus Menunggu Pembayaran.',
            ]);
        }

        if ($sale->payment_method !== PaymentMethod::Qris || $sale->payment_provider !== 'qris_local') {
            throw ValidationException::withMessages([
                'sale' => 'Konfirmasi manual hanya berlaku untuk mode QRIS Warung (Lokal).',
            ]);
        }

        return $this->settleSale($sale, 'manual_local_qris');
    }

    /**
     * @return array{sale: Sale, stock_warnings: array<int, array<string, mixed>>, already_settled: bool}
     */
    public function syncGatewayStatus(Sale $sale): array
    {
        if ($sale->isPaid()) {
            $meta = is_array($sale->payment_metadata) ? $sale->payment_metadata : [];

            return [
                'sale' => $sale->load(['details.product', 'details.promotion', 'cashTransaction']),
                'stock_warnings' => is_array($meta['stock_warnings'] ?? null) ? $meta['stock_warnings'] : [],
                'already_settled' => true,
            ];
        }

        if ($sale->isVoid() || $sale->payment_method !== PaymentMethod::Qris) {
            return [
                'sale' => $sale->load(['details.product', 'details.promotion', 'cashTransaction']),
                'stock_warnings' => [],
                'already_settled' => false,
            ];
        }

        $meta = is_array($sale->payment_metadata) ? $sale->payment_metadata : [];
        $isSimulated = (bool) ($meta['is_simulated'] ?? false);

        if ($sale->payment_provider === 'midtrans' && ! $isSimulated && $sale->payment_reference) {
            $restaurant = $sale->restaurant ?? Restaurant::findOrFail($sale->restaurant_id);
            $env = PaymentGatewayEnvironment::tryFrom((string) ($meta['environment'] ?? 'sandbox'));
            $source = isset($meta['credential_source']) ? (string) $meta['credential_source'] : null;

            try {
                $credentials = $this->gatewayManager->resolveCredentials($restaurant, $env, $source);
                $statusResult = $this->gatewayManager->driver($credentials->provider)
                    ->checkStatus($sale->payment_reference, $credentials);

                if ($statusResult->status === PaymentStatus::Settled) {
                    return $this->settleSale($sale, 'midtrans_polling', [
                        'gateway_last_status' => $statusResult->rawStatus,
                    ]);
                }

                if ($statusResult->status === PaymentStatus::Expired) {
                    $sale->payment_status = PaymentStatus::Expired;
                    $sale->save();
                } elseif (in_array($statusResult->status, [PaymentStatus::Cancelled, PaymentStatus::Failed], true)) {
                    $cancelled = $this->cancelPending($sale, 'Dibatalkan oleh Midtrans ('.$statusResult->rawStatus.')');

                    return ['sale' => $cancelled, 'stock_warnings' => [], 'already_settled' => false];
                }
            } catch (PaymentGatewayException) {
                // Pertahankan status pending saat gangguan jaringan sementara agar polling berikutnya dapat mencoba lagi.
            }
        }

        if ($sale->payment_status === PaymentStatus::Pending && $sale->payment_expires_at !== null && $sale->payment_expires_at->isPast()) {
            $sale->payment_status = PaymentStatus::Expired;
            $sale->save();
        }

        return [
            'sale' => $sale->refresh()->load(['details.product', 'details.promotion', 'cashTransaction']),
            'stock_warnings' => [],
            'already_settled' => false,
        ];
    }

    /**
     * @return array{sale: Sale, stock_warnings: array<int, array<string, mixed>>, already_settled: bool}
     */
    public function simulateSandboxPayment(Sale $sale): array
    {
        if (! $sale->isPending()) {
            throw ValidationException::withMessages([
                'sale' => 'Hanya transaksi berstatus Menunggu Pembayaran yang dapat disimulasikan.',
            ]);
        }

        if (! $sale->canSimulatePayment()) {
            abort(403, 'Simulasi pembayaran hanya tersedia untuk transaksi Midtrans Sandbox.');
        }

        return $this->settleSale($sale, 'sandbox_simulator');
    }

    /**
     * @return array{sale: Sale, stock_warnings: array<int, array<string, mixed>>, switched_to_cash: bool}
     */
    public function switchPendingToCash(Sale $sale, float $paidAmount): array
    {
        if (! $sale->isPending()) {
            throw ValidationException::withMessages([
                'sale' => 'Hanya transaksi Menunggu Pembayaran yang dapat dialihkan ke Tunai.',
            ]);
        }

        if ($paidAmount < (float) $sale->grand_total) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Jumlah bayar tunai kurang dari Grand Total.',
            ]);
        }

        $restaurant = $sale->restaurant ?? Restaurant::findOrFail($sale->restaurant_id);
        $meta = is_array($sale->payment_metadata) ? $sale->payment_metadata : [];
        $isSimulated = (bool) ($meta['is_simulated'] ?? false);
        $oldReference = $sale->payment_reference;

        // Cegah double charge: jika ternyata QRIS sudah dibayar di gateway, selesaikan sebagai QRIS.
        if ($sale->payment_provider === 'midtrans' && ! $isSimulated && $oldReference) {
            $env = PaymentGatewayEnvironment::tryFrom((string) ($meta['environment'] ?? 'sandbox'));
            $source = isset($meta['credential_source']) ? (string) $meta['credential_source'] : null;

            try {
                $credentials = $this->gatewayManager->resolveCredentials($restaurant, $env, $source);
                $driver = $this->gatewayManager->driver($credentials->provider);
                $check = $driver->checkStatus($oldReference, $credentials);

                if ($check->status === PaymentStatus::Settled) {
                    $settled = $this->settleSale($sale, 'midtrans_settled_before_cash_switch');

                    return array_merge($settled, ['switched_to_cash' => false]);
                }

                $driver->cancelTransaction($oldReference, $credentials);
            } catch (PaymentGatewayException) {
                // Tetap lanjutkan peralihan ke tunai bila gateway sedang tidak terjangkau; late webhook tetap tertangkap.
            }
        }

        $result = DB::transaction(function () use ($sale, $paidAmount, $oldReference): array {
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'sale' => 'Status transaksi sudah berubah sebelum dialihkan ke Tunai.',
                ]);
            }

            $now = now('Asia/Jakarta');
            $lockedMeta = is_array($locked->payment_metadata) ? $locked->payment_metadata : [];
            $history = is_array($lockedMeta['attempt_history'] ?? null) ? $lockedMeta['attempt_history'] : [];
            if ($oldReference !== null && $oldReference !== '' && ! in_array($oldReference, $history, true)) {
                $history[] = $oldReference;
            }

            $lockedMeta['attempt_history'] = $history;
            $lockedMeta['switched_from_qris_reference'] = $oldReference;
            $lockedMeta['switched_from_provider'] = $locked->payment_provider;
            $lockedMeta['switched_to_cash_at'] = $now->toIso8601String();
            $lockedMeta['settled_via'] = 'switched_to_cash';
            $lockedMeta['settled_at'] = $now->toIso8601String();

            $changeAmount = round(max(0.0, $paidAmount - (float) $locked->grand_total), 2);

            $locked->payment_method = PaymentMethod::Cash;
            $locked->payment_provider = 'cash';
            $locked->estimated_mdr_fee = 0;
            $locked->paid_amount = round($paidAmount, 2);
            $locked->change_amount = $changeAmount;
            $locked->status = SaleStatus::Paid;
            $locked->payment_status = PaymentStatus::Settled;
            $locked->payment_expires_at = null;
            $locked->paid_at = $now;
            $locked->stock_deducted_at = $now;
            $locked->payment_metadata = $lockedMeta;
            $locked->save();

            CashTransaction::firstOrCreate(
                ['sale_id' => $locked->id],
                [
                    'restaurant_id' => $locked->restaurant_id,
                    'user_id' => $locked->cashier_id,
                    'type' => CashTransactionType::In,
                    'category' => CashCategory::Penjualan,
                    'description' => "Pembayaran Kasir — {$locked->invoice_number} (Tunai)",
                    'amount' => $locked->grand_total,
                    'status' => CashTransactionStatus::Posted,
                    'transaction_date' => $now,
                ],
            );

            $stockWarnings = $this->inventoryService->deductForSale($locked);
            $lockedMeta['stock_warnings'] = $stockWarnings;
            $locked->payment_metadata = $lockedMeta;
            $locked->save();

            return [
                'sale' => $locked->refresh()->load(['details.product', 'details.promotion', 'cashTransaction']),
                'stock_warnings' => $stockWarnings,
                'switched_to_cash' => true,
            ];
        });

        return $result;
    }

    public function cancelPending(Sale $sale, ?string $reason = null): Sale
    {
        return DB::transaction(function () use ($sale, $reason): Sale {
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            return $this->cancelPendingLocked($locked, $reason);
        });
    }

    public function cancelPendingLocked(Sale $locked, ?string $reason = null): Sale
    {
        if (! $locked->isPending()) {
            throw ValidationException::withMessages([
                'sale' => 'Transaksi ini tidak lagi berstatus Menunggu Pembayaran.',
            ]);
        }

        if ($locked->payment_provider === 'midtrans' && $locked->payment_reference) {
            $restaurant = $locked->restaurant ?? Restaurant::find($locked->restaurant_id);
            if ($restaurant) {
                $this->cancelGatewayChargeBestEffort($restaurant, $locked->payment_reference, $locked->payment_metadata);
            }
        }

        $meta = is_array($locked->payment_metadata) ? $locked->payment_metadata : [];
        $meta['cancelled_at'] = now('Asia/Jakarta')->toIso8601String();
        if ($reason !== null && trim($reason) !== '') {
            $meta['cancel_reason'] = trim($reason);
            $locked->note = trim(($locked->note ? $locked->note.' | ' : '').'Batal: '.trim($reason));
        }

        $locked->status = SaleStatus::Void;
        $locked->payment_status = PaymentStatus::Cancelled;
        $locked->payment_metadata = $meta;
        $locked->save();

        return $locked->refresh()->load(['details.product', 'details.promotion', 'cashTransaction']);
    }

    public function regenerateQris(Sale $sale): Sale
    {
        if (! $sale->isPending()) {
            throw ValidationException::withMessages([
                'sale' => 'Buat ulang QRIS hanya berlaku untuk transaksi Menunggu Pembayaran.',
            ]);
        }

        if ($sale->payment_method !== PaymentMethod::Qris) {
            throw ValidationException::withMessages([
                'sale' => 'Transaksi ini bukan transaksi QRIS.',
            ]);
        }

        $restaurant = $sale->restaurant ?? Restaurant::findOrFail($sale->restaurant_id);
        $meta = is_array($sale->payment_metadata) ? $sale->payment_metadata : [];
        $history = is_array($meta['attempt_history'] ?? null) ? $meta['attempt_history'] : [];

        if ($sale->payment_reference && ! in_array($sale->payment_reference, $history, true)) {
            $history[] = $sale->payment_reference;
        }

        if ($sale->payment_provider === 'midtrans' && $sale->payment_reference) {
            $this->cancelGatewayChargeBestEffort($restaurant, $sale->payment_reference, $meta);
        }

        $attempt = count($history);
        $suffix = "-R{$attempt}";
        $maxBaseLen = 50 - strlen($suffix);
        $newReference = substr($sale->invoice_number, 0, $maxBaseLen).$suffix;

        $sale->loadMissing('details.product');
        $items = $sale->details->map(fn ($detail): array => [
            'product_id' => $detail->product_id,
            'name' => $detail->product?->name ?? 'Menu Restoran',
            'quantity' => $detail->quantity,
            'subtotal' => (float) $detail->subtotal,
        ])->all();

        $prepared = $this->prepareQrisCharge(
            $restaurant,
            $newReference,
            (int) round((float) $sale->grand_total),
            $items,
            $history,
        );

        return DB::transaction(function () use ($sale, $prepared): Sale {
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'sale' => 'Status transaksi sudah berubah saat membuat ulang QRIS.',
                ]);
            }

            $locked->update([
                'payment_provider' => $prepared['payment_provider'],
                'payment_reference' => $prepared['payment_reference'],
                'gateway_transaction_id' => $prepared['gateway_transaction_id'],
                'payment_status' => PaymentStatus::Pending,
                'payment_expires_at' => $prepared['payment_expires_at'],
                'estimated_mdr_fee' => $prepared['estimated_mdr_fee'],
                'payment_metadata' => $prepared['payment_metadata'],
            ]);

            return $locked->refresh()->load(['details.product', 'details.promotion', 'cashTransaction']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<int, string>|string>  $headers
     * @return array{status: string, reason?: string, sale_id?: string}
     */
    public function handleWebhook(PaymentGatewayProvider $provider, array $payload, array $headers = []): array
    {
        $orderId = trim((string) ($payload['order_id'] ?? ''));

        if ($orderId === '' || str_starts_with($orderId, 'payment_notif_test_')) {
            return ['status' => 'ignored', 'reason' => 'test_notification'];
        }

        $sale = Sale::where('payment_reference', $orderId)->first();
        $isHistoricalReference = false;

        if (! $sale) {
            $baseInvoice = (string) preg_replace('/-R\d+$/', '', $orderId);
            $candidate = Sale::where('invoice_number', $baseInvoice)->first();
            if ($candidate) {
                $candidateMeta = is_array($candidate->payment_metadata) ? $candidate->payment_metadata : [];
                $history = is_array($candidateMeta['attempt_history'] ?? null) ? $candidateMeta['attempt_history'] : [];
                $switchedFrom = (string) ($candidateMeta['switched_from_qris_reference'] ?? '');

                if (in_array($orderId, $history, true) || $switchedFrom === $orderId) {
                    $sale = $candidate;
                    $isHistoricalReference = true;
                }
            }
        }

        if (! $sale) {
            return ['status' => 'ignored', 'reason' => 'unknown_order'];
        }

        $restaurant = Restaurant::find($sale->restaurant_id);
        if (! $restaurant) {
            return ['status' => 'ignored', 'reason' => 'unknown_restaurant'];
        }

        $meta = is_array($sale->payment_metadata) ? $sale->payment_metadata : [];
        $env = PaymentGatewayEnvironment::tryFrom((string) ($meta['environment'] ?? 'sandbox')) ?? PaymentGatewayEnvironment::Sandbox;
        $credentialSource = isset($meta['credential_source']) ? (string) $meta['credential_source'] : null;

        $credentials = $this->gatewayManager->resolveCredentials($restaurant, $env, $credentialSource);
        $notification = $this->gatewayManager->driver($provider)->parseAndVerifyWebhook($payload, $headers, $credentials);

        if (abs((float) $notification->rawGrossAmount - (float) $sale->grand_total) > 1.0) {
            Log::warning('Midtrans webhook gross_amount mismatch', [
                'sale_id' => $sale->id,
                'order_id' => $orderId,
                'expected' => (float) $sale->grand_total,
                'received' => $notification->rawGrossAmount,
            ]);

            return ['status' => 'ignored', 'reason' => 'amount_mismatch', 'sale_id' => $sale->id];
        }

        // Late settlement setelah Void, Ganti ke Tunai, atau referensi QR lama: catat audit tanpa potong stok/kas dobel.
        if (
            $notification->status === PaymentStatus::Settled
            && ($sale->isVoid() || $sale->payment_method === PaymentMethod::Cash || $isHistoricalReference)
        ) {
            $meta['late_gateway_settlement'] = [
                'order_id' => $notification->reference,
                'transaction_id' => $notification->gatewayTransactionId,
                'gross_amount' => $notification->rawGrossAmount,
                'received_at' => now('Asia/Jakarta')->toIso8601String(),
                'sale_status_at_arrival' => $sale->status->value,
                'sale_payment_method_at_arrival' => $sale->payment_method->value,
            ];
            $sale->payment_metadata = $meta;
            $sale->save();

            Log::warning('Late Midtrans QRIS settlement received after sale closed/switched', [
                'sale_id' => $sale->id,
                'order_id' => $notification->reference,
            ]);

            return ['status' => 'ignored', 'reason' => 'late_settlement_logged', 'sale_id' => $sale->id];
        }

        if ($sale->isPaid() || $sale->stock_deducted_at !== null) {
            return ['status' => 'ok', 'reason' => 'already_settled', 'sale_id' => $sale->id];
        }

        if ($notification->status === PaymentStatus::Settled) {
            $this->settleSale($sale, 'midtrans_webhook', [
                'gateway_last_status' => $notification->rawTransactionStatus,
                'webhook_received_at' => now('Asia/Jakarta')->toIso8601String(),
            ]);

            return ['status' => 'settled', 'sale_id' => $sale->id];
        }

        if ($notification->status === PaymentStatus::Expired && $sale->isPending()) {
            $sale->payment_status = PaymentStatus::Expired;
            $sale->save();

            return ['status' => 'expired', 'sale_id' => $sale->id];
        }

        if (in_array($notification->status, [PaymentStatus::Cancelled, PaymentStatus::Failed], true) && $sale->isPending()) {
            $this->cancelPending($sale, 'Dibatalkan oleh Midtrans ('.$notification->rawTransactionStatus.')');

            return ['status' => 'cancelled', 'sale_id' => $sale->id];
        }

        return ['status' => 'ok', 'reason' => 'no_change', 'sale_id' => $sale->id];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializePaymentPayload(Sale $sale, Restaurant $restaurant, bool $absoluteUrls = false): array
    {
        $meta = is_array($sale->payment_metadata) ? $sale->payment_metadata : [];
        $qrImageUrl = $meta['qr_image_url'] ?? ($sale->payment_provider === 'qris_local' ? $restaurant->qrisImageUrl() : null);
        $qrImageV2Url = $meta['qr_image_v2_url'] ?? null;

        if ($absoluteUrls) {
            $qrImageUrl = $this->toAbsoluteUrl($qrImageUrl);
            $qrImageV2Url = $this->toAbsoluteUrl($qrImageV2Url);
        }

        $isSimulated = (bool) ($meta['is_simulated'] ?? false);
        $isExpired = $sale->isQrisExpired();

        return [
            'provider' => $sale->payment_provider,
            'provider_label' => $sale->paymentProviderLabel(),
            'reference' => $sale->payment_reference,
            'gateway_transaction_id' => $sale->gateway_transaction_id,
            'status' => ($sale->payment_status ?? PaymentStatus::Settled)->value,
            'status_label' => $isExpired && $sale->payment_status === PaymentStatus::Pending
                ? PaymentStatus::Expired->label()
                : ($sale->payment_status ?? PaymentStatus::Settled)->label(),
            'environment' => $meta['environment'] ?? null,
            'credential_source' => $meta['credential_source'] ?? null,
            'qris_mode' => $meta['qris_mode'] ?? ($sale->payment_provider === 'qris_local' ? 'local' : ($sale->payment_provider === 'midtrans' ? 'gateway' : null)),
            'local_variant' => $meta['local_variant'] ?? null,
            'merchant_name' => $meta['merchant_name'] ?? $restaurant->name,
            'merchant_city' => $meta['merchant_city'] ?? null,
            'nmid' => $meta['nmid'] ?? null,
            'qr_string' => $meta['qr_string'] ?? null,
            'qr_image_url' => $qrImageUrl,
            'qr_image_v2_url' => $qrImageV2Url,
            'expires_at' => $sale->payment_expires_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'paid_at' => $sale->paid_at?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'estimated_mdr_fee' => (float) $sale->estimated_mdr_fee,
            'is_simulated' => $isSimulated,
            'is_expired' => $isExpired,
            'can_confirm_manual' => $sale->canConfirmManualQris(),
            'can_simulate_paid' => $sale->canSimulatePayment(),
            'can_switch_cash' => $sale->isPending(),
            'can_cancel' => $sale->isPending(),
            'can_regenerate' => $sale->isPending() && $sale->payment_method === PaymentMethod::Qris,
            'sandbox_simulator_url' => $sale->canSimulatePayment()
                ? (string) config('serbai.payment.midtrans.sandbox_simulator_url', 'https://simulator.sandbox.midtrans.com/qris/index')
                : null,
            'poll_interval_ms' => (int) config('serbai.payment.poll_interval_ms', 3000),
            'settled_via' => $meta['settled_via'] ?? null,
            'late_gateway_settlement' => $meta['late_gateway_settlement'] ?? null,
            'internal_void_refund_note' => $meta['internal_void_refund_note'] ?? null,
        ];
    }

    private function toAbsoluteUrl(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url($path);
    }
}
