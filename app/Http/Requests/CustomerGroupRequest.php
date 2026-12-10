<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editing = $this->route('customerGroup') !== null;

        return $this->user()?->hasPermission(
            $editing ? 'master-data.customers.edit' : 'master-data.customers.create'
        ) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $group = $this->route('customerGroup');

        return [
            'code' => $group
                ? ['prohibited']
                : ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:customer_groups,code'],
            'name' => ['required', 'string', 'max:100', Rule::unique('customer_groups', 'name')->ignore($group?->id)],
            'price_level' => ['required', 'integer', 'min:1', 'max:5'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode sudah dipakai.',
            'code.prohibited' => 'Kode tidak bisa diubah.',
            'name.unique' => 'Nama grup sudah dipakai.',
        ];
    }
}
