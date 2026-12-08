<?php

namespace App\Http\Requests\Settings;

use App\Support\PermissionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.roles.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:2', 'max:50', 'regex:/^[a-z0-9_-]+$/', Rule::unique('roles', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'max_discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'permission_codes' => ['required', 'array'],
            'permission_codes.*' => ['string', Rule::in(PermissionRegistry::codes())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode grup wajib diisi.',
            'code.min' => 'Kode grup minimal 2 karakter.',
            'code.regex' => 'Kode grup hanya boleh huruf kecil, angka, garis bawah, atau tanda hubung.',
            'code.unique' => 'Kode grup sudah digunakan.',
            'name.required' => 'Nama grup akses wajib diisi.',
            'max_discount_percent.required' => 'Batas diskon wajib diisi.',
            'max_discount_percent.numeric' => 'Batas diskon harus berupa angka.',
            'max_discount_percent.min' => 'Batas diskon minimal 0%.',
            'max_discount_percent.max' => 'Batas diskon maksimal 100%.',
            'permission_codes.required' => 'Hak akses wajib ditentukan.',
            'permission_codes.array' => 'Format hak akses tidak valid.',
            'permission_codes.*.in' => 'Terdapat kode hak akses yang tidak valid.',
        ];
    }
}
