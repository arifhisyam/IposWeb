<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemDiscount;
use App\Models\ItemPrice;
use App\Models\ItemUnit;
use App\Models\User;
use App\Support\DecimalHelper;
use App\Support\DiscountChain;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Menyimpan harga jual dan diskon bertingkat dari form item.
 * Panggil di dalam DB::transaction milik pemanggil (ItemService), setelah satuan disinkronkan.
 *
 * Baris harga dari form memakai unit_id (bukan item_unit_id) supaya satuan baru langsung bisa diberi harga.
 * Bentuk baris per mode:
 * - single         : satu baris untuk satuan dasar.
 * - unit           : satu baris per satuan.
 * - customer_level : satu baris per satuan + level (1-5).
 * - qty_tier       : baris per satuan + level + qty minimum. Qty maksimum = qty minimum rentang berikutnya - 1.
 */
class ItemPriceService
{
    public const MAX_ROWS = 100;

    public const DISCOUNT_NAME = 'Diskon item';

    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * Ganti seluruh baris harga item sesuai mode.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function sync(Item $item, string $mode, array $rows, ?User $actor = null): void
    {
        if (! in_array($mode, Item::PRICE_MODES, true)) {
            $this->fail('price_mode', 'Mode harga tidak valid.');
        }

        if (count($rows) > self::MAX_ROWS) {
            $this->fail('prices', 'Baris harga paling banyak '.self::MAX_ROWS.'.');
        }

        $units = ItemUnit::query()->where('item_id', $item->id)->get()->keyBy('unit_id');
        $incoming = $this->normalize($item, $mode, array_values($rows), $units);

        $current = ItemPrice::query()->where('item_id', $item->id)->lockForUpdate()->get();
        $before = $this->snapshot($current, $units);

        ItemPrice::query()->where('item_id', $item->id)->delete();

        foreach ($incoming as $row) {
            ItemPrice::create($row + ['item_id' => $item->id, 'is_active' => true]);
        }

        $after = $this->snapshot(ItemPrice::query()->where('item_id', $item->id)->get(), $units);

        if ($before !== $after) {
            $this->auditLog->record(
                action: 'item.prices.update',
                auditable: $item,
                summary: "Mengubah harga jual item {$item->code} ({$item->name})",
                // Perubahan price_mode sendiri sudah tercatat di audit item.
                oldValues: ['prices' => $before],
                newValues: ['prices' => $after],
                actor: $actor,
            );
        }
    }

    /**
     * Simpan diskon bertingkat umum item (tanpa satuan, grup, dan periode). Null atau kosong menghapusnya.
     */
    public function syncDiscount(Item $item, ?string $chain, ?User $actor = null): void
    {
        try {
            $chain = DiscountChain::normalize($chain);
        } catch (InvalidArgumentException $e) {
            $this->fail('discount_chain', $e->getMessage());
        }

        $row = $this->generalDiscountQuery($item)->lockForUpdate()->first();
        $before = $row?->is_active ? $row->discount_chain : null;

        if ($chain === null) {
            $row?->delete();
        } elseif ($row === null) {
            ItemDiscount::create([
                'item_id' => $item->id,
                'name' => self::DISCOUNT_NAME,
                'min_qty' => 1,
                'discount_chain' => $chain,
                'is_active' => true,
            ]);
        } else {
            $row->update(['discount_chain' => $chain, 'is_active' => true]);
        }

        if ($before !== $chain) {
            $this->auditLog->record(
                action: 'item.discount.update',
                auditable: $item,
                summary: "Mengubah diskon item {$item->code} ({$item->name})",
                oldValues: ['discount_chain' => $before],
                newValues: ['discount_chain' => $chain],
                actor: $actor,
            );
        }
    }

    /**
     * Rantai diskon umum yang dikelola dari form item.
     */
    public function discountChainOf(Item $item): ?string
    {
        return $this->generalDiscountQuery($item)->where('is_active', true)->value('discount_chain');
    }

