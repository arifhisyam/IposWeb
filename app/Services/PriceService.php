<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\ItemUnit;
use App\Support\DecimalHelper;
use App\Support\DiscountChain;
use App\Support\PriceQuote;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Menghitung harga jual satu baris: harga, diskon bertingkat, harga bersih, subtotal.
 *
 * Aturan:
 * - single         : harga satuan dasar x faktor konversi.
 * - unit           : harga satuan itu; bila kosong, harga dasar x faktor.
 * - customer_level : harga satuan + level pelanggan; bila kosong level 1; bila kosong, satuan dasar x faktor.
 * - qty_tier       : rentang qty per satuan dan level (min_qty terbesar yang <= qty). Bila satuan itu
 *                    tidak punya rentang, dipakai rentang satuan dasar dengan qty dasar, lalu x faktor.
 * Harga bersih per satuan dibulatkan ke rupiah hanya di langkah akhir.
 */
class PriceService
{
    public const LEVEL_MIN = 1;

    public const LEVEL_MAX = 5;

    public function quote(
        Item $item,
        ?ItemUnit $itemUnit,
        string|int $qty,
        ?Customer $customer = null,
        ?DateTimeInterface $date = null,
    ): PriceQuote {
        $qty = DecimalHelper::normalize($qty, 4);

        if (bccomp($qty, '0', 4) <= 0) {
            throw new InvalidArgumentException('Qty harus lebih dari 0.');
        }

        $units = $item->relationLoaded('itemUnits') ? $item->itemUnits : $item->itemUnits()->get();
        $base = $units->first(fn (ItemUnit $unit): bool => (bool) $unit->is_base);

        if ($base === null) {
            throw new InvalidArgumentException("Item {$item->name} belum punya satuan dasar.");
        }

        $unit = $itemUnit ?? $base;

        if ((int) $unit->item_id !== (int) $item->id) {
            throw new InvalidArgumentException('Satuan yang dipilih bukan milik item ini.');
        }

        $level = $this->levelFor($customer);
        [$gross, $source] = $this->grossPrice($item, $unit, $base, $qty, $level);

        $chain = $this->activeChain($item, $date);
        $exactNet = DiscountChain::apply($gross, $chain);

        $price = DecimalHelper::round($gross, 2);
        $netPrice = bcadd(DecimalHelper::round($exactNet, 0), '0', 2);

        $discountAmount = '0.00';
        if ($chain !== null) {
            $difference = bcsub($price, $netPrice, 2);
            $discountAmount = bccomp($difference, '0', 2) > 0 ? $difference : '0.00';
        }

        return new PriceQuote(
            itemId: (int) $item->id,
            itemUnitId: (int) $unit->id,
            qty: $qty,
            priceLevel: $level,
            price: $price,
            discountChain: $chain,
            discountPercent: $chain !== null ? DiscountChain::effectivePercent($chain) : '0.00',
            discountAmount: $discountAmount,
            netPrice: $netPrice,
            subtotal: DecimalHelper::round(bcmul($netPrice, $qty, 6), 2),
            source: $source,
        );
    }

    /**
     * Level harga dari grup pelanggan. Tanpa pelanggan atau grup: level 1.
     */
    public function levelFor(?Customer $customer): int
    {
        $level = (int) ($customer?->customerGroup?->price_level ?? self::LEVEL_MIN);

        return max(self::LEVEL_MIN, min(self::LEVEL_MAX, $level));
    }

    /**
     * Rantai diskon umum item yang berlaku pada tanggal tersebut (zona Asia/Jakarta).
     */
    public function activeChain(Item $item, ?DateTimeInterface $date = null): ?string
    {
        $today = Carbon::instance($date ?? now())->setTimezone('Asia/Jakarta')->toDateString();

        $chain = $item->discounts()
            ->where('is_active', true)
            ->whereNull('item_unit_id')
            ->whereNull('customer_group_id')
            ->whereNotNull('discount_chain')
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->latest('id')
            ->value('discount_chain');

        return DiscountChain::normalize($chain);
    }

