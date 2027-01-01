<?php

namespace App\Services\Payment;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\QrisMode;
use App\Models\Restaurant;
use App\Services\Payment\Contracts\PaymentGatewayInterface;
use App\Services\Payment\Data\GatewayCredentials;
use App\Services\Payment\Exceptions\PaymentGatewayException;
use App\Services\Payment\Gateways\MidtransQrisGateway;

class PaymentGatewayManager
{
    public function __construct(
        public MidtransQrisGateway $midtransGateway,
    ) {}

    public function driver(PaymentGatewayProvider $provider): PaymentGatewayInterface
    {
        return match ($provider) {
            PaymentGatewayProvider::Midtrans => $this->midtransGateway,
        };
    }

    public function resolveCredentials(
        Restaurant $restaurant,
        ?PaymentGatewayEnvironment $overrideEnv = null,
        ?string $preferredSource = null,
        ?string $draftServerKey = null,
        ?string $draftClientKey = null,
    ): GatewayCredentials {
        $provider = $restaurant->payment_gateway_provider ?? PaymentGatewayProvider::Midtrans;
        $environment = $overrideEnv ?? $restaurant->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox;
        $baseUrl = $environment === PaymentGatewayEnvironment::Production
            ? (string) config('serbai.payment.midtrans.production_base_url', 'https://api.midtrans.com')
            : (string) config('serbai.payment.midtrans.sandbox_base_url', 'https://api.sandbox.midtrans.com');

        $draftServerKey = $draftServerKey !== null ? trim($draftServerKey) : null;
        if ($draftServerKey !== null && $draftServerKey !== '') {
            return new GatewayCredentials(
                provider: $provider,
                environment: $environment,
                source: 'draft',
                serverKey: $draftServerKey,
                clientKey: $draftClientKey !== null ? trim($draftClientKey) : null,
                baseUrl: $baseUrl,
            );
        }

        $restaurantCreds = $restaurant->safeGatewayCredentials();
        $envCreds = $restaurantCreds[$environment->value] ?? [];
        $customServerKey = trim((string) ($envCreds['server_key'] ?? ''));
        $customClientKey = trim((string) ($envCreds['client_key'] ?? '')) ?: null;

        if ($preferredSource === 'custom' && $customServerKey !== '') {
            return new GatewayCredentials($provider, $environment, 'custom', $customServerKey, $customClientKey, $baseUrl);
        }

        if ($preferredSource === 'system_sandbox' && $environment === PaymentGatewayEnvironment::Sandbox) {
            $sysKey = trim((string) config('serbai.payment.midtrans.sandbox_server_key', ''));
            if ($sysKey !== '') {
                return new GatewayCredentials(
                    $provider,
                    $environment,
                    'system_sandbox',
                    $sysKey,
                    trim((string) config('serbai.payment.midtrans.sandbox_client_key', '')) ?: null,
                    $baseUrl,
                );
            }
        }

        if ($preferredSource === 'local_simulator' && $environment === PaymentGatewayEnvironment::Sandbox) {
            return new GatewayCredentials($provider, $environment, 'local_simulator', null, null, $baseUrl);
        }

        if ($customServerKey !== '') {
            return new GatewayCredentials($provider, $environment, 'custom', $customServerKey, $customClientKey, $baseUrl);
        }

        if ($environment === PaymentGatewayEnvironment::Sandbox) {
            $sysSandboxKey = trim((string) config('serbai.payment.midtrans.sandbox_server_key', ''));
            if ($sysSandboxKey !== '') {
                return new GatewayCredentials(
                    $provider,
                    $environment,
                    'system_sandbox',
                    $sysSandboxKey,
                    trim((string) config('serbai.payment.midtrans.sandbox_client_key', '')) ?: null,
                    $baseUrl,
                );
            }

            return new GatewayCredentials($provider, $environment, 'local_simulator', null, null, $baseUrl);
        }

        $sysProdKey = trim((string) config('serbai.payment.midtrans.production_server_key', ''));
        if ($sysProdKey !== '') {
            return new GatewayCredentials(
                $provider,
                $environment,
                'system_production',
                $sysProdKey,
                trim((string) config('serbai.payment.midtrans.production_client_key', '')) ?: null,
                $baseUrl,
            );
        }

        throw new PaymentGatewayException('Server Key Midtrans Live (Produksi) belum dikonfigurasi.');
    }

    public function resolvePublicWebhookUrl(): ?string
    {
        $override = trim((string) config('serbai.payment.midtrans.webhook_override_url', ''));
        $candidate = $override;

        if ($candidate === '' && (bool) config('serbai.payment.midtrans.auto_webhook_override', true)) {
            $appUrl = rtrim(trim((string) config('app.url', '')), '/');
            if ($appUrl !== '') {
                $candidate = $appUrl.'/api/v1/webhooks/midtrans';
            }
        }

        if ($candidate === '') {
            return null;
        }

        $parts = parse_url($candidate);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            return null;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return null;
        }

        foreach (['.test', '.local', '.localhost', '.internal'] as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return null;
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return $candidate;
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveSummaryForUi(Restaurant $restaurant): array
    {
        $mode = $restaurant->qris_mode ?? QrisMode::Local;
        $provider = $restaurant->payment_gateway_provider ?? PaymentGatewayProvider::Midtrans;
        $environment = $restaurant->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox;

        $credentialSource = null;
        $isSimulated = false;
        $gatewayConfigured = false;

        try {
            $creds = $this->resolveCredentials($restaurant, $environment);
            $credentialSource = $creds->source;
            $isSimulated = $creds->source === 'local_simulator';
            $gatewayConfigured = $creds->source !== 'local_simulator';
        } catch (PaymentGatewayException) {
            $credentialSource = null;
            $isSimulated = false;
            $gatewayConfigured = false;
        }

        $hasStaticPayload = trim((string) ($restaurant->qris_static_payload ?? '')) !== '';
        $imageUrl = $restaurant->qrisImageUrl();

        return [
            'qris_mode' => $mode->value,
            'qris_mode_label' => $mode->label(),
            'badge_label' => $restaurant->activeQrisBadgeLabel(),
            'provider' => $provider->value,
            'provider_label' => $provider->label(),
            'environment' => $environment->value,
            'environment_label' => $environment->label(),
            'credential_source' => $credentialSource,
            'has_custom_credentials' => $restaurant->hasCustomGatewayCredentials($environment),
            'gateway_configured' => $gatewayConfigured,
            'is_simulated' => $isSimulated,
            'server_key_masked' => $restaurant->maskedServerKey($environment),
            'has_static_payload' => $hasStaticPayload,
            'has_static_image' => $imageUrl !== null,
            'qris_image_url' => $imageUrl,
            'mdr_rate' => (float) config('serbai.payment.mdr_rate', 0.007),
            'poll_interval_ms' => (int) config('serbai.payment.poll_interval_ms', 3000),
            'sandbox_simulator_url' => (string) config('serbai.payment.midtrans.sandbox_simulator_url', 'https://simulator.sandbox.midtrans.com/qris/index'),
            'webhook_url' => rtrim((string) config('app.url', ''), '/').'/api/v1/webhooks/midtrans',
            'public_webhook_url' => $this->resolvePublicWebhookUrl(),
        ];
    }
}
