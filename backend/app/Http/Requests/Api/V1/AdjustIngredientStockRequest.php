<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class AdjustIngredientStockRequest extends FormRequest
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
            'actual_stock' => ['required', 'numeric', 'min:0'],
            'input_unit' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'actual_stock.required' => 'Stok fisik aktual wajib diisi.',
            'actual_stock.min' => 'Stok fisik tidak boleh kurang dari 0.',
        ];
    }
}
