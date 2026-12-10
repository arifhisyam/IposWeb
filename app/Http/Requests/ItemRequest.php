<?php

namespace App\Http\Requests;

use App\Models\Item;
use App\Services\AssemblyCompositionService;
use App\Services\ItemPriceService;
use App\Services\PriceService;
use App\Support\DiscountChain;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editing = $this->route('item') !== null;

        return $this->user()?->hasPermission(
            $editing ? 'master-data.items.edit' : 'master-data.items.create'
        ) ?? false;
    }

    /**
     * @return list<mixed>
     */
    public static function codeRules(): array
    {
        return ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:items,code'];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function baseRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'item_type' => ['required', Rule::in(Item::TYPES)],
            'assembly_mode' => ['nullable', Rule::in(Item::ASSEMBLY_MODES), 'required_if:item_type,'.Item::TYPE_ASSEMBLY],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'base_unit_id' => ['required', 'integer', 'exists:units,id'],
            'default_supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'rack_location' => ['nullable', 'string', 'max:60'],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'max_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'uses_serial' => ['sometimes', 'boolean'],
            'allow_negative_stock' => ['sometimes', 'boolean'],
            'is_for_sale' => ['sometimes', 'boolean'],
            'is_for_purchase' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + self::unitRules() + self::pricingRules() + self::componentRules();
    }

    /**
     * Harga jual dan diskon bertingkat. Aturan per mode (satuan dasar, duplikat rentang) dicek di ItemPriceService.
     *
     * @return array<string, list<mixed>>
     */
    public static function pricingRules(): array
    {
        return [
            'price_mode' => ['sometimes', 'required', Rule::in(Item::PRICE_MODES)],
            'prices' => ['sometimes', 'array', 'max:'.ItemPriceService::MAX_ROWS],
            'prices.*.unit_id' => ['required', 'integer', 'exists:units,id'],
            'prices.*.price_level' => ['nullable', 'integer', 'min:'.PriceService::LEVEL_MIN, 'max:'.PriceService::LEVEL_MAX],
            'prices.*.min_qty' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'prices.*.sale_price' => ['required', 'numeric', 'min:0', 'max:9999999999999999', 'decimal:0,2'],
            'discount_chain' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, Closure $fail): void {
                    try {
                        DiscountChain::parse((string) $value);
                    } catch (InvalidArgumentException $e) {
                        $fail($e->getMessage());
                    }
                },
            ],
        ];
    }

    /**
     * Baris satuan dan konversi. Aturan yang butuh data (barcode dipakai item lain, konversi terkunci)
     * dicek di ItemUnitService.
     *
     * @return array<string, list<mixed>>
     */
    public static function unitRules(): array
    {
        return [
            'units' => ['sometimes', 'array', 'max:10'],
            'units.*.unit_id' => ['required', 'integer', 'exists:units,id', 'distinct'],
            'units.*.conversion_factor' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'units.*.barcode' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._\-\/]+$/', 'distinct:ignore_case'],
            'units.*.sku' => ['nullable', 'string', 'max:80'],
            'units.*.is_default_purchase' => ['sometimes', 'boolean'],
            'units.*.is_default_sale' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Komposisi item rakitan. Aturan yang butuh data (tipe item, satuan milik komponen, komposisi melingkar,
     * qty bulat untuk komponen ber-serial) dicek di AssemblyCompositionService.
     *
     * @return array<string, list<mixed>>
     */
    public static function componentRules(): array
    {
        return [
            'components' => ['sometimes', 'array', 'max:'.AssemblyCompositionService::MAX_ROWS],
            'components.*.component_item_id' => ['required', 'integer', 'exists:items,id', 'distinct'],
            'components.*.unit_id' => ['required', 'integer', 'exists:units,id'],
            'components.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999999', 'decimal:0,4'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editing = $this->route('item') !== null;

        return [
            'code' => $editing ? ['prohibited'] : self::codeRules(),
            'is_active' => ['sometimes', 'boolean'],
        ] + self::baseRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode sudah dipakai.',
            'code.prohibited' => 'Kode tidak bisa diubah.',
            'code.regex' => 'Kode hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.',
            'assembly_mode.required_if' => 'Mode rakitan wajib dipilih untuk item rakitan.',
            'units.*.unit_id.distinct' => 'Satuan tidak boleh dipakai dua kali pada item yang sama.',
            'units.*.conversion_factor.gt' => 'Faktor konversi harus lebih dari 0.',
            'units.*.barcode.regex' => 'Barcode hanya boleh huruf, angka, titik, garis bawah, strip, atau garis miring.',
            'units.*.barcode.distinct' => 'Barcode yang sama dipakai dua satuan pada item ini.',
            'prices.*.min_qty.gt' => 'Qty minimum harus lebih dari 0.',
            'prices.*.sale_price.decimal' => 'Harga jual maksimal 2 desimal.',
            'components.*.component_item_id.distinct' => 'Komponen tidak boleh dipakai dua kali pada rakitan yang sama.',
            'components.*.qty.gt' => 'Qty komponen harus lebih dari 0.',
            'components.*.qty.decimal' => 'Qty komponen maksimal 4 desimal.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama item',
            'item_type' => 'tipe item',
            'assembly_mode' => 'mode rakitan',
            'category_id' => 'jenis',
            'base_unit_id' => 'satuan dasar',
            'default_supplier_id' => 'supplier utama',
            'brand' => 'merek',
            'rack_location' => 'lokasi rak',
            'min_stock' => 'stok minimum',
            'max_stock' => 'stok maksimum',
            'notes' => 'catatan',
            'units.*.unit_id' => 'satuan',
            'units.*.conversion_factor' => 'faktor konversi',
            'units.*.barcode' => 'barcode',
            'units.*.sku' => 'SKU',
            'price_mode' => 'mode harga',
            'prices' => 'harga jual',
            'prices.*.unit_id' => 'satuan harga',
            'prices.*.price_level' => 'level harga',
            'prices.*.min_qty' => 'qty minimum',
            'prices.*.sale_price' => 'harga jual',
            'discount_chain' => 'diskon bertingkat',
            'components' => 'komponen',
            'components.*.component_item_id' => 'item komponen',
            'components.*.unit_id' => 'satuan komponen',
            'components.*.qty' => 'qty komponen',
        ];
    }
}