    /**
     * Baris harga untuk form item, memakai unit_id.
     *
     * @return list<array<string, mixed>>
     */
    public function formRows(Item $item): array
    {
        $unitIds = ItemUnit::query()->where('item_id', $item->id)->pluck('unit_id', 'id');
        $baseUnitId = (int) $item->base_unit_id;

        return ItemPrice::query()
            ->where('item_id', $item->id)
            ->where('is_active', true)
            ->orderBy('item_unit_id')
            ->orderBy('min_qty')
            ->orderBy('price_level')
            ->get()
            ->map(fn (ItemPrice $row): array => [
                'unit_id' => (int) ($row->item_unit_id === null ? $baseUnitId : $unitIds[$row->item_unit_id]),
                'price_level' => $row->price_level,
                'min_qty' => (string) $row->min_qty,
                'sale_price' => (string) $row->sale_price,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  Collection<int, ItemUnit>  $units  dikunci dengan unit_id
     * @return list<array<string, mixed>>
     */
    private function normalize(Item $item, string $mode, array $rows, Collection $units): array
    {
        $baseUnitId = (int) $item->base_unit_id;
        $out = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            $unitId = (int) ($row['unit_id'] ?? 0);

            if (! $units->has($unitId)) {
                $this->fail("prices.{$i}.unit_id", 'Satuan harga belum ada di daftar satuan item.');
            }

            if ($mode === Item::PRICE_SINGLE && $unitId !== $baseUnitId) {
                $this->fail("prices.{$i}.unit_id", 'Mode satu harga hanya memakai satuan dasar.');
            }

            $level = null;
            if (in_array($mode, [Item::PRICE_CUSTOMER_LEVEL, Item::PRICE_QTY_TIER], true)) {
                $level = (int) ($row['price_level'] ?? PriceService::LEVEL_MIN);

                if ($level < PriceService::LEVEL_MIN || $level > PriceService::LEVEL_MAX) {
                    $this->fail("prices.{$i}.price_level", 'Level harga harus 1 sampai 5.');
                }
            }

            $minQty = '1.0000';
            if ($mode === Item::PRICE_QTY_TIER) {
                $minQty = DecimalHelper::normalize($row['min_qty'] ?? null, 4);

                if (DecimalHelper::compare($minQty, '0') <= 0) {
                    $this->fail("prices.{$i}.min_qty", 'Qty minimum harus lebih dari 0.');
                }
            }

            $price = $this->price($row['sale_price'] ?? null, "prices.{$i}.sale_price");

            $key = $unitId.'|'.($level ?? '-').'|'.$minQty;
            if (isset($seen[$key])) {
                $this->fail("prices.{$i}.min_qty", $this->duplicateMessage($mode));
            }
            $seen[$key] = true;

            $out[] = [
                'item_unit_id' => $units->get($unitId)->id,
                'price_level' => $level,
                'min_qty' => $minQty,
                'sale_price' => $price,
            ];
        }

        return $out;
    }

    private function price(mixed $value, string $key): string
    {
        $text = trim((string) ($value ?? ''));

        if ($text === '' || preg_match('/^\d{1,16}(\.\d{1,2})?$/', $text) !== 1) {
            $this->fail($key, 'Harga jual harus angka 0 atau lebih, maksimal 2 desimal.');
        }

        return bcadd($text, '0', 2);
    }

    private function duplicateMessage(string $mode): string
    {
        return match ($mode) {
            Item::PRICE_QTY_TIER => 'Rentang qty yang sama dipakai dua kali untuk satuan dan level ini.',
            Item::PRICE_CUSTOMER_LEVEL => 'Harga untuk satuan dan level ini diisi dua kali.',
            Item::PRICE_UNIT => 'Harga untuk satuan ini diisi dua kali.',
            default => 'Mode satu harga hanya boleh berisi satu harga.',
        };
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<ItemDiscount>
     */
    private function generalDiscountQuery(Item $item)
    {
        return ItemDiscount::query()
            ->where('item_id', $item->id)
            ->whereNull('item_unit_id')
            ->whereNull('customer_group_id')
            ->whereNull('start_date')
            ->whereNull('end_date')
            ->orderByDesc('id');
    }

    /**
     * @param  Collection<int, ItemPrice>  $rows
     * @param  Collection<int, ItemUnit>  $units
     * @return list<string>
     */
    private function snapshot(Collection $rows, Collection $units): array
    {
        $codes = ItemUnit::query()
            ->with('unit:id,code')
            ->whereIn('id', $units->pluck('id'))
            ->get()
            ->mapWithKeys(fn (ItemUnit $u): array => [$u->id => $u->unit?->code]);

        return $rows
            ->map(fn (ItemPrice $row): string => sprintf(
                '%s L%s min %s = %s',
                $codes[$row->item_unit_id] ?? '-',
                $row->price_level ?? '-',
                DecimalHelper::normalize((string) $row->min_qty, 4),
                DecimalHelper::normalize((string) $row->sale_price, 2),
            ))
            ->sort()
            ->values()
            ->all();
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
