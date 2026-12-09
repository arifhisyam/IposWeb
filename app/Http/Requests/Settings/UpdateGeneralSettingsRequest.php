<?php

namespace App\Http\Requests\Settings;

use App\Services\GeneralSettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGeneralSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.general.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'default_warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where('is_active', true),
            ],
            'allow_negative_stock' => ['required', 'boolean'],
            'pos_rounding_unit' => ['required', 'integer', Rule::in(GeneralSettingService::ROUNDING_UNITS)],
            'pos_rounding_mode' => ['required', 'string', Rule::in(GeneralSettingService::ROUNDING_MODES)],
            'receipt_header' => ['nullable', 'string', 'max:1000'],
            'receipt_footer' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'default_warehouse_id.required' => 'Gudang default wajib dipilih.',
            'default_warehouse_id.exists' => 'Gudang default harus merupakan gudang yang aktif.',
            'pos_rounding_unit.in' => 'Satuan pembulatan harus 0, 100, 500, atau 1.000.',
            'pos_rounding_mode.in' => 'Arah pembulatan tidak valid.',
        ];
    }
}
