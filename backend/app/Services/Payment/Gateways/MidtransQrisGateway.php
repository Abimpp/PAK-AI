<?php

namespace App\Services\Payment\Gateways;

use App\Enums\PaymentGatewayProvider;
use App\Enums\PaymentStatus;
use App\Models\Restaurant;
use App\Services\Payment\Contracts\PaymentGatewayInterface;
use App\Services\Payment\Data\GatewayCredentials;
use App\Services\Payment\Data\PaymentChargeResult;
use App\Services\Payment\Data\PaymentStatusResult;
use App\Services\Payment\Data\WebhookNotification;
use App\Services\Payment\Exceptions\InvalidWebhookSignatureException;
use App\Services\Payment\Exceptions\PaymentGatewayException;
use App\Services\Payment\QrisPayloadService;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MidtransQrisGateway implements PaymentGatewayInterface
{
    public function __construct(
        public QrisPayloadService $qrisPayload,
    ) {}

    public function provider(): PaymentGatewayProvider
    {
        return PaymentGatewayProvider::Midtrans;
    }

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
    ): PaymentChargeResult {
        if (strlen($reference) > 50) {
            throw new PaymentGatewayException('Referensi order_id Midtrans maksimal 50 karakter.');
        }

        $expiryMinutes = max(1, (int) config('serbai.payment.qris_expiry_minutes', 15));

        if ($credentials->source === 'local_simulator') {
            $expiresAt = now('Asia/Jakarta')->addMinutes($expiryMinutes);

            return new PaymentChargeResult(
                reference: $reference,
                gatewayTransactionId: 'SIM-'.Str::uuid(),
                qrString: $this->qrisPayload->generateDemoPayload($restaurant->name, $amount, $reference),
                qrImageUrl: null,
                qrImageV2Url: null,
                checkoutUrl: null,
                expiresAt: $expiresAt,
                isSimulated: true,
                rawMeta: ['status_message' => 'Simulated Midtrans Sandbox QRIS created locally.'],
            );
        }

        $nowWib = now('Asia/Jakarta');
        $body = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $reference,
                'gross_amount' => $amount,
            ],
            'qris' => [
                'acquirer' => (string) config('serbai.payment.midtrans.default_acquirer', 'gopay'),
            ],
            'custom_expiry' => [
                'order_time' => $nowWib->format('Y-m-d H:i:s O'),
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
        ];

        $itemDetails = $this->buildMatchingItemDetails($items, $amount);
        if ($itemDetails !== null) {
            $body['item_details'] = $itemDetails;
        }

        $client = $this->httpClient($credentials);
        if ($webhookOverrideUrl !== null && $webhookOverrideUrl !== '') {
            $client = $client->withHeaders(['X-Override-Notification' => $webhookOverrideUrl]);
        }

        try {
            $response = $client->post(rtrim($credentials->baseUrl, '/').'/v2/charge', $body);
        } catch (ConnectionException $e) {
            throw new PaymentGatewayException('Gagal terhubung ke server Midtrans. Silakan coba lagi atau gunakan Tunai.', previous: $e);
        }

        $json = $response->json();
        $data = is_array($json) ? $json : [];
        $statusCode = (string) ($data['status_code'] ?? '');

        if (! $response->successful() || ! in_array($statusCode, ['200', '201'], true)) {
            $errorMessage = trim((string) ($data['status_message'] ?? ''));
            if ($errorMessage === '') {
                $errorMessage = "Midtrans menolak permintaan (HTTP {$response->status()}).";
            }

            throw new PaymentGatewayException("Pembuatan QRIS Midtrans gagal: {$errorMessage}");
        }

        $qrImageUrl = null;
        $qrImageV2Url = null;
        foreach (($data['actions'] ?? []) as $action) {
            if (! is_array($action)) {
                continue;
            }
            $name = (string) ($action['name'] ?? '');
            $url = trim((string) ($action['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            if ($name === 'generate-qr-code') {
                $qrImageUrl = $url;
            } elseif ($name === 'generate-qr-code-v2') {
                $qrImageV2Url = $url;
            }
        }

        $expiresAt = $this->parseMidtransTime($data['expiry_time'] ?? null) ?? $nowWib->copy()->addMinutes($expiryMinutes);

        return new PaymentChargeResult(
            reference: $reference,
            gatewayTransactionId: isset($data['transaction_id']) ? (string) $data['transaction_id'] : null,
            qrString: isset($data['qr_string']) ? (string) $data['qr_string'] : null,
            qrImageUrl: $qrImageUrl,
            qrImageV2Url: $qrImageV2Url,
            checkoutUrl: null,
            expiresAt: $expiresAt,
            isSimulated: false,
            rawMeta: [
                'status_code' => $statusCode,
                'status_message' => $data['status_message'] ?? null,
                'acquirer' => $data['acquirer'] ?? config('serbai.payment.midtrans.default_acquirer', 'gopay'),
            ],
        );
    }

    public function checkStatus(string $reference, GatewayCredentials $credentials): PaymentStatusResult
    {
        if ($credentials->source === 'local_simulator') {
            return new PaymentStatusResult(
                status: PaymentStatus::Pending,
                rawStatus: 'pending_local_simulator',
            );
        }

        try {
            $response = $this->httpClient($credentials)
                ->retry(2, 250, fn (Throwable $e): bool => $e instanceof ConnectionException, throw: false)
                ->get(rtrim($credentials->baseUrl, '/').'/v2/'.rawurlencode($reference).'/status');
        } catch (ConnectionException $e) {
            throw new PaymentGatewayException('Gagal memeriksa status pembayaran ke Midtrans.', previous: $e);
        }

        $json = $response->json();
        $data = is_array($json) ? $json : [];
        $statusCode = (string) ($data['status_code'] ?? '');

        if ($statusCode === '404' || $response->status() === 404) {
            return new PaymentStatusResult(
                status: PaymentStatus::Pending,
                rawStatus: 'not_found',
                rawMeta: $data,
            );
        }

        if (! $response->successful() || in_array($statusCode, ['401', '406', '407', '412', '500', '503'], true)) {
            $message = trim((string) ($data['status_message'] ?? 'Respons Midtrans tidak valid.'));
            throw new PaymentGatewayException("Gagal cek status Midtrans: {$message}");
        }

        $txStatus = strtolower(trim((string) ($data['transaction_status'] ?? 'pending')));
        $fraudStatus = strtolower(trim((string) ($data['fraud_status'] ?? '')));

        return new PaymentStatusResult(
            status: $this->mapTransactionStatus($txStatus, $fraudStatus),
            gatewayTransactionId: isset($data['transaction_id']) ? (string) $data['transaction_id'] : null,
            rawStatus: $txStatus,
            paidAt: $this->parseMidtransTime($data['settlement_time'] ?? null),
            rawMeta: [
                'status_code' => $statusCode,
                'status_message' => $data['status_message'] ?? null,
                'transaction_status' => $txStatus,
                'payment_type' => $data['payment_type'] ?? null,
                'gross_amount' => $data['gross_amount'] ?? null,
            ],
        );
    }

    public function cancelTransaction(string $reference, GatewayCredentials $credentials): bool
    {
        if ($credentials->source === 'local_simulator') {
            return true;
        }

        try {
            $response = $this->httpClient($credentials)
                ->post(rtrim($credentials->baseUrl, '/').'/v2/'.rawurlencode($reference).'/cancel');

            $data = is_array($response->json()) ? $response->json() : [];
            $statusCode = (string) ($data['status_code'] ?? '');

            return $response->successful() || in_array($statusCode, ['404', '412'], true);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<int, string>|string>  $headers
     */
    public function parseAndVerifyWebhook(
        array $payload,
        array $headers,
        GatewayCredentials $credentials,
    ): WebhookNotification {
        $serverKey = trim((string) ($credentials->serverKey ?? ''));
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = strtolower(trim((string) ($payload['signature_key'] ?? '')));

        if ($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            throw new InvalidWebhookSignatureException('Payload atau signature webhook Midtrans tidak lengkap.');
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expected, $signatureKey)) {
            throw new InvalidWebhookSignatureException('Signature SHA-512 webhook Midtrans tidak valid.');
        }

        $txStatus = strtolower(trim((string) ($payload['transaction_status'] ?? 'pending')));
        $fraudStatus = strtolower(trim((string) ($payload['fraud_status'] ?? '')));

        return new WebhookNotification(
            reference: $orderId,
            status: $this->mapTransactionStatus($txStatus, $fraudStatus),
            gatewayTransactionId: isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null,
            rawGrossAmount: $grossAmount,
            rawTransactionStatus: $txStatus,
            rawPayload: $payload,
        );
    }

    /**
     * @return array{ok: bool, mode: string, message: string}
     */
    public function testConnection(GatewayCredentials $credentials): array
    {
        if ($credentials->source === 'local_simulator') {
            return [
                'ok' => true,
                'mode' => 'local_simulator',
                'message' => 'Mode Simulator Sandbox Lokal aktif (belum ada Server Key Midtrans; demo QRIS tetap berjalan).',
            ];
        }

        try {
            $response = $this->httpClient($credentials)
                ->get(rtrim($credentials->baseUrl, '/').'/v2/serbai-ping-check/status');
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'mode' => $credentials->environment->value,
                'message' => 'Gagal terhubung ke server Midtrans. Periksa koneksi internet server Anda.',
            ];
        }

        $data = is_array($response->json()) ? $response->json() : [];
        $statusCode = (string) ($data['status_code'] ?? $response->status());

        if (in_array($statusCode, ['200', '404'], true)) {
            return [
                'ok' => true,
                'mode' => $credentials->environment->value,
                'message' => "Koneksi Midtrans ({$credentials->environment->label()}) valid dan siap menerima transaksi QRIS.",
            ];
        }

        if ($statusCode === '401' || $response->status() === 401) {
            return [
                'ok' => false,
                'mode' => $credentials->environment->value,
                'message' => 'Server Key Midtrans tidak valid atau tidak sesuai dengan environment yang dipilih.',
            ];
        }

        $message = trim((string) ($data['status_message'] ?? "Kode status {$statusCode}"));

        return [
            'ok' => false,
            'mode' => $credentials->environment->value,
            'message' => "Uji koneksi Midtrans gagal: {$message}",
        ];
    }

    private function httpClient(GatewayCredentials $credentials): PendingRequest
    {
        return Http::withBasicAuth((string) $credentials->serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(max(5, (int) config('serbai.payment.midtrans.timeout_seconds', 15)));
    }

    private function mapTransactionStatus(string $txStatus, string $fraudStatus): PaymentStatus
    {
        return match ($txStatus) {
            'settlement' => PaymentStatus::Settled,
            'capture' => $fraudStatus === 'deny' ? PaymentStatus::Failed : PaymentStatus::Settled,
            'pending' => PaymentStatus::Pending,
            'expire' => PaymentStatus::Expired,
            'cancel', 'deny' => PaymentStatus::Cancelled,
            default => PaymentStatus::Failed,
        };
    }

    private function parseMidtransTime(mixed $raw): ?Carbon
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse($raw, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{id: string, price: int, quantity: int, name: string}>|null
     */
    private function buildMatchingItemDetails(array $items, int $amount): ?array
    {
        if ($items === []) {
            return null;
        }

        $mapped = [];
        $sum = 0;

        foreach ($items as $idx => $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $subtotal = (int) round((float) ($item['subtotal'] ?? 0));
            if ($subtotal <= 0 || $subtotal % $qty !== 0) {
                return null;
            }
            $price = intdiv($subtotal, $qty);
            $sum += $price * $qty;

            $mapped[] = [
                'id' => substr((string) ($item['product_id'] ?? ('ITEM-'.($idx + 1))), 0, 50),
                'price' => $price,
                'quantity' => $qty,
                'name' => substr(trim((string) ($item['name'] ?? 'Menu Restoran')), 0, 50),
            ];
        }

        return $sum === $amount ? $mapped : null;
    }
}
