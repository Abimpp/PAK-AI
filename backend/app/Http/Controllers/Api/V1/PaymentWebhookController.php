<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentGatewayProvider;
use App\Services\Payment\Exceptions\InvalidWebhookSignatureException;
use App\Services\Pos\PosPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends ApiController
{
    public function __construct(
        public PosPaymentService $posPayment,
    ) {}

    public function midtrans(Request $request): JsonResponse
    {
        try {
            $result = $this->posPayment->handleWebhook(
                PaymentGatewayProvider::Midtrans,
                $request->all(),
                $request->headers->all(),
            );
        } catch (InvalidWebhookSignatureException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 'invalid_signature',
            ], 403);
        }

        return response()->json([
            'message' => 'Webhook Midtrans diterima.',
            'data' => $result,
        ], 200);
    }
}
