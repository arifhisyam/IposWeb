<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;

/**
 * Query daftar item beserta filternya.
 */
class ItemListService
{
    public const FILTERS = ['search', 'type', 'category_id', 'status', 'low_stock', 'sort', 'dir'];

    /**
     * @param  array<string, mixed>  $f
     */
    public function query(array $f): Builder
    {
        $sort = in_array($f['sort'] ?? '', ['code', 'name'], true) ? $f['sort'] : 'code';
        $dir = ($f['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $search = trim((string) ($f['search'] ?? ''));

        return Item::query()
            ->with([
                'category:id,name',
                'baseUnit:id,code,name',
                'itemUnits' => fn ($q) => $q->where('is_base', true),
                'images' => fn ($q) => $q->where('is_primary', true),
            ])
            ->withSum('stockBalances as stock_qty', 'qty_on_hand')
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhereHas('itemUnits', fn (Builder $u) => $u->where('barcode', 'like', "%{$search}%"))))
            ->when(
                in_array($f['type'] ?? '', Item::TYPES, true),
                fn (Builder $q) => $q->where('item_type', $f['type'])
            )
            ->when($f['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', (int) $id))
            ->when(($f['status'] ?? '') === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when(($f['status'] ?? '') === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->when(! empty($f['low_stock']), fn (Builder $q) => $q
                ->whereIn('item_type', [Item::TYPE_GOODS, Item::TYPE_ASSEMBLY])
                ->where('min_stock', '>', 0)
                ->whereRaw('coalesce((select sum(qty_on_hand) from stock_balances where stock_balances.item_id = items.id), 0) < items.min_stock'))
            ->orderBy($sort, $dir);
    }
}
