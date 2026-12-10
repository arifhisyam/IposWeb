<?php

namespace App\Http\Requests;

use App\Models\Item;
use App\Services\ItemBulkPriceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk pratinjau (GET) dan terapkan (POST). Pada POST tanda tangan pratinjau wajib ada.
 * Aturan nilai per operasi (rentang, desimal) dijaga di ItemBulkPriceService.
 */
class ItemBulkPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master-data.items.bulk-price') ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'price_mode' => ['nullable', Rule::in(Item::PRICE_MODES)],
            'status' => ['nullable', Rule::in(ItemBulkPriceService::STATUSES)],
            'level' => ['nullable', 'integer', 'between:1,5'],
            'operation' => ['required', Rule::in(ItemBulkPriceService::OPERATIONS)],
            'value' => ['required', 'string', 'max:30'],
            'rounding' => ['nullable', Rule::in(ItemBulkPriceService::ROUNDINGS)],
            'signature' => [Rule::requiredIf(fn (): bool => $this->isMethod('post')), 'nullable', 'string', 'size:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation.required' => 'Pilih operasi harga.',
            'operation.in' => 'Operasi harga tidak valid.',
            'value.required' => 'Nilai wajib diisi.',
            'rounding.in' => 'Pembulatan harus 1, 100, 500, atau 1.000.',
            'signature.required' => 'Buat pratinjau dulu sebelum menerapkan.',
            'signature.size' => 'Pratinjau tidak valid. Buat pratinjau ulang.',
            'category_id.exists' => 'Jenis tidak ditemukan.',
            'supplier_id.exists' => 'Supplier tidak ditemukan.',
        ];
    }
}
