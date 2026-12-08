<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.users.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');
        $userId = $target?->id;

        return [
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($userId)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'is_active' => ['required', 'boolean'],
            'is_super_admin' => ['sometimes', 'boolean'],
            'role_ids' => ['required_unless:is_super_admin,true', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'warehouse_ids' => ['nullable', 'array'],
            'warehouse_ids.*' => ['integer', 'exists:warehouses,id'],
            'default_warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'role_ids.required_unless' => 'Pilih minimal satu grup akses.',
            'role_ids.array' => 'Format grup akses tidak valid.',
            'role_ids.*.exists' => 'Grup akses yang dipilih tidak ditemukan.',
            'warehouse_ids.*.exists' => 'Gudang yang dipilih tidak ditemukan.',
            'default_warehouse_id.exists' => 'Gudang default tidak ditemukan.',
        ];
    }
}
