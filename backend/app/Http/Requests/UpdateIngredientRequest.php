<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIngredientRequest extends FormRequest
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
            'minimum_stock' => ['required', 'numeric', 'min:0'],
            'minimum_unit' => ['nullable', 'string', 'max:20'],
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
            'minimum_stock.required' => 'Batas stok minimum wajib diisi.',
            'minimum_stock.min' => 'Batas stok minimum tidak boleh bernilai negatif.',
            'waste_rate_percent.min' => 'Persentase susut tidak boleh bernilai negatif.',
            'waste_rate_percent.max' => 'Persentase susut maksimal 80%.',
            'quality_score.min' => 'Skor kualitas minimal 1.',
            'quality_score.max' => 'Skor kualitas maksimal 10.',
        ];
    }
}
