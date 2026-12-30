<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentGatewayEnvironment;
use App\Http\Requests\Api\V1\UpdateRestaurantRequest;
use App\Http\Requests\UpdatePaymentSettingsRequest;
use App\Http\Resources\Api\V1\RestaurantResource;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestaurantController extends ApiController
{
    public function __construct(
        public PaymentGatewayManager $gatewayManager,
        public PaymentSettingsService $paymentSettingsService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        return $this->ok(new RestaurantResource($restaurant), 'Profil restoran berhasil dimuat.');
    }

    public function update(UpdateRestaurantRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $data = $request->validated();

        $restaurant->update([
            'name' => trim($data['name']),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
            'opening_cash_balance' => round((float) $data['opening_cash_balance'], 2),
        ]);

        return $this->ok(
            new RestaurantResource($restaurant->refresh()),
            'Profil restoran dan saldo awal kas berhasil diperbarui.',
        );
    }

    public function paymentSettings(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $summary = $this->gatewayManager->resolveSummaryForUi($restaurant);
        $summary['qris_image_url'] = self::absoluteUrl($summary['qris_image_url'] ?? null);

        return $this->ok($summary, 'Pengaturan pembayaran berhasil dimuat.');
    }

    public function updatePaymentSettings(UpdatePaymentSettingsRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $updated = $this->paymentSettingsService->save(
            $restaurant,
            $request->validated(),
            $request->file('qris_image'),
        );

        $summary = $this->gatewayManager->resolveSummaryForUi($updated);
        $summary['qris_image_url'] = self::absoluteUrl($summary['qris_image_url'] ?? null);

        return $this->ok($summary, 'Pengaturan pembayaran QRIS berhasil diperbarui.');
    }

    public function testPaymentGateway(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $envRaw = (string) $request->input('payment_gateway_environment', '');
        $env = PaymentGatewayEnvironment::tryFrom($envRaw);
        $draftServerKey = trim((string) $request->input('midtrans_server_key', '')) ?: null;
        $draftClientKey = trim((string) $request->input('midtrans_client_key', '')) ?: null;

        $result = $this->paymentSettingsService->testConnection(
            $restaurant,
            $env,
            $draftServerKey,
            $draftClientKey,
        );

        return response()->json([
            'message' => $result['message'],
            'data' => $result,
        ], $result['ok'] ? 200 : 422);
    }
}
