<?php

namespace App\Http\Requests;

use App\Enums\PromotionItemRole;
use App\Enums\PromotionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:500'],
            'type' => ['required', Rule::enum(PromotionType::class)],
            'promo_price' => ['required', 'numeric', 'min:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.item_role' => ['nullable', Rule::enum(PromotionItemRole::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama promo wajib diisi.',
            'promo_price.required' => 'Harga bundling/promo wajib diisi.',
            'promo_price.min' => 'Harga promo minimal Rp 100.',
            'end_date.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.',
            'items.required' => 'Minimal 1 produk wajib dimasukkan dalam promo.',
            'items.min' => 'Minimal 1 produk wajib dimasukkan dalam promo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');
        if (! is_array($items)) {
            return;
        }

        $filtered = array_values(array_filter($items, function ($row): bool {
            return is_array($row) && ! empty($row['product_id']) && (int) ($row['quantity'] ?? 0) > 0;
        }));

        $this->merge(['items' => $filtered]);
    }
}
