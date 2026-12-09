<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateNumberFormatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.number-formats.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/'],
            'pattern' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9{}\/:._-]+$/',
                'regex:/\{SEQ(?::\d+)?\}/',
            ],
            'seq_padding' => ['required', 'integer', 'min:1', 'max:10'],
            'reset_period' => ['required', 'string', Rule::in(['none', 'daily', 'monthly', 'yearly'])],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis transaksi wajib diisi.',
            'prefix.required' => 'Awalan nomor wajib diisi.',
            'prefix.regex' => 'Awalan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'pattern.required' => 'Pola format nomor wajib diisi.',
            'pattern.regex' => 'Pola format wajib memuat token {SEQ} dan hanya berisi karakter/token yang valid.',
            'seq_padding.min' => 'Panjang urutan minimal 1 digit.',
            'seq_padding.max' => 'Panjang urutan maksimal 10 digit.',
            'reset_period.in' => 'Periode reset urutan tidak valid.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $pattern = (string) $this->input('pattern', '');

                if (preg_match_all('/\{([^}]+)\}/', $pattern, $matches)) {
                    foreach ($matches[1] as $token) {
                        if (! in_array($token, ['PREFIX', 'YYYY', 'YY', 'MM', 'DD', 'SEQ'], true)
                            && preg_match('/^SEQ:\d+$/', $token) !== 1) {
                            $validator->errors()->add(
                                'pattern',
                                "Token {{$token}} tidak dikenali. Gunakan {PREFIX}, {YYYY}, {YY}, {MM}, {DD}, atau {SEQ}."
                            );
                            break;
                        }
                    }
                }
            },
        ];
    }
}
