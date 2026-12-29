<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ApplyStrategyPriceRequest extends FormRequest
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
            'new_price' => ['required', 'numeric', 'min:500'],
            'cost_snapshot' => ['nullable', 'numeric', 'min:0'],
            'recommendation_id' => ['nullable', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_price.required' => 'Harga jual baru wajib diisi.',
            'new_price.min' => 'Harga jual baru minimal Rp 500.',
        ];
    }
}