    /**
     * @return array{0: string, 1: string} harga kotor per satuan (belum dibulatkan) dan sumbernya
     */
    private function grossPrice(Item $item, ItemUnit $unit, ItemUnit $base, string $qty, int $level): array
    {
        $rows = ($item->relationLoaded('prices') ? $item->prices : $item->prices()->get())
            ->filter(fn (ItemPrice $row): bool => (bool) $row->is_active)
            ->values();

        $mode = in_array($item->price_mode, Item::PRICE_MODES, true) ? $item->price_mode : Item::PRICE_SINGLE;
        $factor = DecimalHelper::normalize($unit->conversion_factor, 4);
        $baseQty = bcmul($qty, $factor, 4);
        $levels = array_values(array_unique([$level, self::LEVEL_MIN]));

        // Tiap langkah: [satuan yang dicari, level, qty pembanding (null = tanpa rentang), kalikan faktor?]
        $steps = match ($mode) {
            Item::PRICE_UNIT => [
                [$unit, self::LEVEL_MIN, null, false],
                [$base, self::LEVEL_MIN, null, true],
            ],
            Item::PRICE_CUSTOMER_LEVEL => array_merge(
                array_map(fn (int $lvl): array => [$unit, $lvl, null, false], $levels),
                array_map(fn (int $lvl): array => [$base, $lvl, null, true], $levels),
            ),
            Item::PRICE_QTY_TIER => array_merge(
                array_map(fn (int $lvl): array => [$unit, $lvl, $qty, false], $levels),
                array_map(fn (int $lvl): array => [$base, $lvl, $baseQty, true], $levels),
            ),
            default => [
                [$base, self::LEVEL_MIN, null, true],
            ],
        };

        foreach ($steps as [$lookupUnit, $lookupLevel, $lookupQty, $convert]) {
            $row = $this->find($rows, (int) $base->id, (int) $lookupUnit->id, $lookupLevel, $lookupQty);

            if ($row === null) {
                continue;
            }

            $salePrice = DecimalHelper::normalize($row->sale_price, 2);
            $gross = $convert ? bcmul($salePrice, $factor, 6) : bcadd($salePrice, '0', 6);
            // unit = harga langsung dari baris satuan itu, base = turunan satuan dasar x faktor.
            $scope = $convert ? 'base' : 'unit';

            return [$gross, "{$mode}:{$scope}:level{$lookupLevel}"];
        }

        return ['0', PriceQuote::SOURCE_NONE];
    }

    /**
     * Cari baris harga. Baris tanpa satuan dianggap satuan dasar, tanpa level dianggap level 1.
     * Dengan qty: ambil min_qty terbesar yang <= qty. Tanpa qty: ambil min_qty terkecil.
     *
     * @param  Collection<int, ItemPrice>  $rows
     */
    private function find(Collection $rows, int $baseUnitId, int $unitId, int $level, ?string $qty): ?ItemPrice
    {
        $matches = $rows->filter(
            fn (ItemPrice $row): bool => (int) ($row->item_unit_id ?? $baseUnitId) === $unitId
                && (int) ($row->price_level ?? self::LEVEL_MIN) === $level
        );

        if ($qty === null) {
            return $matches
                ->sort(fn (ItemPrice $a, ItemPrice $b): int => $this->compareMin($a, $b))
                ->first();
        }

        return $matches
            ->filter(fn (ItemPrice $row): bool => bccomp(DecimalHelper::normalize($row->min_qty, 4), $qty, 4) <= 0)
            ->sort(fn (ItemPrice $a, ItemPrice $b): int => $this->compareMin($b, $a))
            ->first();
    }

    private function compareMin(ItemPrice $a, ItemPrice $b): int
    {
        return bccomp(DecimalHelper::normalize($a->min_qty, 4), DecimalHelper::normalize($b->min_qty, 4), 4);
    }
}