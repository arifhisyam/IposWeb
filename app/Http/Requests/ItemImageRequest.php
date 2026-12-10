<?php

namespace App\Http\Requests;

use App\Services\ItemImageService;
use Illuminate\Foundation\Http\FormRequest;

class ItemImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master-data.items.edit') ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'image' => ItemImageService::fileRules(),
            'caption' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ItemImageService::messages();
    }
}
