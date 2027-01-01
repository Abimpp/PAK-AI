<?php

namespace App\Http\Requests;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\QrisMode;
use App\Services\Payment\QrisPayloadService;
use App\Support\ActiveRestaurantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class UpdatePaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'qris_mode' => ['required', Rule::enum(QrisMode::class)],
            'qris_static_payload' => ['nullable', 'string', 'max:1024'],
            'qris_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_qris_image' => ['nullable', 'boolean'],
            'payment_gateway_provider' => ['nullable', Rule::enum(PaymentGatewayProvider::class)],
            'payment_gateway_environment' => ['nullable', Rule::enum(PaymentGatewayEnvironment::class)],
            'midtrans_server_key' => ['nullable', 'string', 'max:255'],
            'midtrans_client_key' => ['nullable', 'string', 'max:255'],
            'clear_gateway_credentials' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'qris_mode.required' => 'Pilih mode pembayaran QRIS terlebih dahulu.',
            'qris_image.image' => 'File QRIS harus berupa gambar yang valid.',
            'qris_image.mimes' => 'Gambar QRIS hanya mendukung format JPG, PNG, atau WebP (SVG tidak diizinkan).',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $staticPayload = trim((string) $this->input('qris_static_payload', ''));
            if ($staticPayload !== '') {
                try {
                    app(QrisPayloadService::class)->validateStaticPayload($staticPayload);
                } catch (InvalidArgumentException $e) {
                    $validator->errors()->add('qris_static_payload', $e->getMessage());
                }
            }

            $mode = (string) $this->input('qris_mode', QrisMode::Local->value);
            $env = (string) $this->input('payment_gateway_environment', PaymentGatewayEnvironment::Sandbox->value);

            if ($mode === QrisMode::Gateway->value && $env === PaymentGatewayEnvironment::Production->value) {
                $restaurant = app(ActiveRestaurantContext::class)->resolve($this->user());
                $draftServerKey = trim((string) $this->input('midtrans_server_key', ''));
                $clearing = $this->boolean('clear_gateway_credentials');
                $hasStoredProdKey = $restaurant !== null && $restaurant->hasCustomGatewayCredentials(PaymentGatewayEnvironment::Production);
                $hasEnvProdKey = trim((string) config('serbai.payment.midtrans.production_server_key', '')) !== '';

                $hasUsableKey = $draftServerKey !== ''
                    || (! $clearing && $hasStoredProdKey)
                    || $hasEnvProdKey;

                if (! $hasUsableKey) {
                    $validator->errors()->add(
                        'midtrans_server_key',
                        'Server Key Midtrans Live (Produksi) wajib diisi sebelum mengaktifkan mode Live.'
                    );
                }
            }
        });
    }
}
