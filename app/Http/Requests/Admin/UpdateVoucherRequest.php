<?php

namespace App\Http\Requests\Admin;

use App\Models\Voucher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeVoucher = $this->route('voucher');
        $voucherId = $routeVoucher instanceof Voucher ? $routeVoucher->id : $routeVoucher;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('vouchers', 'code')->ignore($voucherId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_type' => ['required', 'string', Rule::in([Voucher::TYPE_FIXED, Voucher::TYPE_PERCENTAGE])],
            'discount_value' => [
                'required',
                'numeric',
                'gt:0',
                Rule::when($this->input('discount_type') === Voucher::TYPE_PERCENTAGE, ['max:100']),
            ],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => [
                'nullable',
                'date',
                Rule::when($this->filled('starts_at'), ['after_or_equal:starts_at']),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode voucher wajib diisi.',
            'code.regex' => 'Kode voucher hanya boleh berisi huruf kapital, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique' => 'Kode voucher ini sudah digunakan oleh voucher lain.',
            'code.max' => 'Kode voucher maksimal 50 karakter.',
            'name.required' => 'Nama voucher wajib diisi.',
            'name.max' => 'Nama voucher maksimal 150 karakter.',
            'discount_type.required' => 'Tipe diskon wajib dipilih.',
            'discount_type.in' => 'Tipe diskon tidak valid.',
            'discount_value.required' => 'Nilai diskon wajib diisi.',
            'discount_value.numeric' => 'Nilai diskon harus berupa angka.',
            'discount_value.gt' => 'Nilai diskon harus lebih besar dari 0.',
            'discount_value.max' => 'Diskon persentase tidak boleh melebihi 100%.',
            'min_order_amount.numeric' => 'Minimal belanja harus berupa angka.',
            'min_order_amount.min' => 'Minimal belanja tidak boleh negatif.',
            'max_discount.numeric' => 'Maksimal potongan harus berupa angka.',
            'max_discount.min' => 'Maksimal potongan tidak boleh negatif.',
            'usage_limit.integer' => 'Batas kuota harus berupa bilangan bulat.',
            'usage_limit.min' => 'Batas kuota minimal 1 kali pemakaian.',
            'starts_at.date' => 'Format tanggal mulai tidak valid.',
            'expires_at.date' => 'Format tanggal kedaluwarsa tidak valid.',
            'expires_at.after_or_equal' => 'Tanggal kedaluwarsa harus sama atau setelah tanggal mulai.',
            'is_active.boolean' => 'Status aktif harus berupa nilai benar/salah.',
        ];
    }
}
