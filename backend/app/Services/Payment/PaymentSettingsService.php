<?php

namespace App\Services\Payment;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\QrisMode;
use App\Models\Restaurant;
use App\Services\Payment\Exceptions\PaymentGatewayException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PaymentSettingsService
{
    public function __construct(
        public PaymentGatewayManager $gatewayManager,
        public QrisPayloadService $qrisPayload,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function save(Restaurant $restaurant, array $validated, ?UploadedFile $qrisImage = null): Restaurant
    {
        $qrisMode = QrisMode::from((string) $validated['qris_mode']);
        $provider = PaymentGatewayProvider::tryFrom((string) ($validated['payment_gateway_provider'] ?? ''))
            ?? ($restaurant->payment_gateway_provider ?? PaymentGatewayProvider::Midtrans);
        $environment = PaymentGatewayEnvironment::tryFrom((string) ($validated['payment_gateway_environment'] ?? ''))
            ?? ($restaurant->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox);

        $staticPayload = trim((string) ($validated['qris_static_payload'] ?? ''));
        $normalizedPayload = $staticPayload !== ''
            ? $this->qrisPayload->validateStaticPayload($staticPayload)['normalized']
            : null;

        $imagePath = $restaurant->qris_image_path;
        $removeImage = (bool) ($validated['remove_qris_image'] ?? false);

        if ($removeImage && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($qrisImage !== null) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $qrisImage->store('qris', 'public');
        }

        $credentials = $restaurant->safeGatewayCredentials();
        $clearCredentials = (bool) ($validated['clear_gateway_credentials'] ?? false);

        if ($clearCredentials) {
            unset($credentials[$environment->value]);
        } else {
            $envCreds = is_array($credentials[$environment->value] ?? null)
                ? $credentials[$environment->value]
                : [];

            $newServerKey = trim((string) ($validated['midtrans_server_key'] ?? ''));
            $newClientKey = trim((string) ($validated['midtrans_client_key'] ?? ''));

            if ($newServerKey !== '') {
                $envCreds['server_key'] = $newServerKey;
            }
            if (array_key_exists('midtrans_client_key', $validated) && $newClientKey !== '') {
                $envCreds['client_key'] = $newClientKey;
            }

            if ($envCreds !== []) {
                $credentials[$environment->value] = $envCreds;
            }
        }

        $restaurant->update([
            'qris_mode' => $qrisMode,
            'qris_static_payload' => $normalizedPayload,
            'qris_image_path' => $imagePath,
            'payment_gateway_provider' => $provider,
            'payment_gateway_environment' => $environment,
            'payment_gateway_credentials' => $credentials !== [] ? $credentials : null,
        ]);

        return $restaurant->refresh();
    }

    /**
     * @return array{ok: bool, mode: string, message: string}
     */
    public function testConnection(
        Restaurant $restaurant,
        ?PaymentGatewayEnvironment $environment = null,
        ?string $draftServerKey = null,
        ?string $draftClientKey = null,
    ): array {
        $env = $environment ?? ($restaurant->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox);
        $provider = $restaurant->payment_gateway_provider ?? PaymentGatewayProvider::Midtrans;

        try {
            $credentials = $this->gatewayManager->resolveCredentials(
                $restaurant,
                $env,
                null,
                $draftServerKey,
                $draftClientKey,
            );

            return $this->gatewayManager->driver($provider)->testConnection($credentials);
        } catch (PaymentGatewayException $e) {
            return [
                'ok' => false,
                'mode' => $env->value,
                'message' => $e->getMessage(),
            ];
        }
    }
}
