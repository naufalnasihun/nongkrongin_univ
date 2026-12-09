<?php

namespace App\Http\Requests;

use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi checkout customer, termasuk pilihan metode pembayaran.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->customer !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('kode_voucher')) {
            $this->merge([
                'kode_voucher' => strtoupper(trim((string) $this->input('kode_voucher'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'metode_bayar' => ['required', Rule::in(array_keys(Pesanan::METODE_BAYAR))],
            'kode_voucher' => ['nullable', 'string', 'max:40'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'metode_bayar.required' => 'Silakan pilih metode pembayaran terlebih dahulu.',
            'metode_bayar.in' => 'Metode pembayaran tidak dikenal.',
            'kode_voucher.max' => 'Kode voucher maksimal 40 karakter.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
