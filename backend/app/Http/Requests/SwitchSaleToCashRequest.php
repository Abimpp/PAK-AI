<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SwitchSaleToCashRequest extends FormRequest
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
            'paid_amount' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paid_amount.required' => 'Masukkan jumlah bayar tunai terlebih dahulu.',
            'paid_amount.numeric' => 'Jumlah bayar tunai harus berupa angka.',
            'paid_amount.min' => 'Jumlah bayar tunai tidak boleh negatif.',
        ];
    }
}
