<?php

namespace App\Http\Requests\MasterData;

class UpdateReferenceRequest extends ReferenceRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master-data.references.edit') ?? false;
    }

    /**
     * Kode dan status aktif tidak diubah lewat form ubah.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->fieldRules();
    }
}
