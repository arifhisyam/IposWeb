<?php

namespace App\Http\Requests\Settings;

use App\Services\GeneralSettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppearanceRequest extends FormRequest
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
            'theme_color' => ['required', 'string', Rule::in(GeneralSettingService::THEME_COLORS)],
            'theme_mode' => ['required', 'string', Rule::in(GeneralSettingService::THEME_MODES)],
            'background' => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],
            'remove_background' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme_color.in' => 'Tema warna tidak valid.',
            'theme_mode.in' => 'Mode tampilan harus Terang atau Gelap.',
            'background.mimetypes' => 'Gambar background harus berupa file JPG, PNG, atau WebP.',
            'background.mimes' => 'Gambar background harus berformat JPG, PNG, atau WebP.',
            'background.max' => 'Ukuran file background maksimal 4 MB.',
        ];
    }
}
