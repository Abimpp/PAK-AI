<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\PromotionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplyStrategyBundleRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:400'],
            'type' => ['required', Rule::in([PromotionType::Bundling->value, PromotionType::Decoy->value])],
            'promo_price' => ['required', 'numeric', 'min:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.item_role' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama promo strategi wajib diisi.',
            'type.required' => 'Tipe promo strategi wajib dipilih.',
            'promo_price.required' => 'Harga promo strategi wajib diisi.',
            'promo_price.min' => 'Harga promo strategi minimal Rp 500.',
            'items.required' => 'Minimal 1 produk wajib dimasukkan dalam paket strategi.',
            'items.min' => 'Minimal 1 produk wajib dimasukkan dalam paket strategi.',
        ];
    }
}
