<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIngredientRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'unit' => ['required', Rule::in(['gram', 'ml', 'pcs'])],
            'input_unit' => ['nullable', 'string', 'max:20'],
            'stock' => ['required', 'numeric', 'min:0'],
            'minimum_stock' => ['required', 'numeric', 'min:0'],
            'current_price' => ['required', 'numeric', 'gt:0'],
            'waste_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'quality_score' => ['nullable', 'numeric', 'min:1', 'max:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama bahan baku wajib diisi.',
            'unit.required' => 'Pilih satuan dasar bahan baku.',
            'stock.required' => 'Stok awal wajib diisi.',
            'minimum_stock.required' => 'Batas stok minimum wajib diisi.',
            'current_price.required' => 'Harga beli wajib diisi.',
            'current_price.gt' => 'Harga beli harus lebih dari Rp 0.',
        ];
    }
}
