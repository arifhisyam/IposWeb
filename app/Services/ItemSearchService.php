<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemUnit;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pencarian item untuk layar transaksi: kode, nama, dan barcode.
 * Hasil sengaja tidak memuat HPP atau harga beli.
 */
class ItemSearchService
{
    public const DEFAULT_LIMIT = 20;

    /**
     * @param  'sale'|'purchase'|null  $purpose
     * @return list<array<string, mixed>>
     */
    public function search(string $term, ?string $purpose = null, int $limit = self::DEFAULT_LIMIT): array
    {
        $term = trim($term);

        if ($term === '') {
            return [];
        }

        // "!" dipakai sebagai karakter escape supaya % dan _ dicari apa adanya (MySQL dan SQLite).
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $contains = "%{$escaped}%";
        $prefix = "{$escaped}%";

        $items = Item::query()
            ->with([
                'itemUnits' => fn ($q) => $q->with('unit')->orderByDesc('is_base')->orderBy('conversion_factor'),
                'images' => fn ($q) => $q->where('is_primary', true),
            ])
            ->where('is_active', true)
            ->when($purpose === 'sale', fn (Builder $q) => $q->where('is_for_sale', true))
            ->when($purpose === 'purchase', fn (Builder $q) => $q->where('is_for_purchase', true))
            ->where(fn (Builder $w) => $w
                ->whereRaw("items.code like ? escape '!'", [$contains])
                ->orWhereRaw("items.name like ? escape '!'", [$contains])
                ->orWhereHas('itemUnits', fn (Builder $u) => $u->whereRaw("barcode like ? escape '!'", [$prefix])))
            // Urutan: barcode persis, kode persis, awalan kode, lainnya.
            ->orderByRaw(
                'case
                    when exists (select 1 from item_units iu where iu.item_id = items.id and iu.barcode = ?) then 0
                    when lower(items.code) = ? then 1
                    when items.code like ? escape \'!\' then 2
                    else 3
                end',
                [$term, mb_strtolower($term), $prefix],
            )
            ->orderBy('name')
            ->limit(max(1, min($limit, 50)))
            ->get();

        return $items->map(fn (Item $item): array => $this->present($item, $term))->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Item $item, string $term): array
    {
        $matched = $item->itemUnits->first(
            fn (ItemUnit $u): bool => $u->barcode !== null && strcasecmp($u->barcode, $term) === 0
        );

        return [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'item_type' => $item->item_type,
            'uses_serial' => $item->uses_serial,
            'base_unit_id' => $item->base_unit_id,
            // Terisi bila kata kunci sama persis dengan barcode, supaya satuannya langsung terpilih.
            'matched_unit_id' => $matched?->unit_id,
            'thumbnail_url' => $item->images->first()?->thumbnail_url,
            'units' => $item->itemUnits->map(fn (ItemUnit $u): array => [
                'unit_id' => $u->unit_id,
                'code' => $u->unit?->code,
                'name' => $u->unit?->name,
                'conversion_factor' => (string) $u->conversion_factor,
                'barcode' => $u->barcode,
                'is_base' => $u->is_base,
                'is_default_purchase' => $u->is_default_purchase,
                'is_default_sale' => $u->is_default_sale,
            ])->values()->all(),
        ];
    }
}
