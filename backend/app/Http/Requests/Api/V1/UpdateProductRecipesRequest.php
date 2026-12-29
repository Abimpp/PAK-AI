<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRecipesRequest extends FormRequest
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
            'recipes' => ['nullable', 'array'],
            'recipes.*.ingredient_id' => ['required_with:recipes', 'uuid'],
            'recipes.*.quantity' => ['required_with:recipes', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipes.*.ingredient_id.required_with' => 'Pilih bahan baku untuk setiap baris resep.',
            'recipes.*.ingredient_id.uuid' => 'ID bahan baku tidak valid.',
            'recipes.*.quantity.gt' => 'Takaran bahan resep harus lebih dari 0.',
        ];
    }
}
