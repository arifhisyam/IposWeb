<?php

namespace App\Http\Requests\MasterData;

use App\Support\ReferenceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ReferenceRequest extends FormRequest
{
    protected function type(): ReferenceType
    {
        $type = $this->route('type');

        return $type instanceof ReferenceType ? $type : ReferenceType::from((string) $type);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('code') !== null) {
            $code = strtoupper(trim((string) $this->input('code')));
            $this->merge(['code' => $code === '' ? null : $code]);
        }
    }

    /**
     * Aturan kolom isian, berbeda per jenis referensi.
     *
     * @return array<string, mixed>
     */
    protected function fieldRules(): array
    {
        return match ($this->type()) {
            ReferenceType::Units => [
                'name' => ['required', 'string', 'max:80'],
                'description' => ['nullable', 'string', 'max:255'],
            ],
            ReferenceType::Categories => [
                'name' => ['required', 'string', 'max:100'],
                'description' => ['nullable', 'string', 'max:255'],
            ],
            ReferenceType::Banks => [
                'name' => ['required', 'string', 'max:100'],
                'type' => ['required', Rule::in(['cash', 'bank', 'edc', 'ewallet'])],
                'account_number' => ['nullable', 'string', 'max:50'],
                'account_holder' => ['nullable', 'string', 'max:120'],
                'account_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('accounts', 'id')->where(
                        fn ($query) => $query->where('is_cash_bank', true)->where('is_header', false),
                    ),
                ],
                'card_fee_percent' => ['nullable', 'numeric', 'between:0,100', 'regex:/^\d{1,3}(\.\d{1,4})?$/'],
            ],
            ReferenceType::Warehouses => [
                'name' => ['required', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:2000'],
                'phone' => ['nullable', 'string', 'max:50'],
                'pic_name' => ['nullable', 'string', 'max:100'],
                'is_default' => ['sometimes', 'boolean'],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.',
            'code.max' => 'Kode maksimal 30 karakter.',
            'code.unique' => 'Kode sudah digunakan.',
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama terlalu panjang.',
            'description.max' => 'Keterangan maksimal 255 karakter.',
            'type.required' => 'Tipe bank wajib dipilih.',
            'type.in' => 'Tipe bank tidak valid.',
            'account_id.exists' => 'Akun harus berupa akun kas atau bank yang bukan header.',
            'card_fee_percent.numeric' => 'Biaya kartu harus berupa angka.',
            'card_fee_percent.between' => 'Biaya kartu harus antara 0 dan 100 persen.',
            'card_fee_percent.regex' => 'Biaya kartu maksimal 4 angka di belakang koma.',
            'is_default.boolean' => 'Nilai gudang utama tidak valid.',
        ];
    }
}
