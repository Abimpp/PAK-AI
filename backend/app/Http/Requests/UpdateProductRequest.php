<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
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
            'category_id' => ['required', 'uuid'],
            'description' => ['nullable', 'string', 'max:500'],
            'selling_price' => ['required', 'numeric', 'min:100'],
            'packaging_cost' => ['nullable', 'numeric', 'min:0'],
            'batch_portions' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'overhead_cost' => ['nullable', 'numeric', 'min:0'],
            'fixed_cost_monthly' => ['nullable', 'numeric', 'min:0'],
            'target_margin_percent' => ['nullable', 'numeric', 'min:5', 'max:95'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk menu wajib diisi.',
            'category_id.required' => 'Pilih kategori menu terlebih dahulu.',
            'selling_price.required' => 'Harga jual wajib diisi.',
            'selling_price.min' => 'Harga jual minimal Rp 100.',
            'photo.mimes' => 'Foto menu harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
