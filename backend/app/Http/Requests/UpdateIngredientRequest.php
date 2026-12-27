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
}
