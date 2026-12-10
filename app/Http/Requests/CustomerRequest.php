<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editing = $this->route('customer') !== null;

        return $this->user()?->hasPermission(
            $editing ? 'master-data.customers.edit' : 'master-data.customers.create'
        ) ?? false;
    }

    /**
     * @return list<string>
     */
    public static function codeRules(): array
    {
        return ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:customers,code'];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function baseRules(): array
    {
        return [
            'customer_group_id' => ['required', 'integer', 'exists:customer_groups,id'],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'],
            'credit_limit' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'term_days' => ['required', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editing = $this->route('customer') !== null;

        return [
            'code' => $editing ? ['prohibited'] : self::codeRules(),
            'is_active' => ['boolean'],
        ] + self::baseRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode sudah dipakai.',
            'code.prohibited' => 'Kode tidak bisa diubah.',
            'code.regex' => 'Kode hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_group_id' => 'grup',
            'name' => 'nama',
            'address' => 'alamat',
            'phone' => 'telepon',
            'email' => 'email',
            'city' => 'kota',
            'credit_limit' => 'batas kredit',
            'term_days' => 'lama tempo',
            'notes' => 'catatan',
        ];
    }
}
