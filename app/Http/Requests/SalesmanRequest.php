<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesmanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editing = $this->route('salesman') !== null;

        return $this->user()?->hasPermission(
            $editing ? 'master-data.salesmen.edit' : 'master-data.salesmen.create'
        ) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editing = $this->route('salesman') !== null;

        return [
            'code' => $editing
                ? ['prohibited']
                : ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:salesmen,code'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:2000'],
            'commission_type' => ['required', Rule::in(['none', 'percent_sale', 'percent_profit', 'fixed'])],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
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
            'commission_rate.max' => 'Persen komisi tidak boleh lebih dari 100.',
            'commission_rate.min' => 'Persen komisi tidak boleh negatif.',
        ];
    }
}
