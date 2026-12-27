<?php

namespace App\Http\Requests;

use App\Enums\CashCategory;
use App\Enums\CashTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashTransactionRequest extends FormRequest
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
            'type' => ['required', Rule::enum(CashTransactionType::class)],
            'category' => ['required', Rule::enum(CashCategory::class)],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
            'purchase_items' => ['nullable', 'array'],
            'purchase_items.*.ingredient_id' => ['required_with:purchase_items', 'uuid'],
            'purchase_items.*.quantity' => ['required_with:purchase_items', 'numeric', 'gt:0'],
            'purchase_items.*.input_unit' => ['nullable', 'string', 'max:20'],
            'purchase_items.*.unit_price' => ['required_with:purchase_items', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Pilih tipe transaksi (Kas Masuk atau Kas Keluar).',
            'category.required' => 'Pilih kategori transaksi kas.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.min' => 'Nominal transaksi harus lebih dari Rp 0.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'purchase_items.*.quantity.gt' => 'Jumlah bahan harus lebih dari 0.',
            'purchase_items.*.unit_price.gt' => 'Harga satuan bahan harus lebih dari 0.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('purchase_items');
        if (! is_array($items)) {
            return;
        }

        $filtered = array_values(array_filter($items, function ($row): bool {
            if (! is_array($row)) {
                return false;
            }

            return ! empty($row['ingredient_id'])
                && isset($row['quantity']) && (float) $row['quantity'] > 0
                && isset($row['unit_price']) && (float) $row['unit_price'] > 0;
        }));

        $this->merge([
            'purchase_items' => $filtered,
        ]);
    }
}
