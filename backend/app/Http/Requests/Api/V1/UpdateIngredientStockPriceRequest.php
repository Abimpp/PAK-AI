<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIngredientStockPriceRequest extends FormRequest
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
            'stock_delta' => ['nullable', 'numeric'],
            'new_price' => ['nullable', 'numeric', 'gt:0'],
            'input_unit' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stock_delta.numeric' => 'Perubahan stok harus berupa angka.',
            'new_price.gt' => 'Harga baru harus lebih dari Rp 0.',
        ];
    }
}
