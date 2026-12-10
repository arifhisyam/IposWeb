<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editing = $this->route('supplier') !== null;

        return $this->user()?->hasPermission(
            $editing ? 'master-data.suppliers.edit' : 'master-data.suppliers.create'
        ) ?? false;
    }

    /**
     * @return list<string>
     */
    public static function codeRules(): array
    {
        return ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:suppliers,code'];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function baseRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'term_days' => ['required', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editing = $this->route('supplier') !== null;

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
            'name' => 'nama',
            'contact_person' => 'kontak',
            'phone' => 'telepon',
            'email' => 'email',
            'address' => 'alamat',
            'city' => 'kota',
            'term_days' => 'lama tempo',
            'notes' => 'catatan',
        ];
    }
}
