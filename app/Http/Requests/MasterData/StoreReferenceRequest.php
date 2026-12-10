<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Validation\Rule;

class StoreReferenceRequest extends ReferenceRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master-data.references.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[A-Z0-9._-]+$/',
                Rule::unique($this->type()->table(), 'code'),
            ],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->fieldRules(),
        ];
    }
}
