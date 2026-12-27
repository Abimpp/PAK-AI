<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PosCheckoutRequest extends FormRequest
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
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required_with:items', 'uuid'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:999'],
            'promotions' => ['nullable', 'array'],
            'promotions.*.promotion_id' => ['required_with:promotions', 'uuid'],
            'promotions.*.quantity' => ['required_with:promotions', 'integer', 'min:1', 'max:999'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'discount.min' => 'Diskon tidak boleh bernilai negatif.',
            'paid_amount.min' => 'Jumlah bayar tidak boleh bernilai negatif.',
        ];
    }
}
