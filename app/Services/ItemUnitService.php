<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\User;
use App\Support\DecimalHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Satuan dan konversi item. Faktor konversi = jumlah satuan dasar per 1 satuan ini.
 * Panggil sync() di dalam DB::transaction milik pemanggil (ItemService).
 */
class ItemUnitService
{
    private const BARCODE_PATTERN = '/^[A-Za-z0-9._\-\/]+$/';

    public function __construct(
        private readonly ItemUsageService $usage,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function sync(Item $item, array $rows, ?User $actor = null): void
    {
        $existing = ItemUnit::query()
            ->with('unit')
            ->where('item_id', $item->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('unit_id');

        $before = $this->snapshot($existing);
        $incoming = $this->normalize($item, $rows, $existing);

        $this->assertBarcodesFree($item, $incoming);
        $this->assertConversionAllowed($item, $existing, $incoming);
        $incoming = $this->resolveDefaults((int) $item->base_unit_id, $incoming);
        $this->apply($item, $existing, $incoming);

        $after = $this->snapshot(
            ItemUnit::query()->with('unit')->where('item_id', $item->id)->get()->keyBy('unit_id')
        );

        if ($before != $after) {
            $this->auditLog->record(
                action: 'item.units.update',
                auditable: $item,
                summary: "Mengubah satuan item {$item->code} ({$item->name})",
                oldValues: $before,
                newValues: $after,
                actor: $actor,
            );
        }
    }

    /**
     * Jumlah dalam satuan dasar = qty x faktor.
     */
    public function toBaseQty(Item $item, int $unitId, string|int $qty): string
    {
        return bcmul(DecimalHelper::normalize($qty), $this->factorOf($item, $unitId), 4);
    }

    /**
     * Jumlah dalam satuan tertentu = jumlah satuan dasar / faktor.
     */
    public function fromBaseQty(Item $item, int $unitId, string|int $baseQty): string
    {
        return bcdiv(DecimalHelper::normalize($baseQty), $this->factorOf($item, $unitId), 4);
    }

    public function convert(Item $item, int $fromUnitId, int $toUnitId, string|int $qty): string
    {
        return $this->fromBaseQty($item, $toUnitId, $this->toBaseQty($item, $fromUnitId, $qty));
    }

    private function factorOf(Item $item, int $unitId): string
    {
        $factor = ItemUnit::query()
            ->where('item_id', $item->id)
            ->where('unit_id', $unitId)
            ->value('conversion_factor');

        if ($factor === null) {
            throw new InvalidArgumentException("Item {$item->code} tidak punya satuan dengan id {$unitId}.");
        }

        return DecimalHelper::normalize((string) $factor);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  Collection<int, ItemUnit>  $existing
     * @return array<int, array<string, mixed>> dikunci dengan unit_id
     */
    private function normalize(Item $item, array $rows, Collection $existing): array
    {
        $baseId = (int) $item->base_unit_id;
        $out = [];

        foreach (array_values($rows) as $i => $row) {
            $unitId = (int) ($row['unit_id'] ?? 0);

            if ($unitId <= 0) {
                $this->fail("units.{$i}.unit_id", 'Satuan wajib dipilih.');
            }

            if (isset($out[$unitId])) {
                $this->fail("units.{$i}.unit_id", 'Satuan tidak boleh dipakai dua kali pada item yang sama.');
            }

            $isBase = $unitId === $baseId;
            $factor = $isBase ? '1.0000' : DecimalHelper::normalize($row['conversion_factor'] ?? 0);

            if (DecimalHelper::compare($factor, '0') <= 0) {
                $this->fail("units.{$i}.conversion_factor", 'Faktor konversi harus lebih dari 0.');
            }

            $barcode = $this->clean($row['barcode'] ?? null);

            if ($barcode !== null && (strlen($barcode) > 80 || preg_match(self::BARCODE_PATTERN, $barcode) !== 1)) {
                $this->fail("units.{$i}.barcode", 'Barcode hanya boleh huruf, angka, titik, garis bawah, strip, atau garis miring (maksimal 80 karakter).');
            }

            $sku = $this->clean($row['sku'] ?? null);

            if ($sku !== null && mb_strlen($sku) > 80) {
                $this->fail("units.{$i}.sku", 'SKU maksimal 80 karakter.');
            }

            $out[$unitId] = [
                'index' => $i,
                'unit_id' => $unitId,
                'conversion_factor' => $factor,
                'barcode' => $barcode,
                'sku' => $sku,
                'is_base' => $isBase,
                'is_default_purchase' => (bool) ($row['is_default_purchase'] ?? false),
                'is_default_sale' => (bool) ($row['is_default_sale'] ?? false),
            ];
        }

        if (! isset($out[$baseId])) {
            // Satuan dasar tidak ikut dikirim: pertahankan barcode dan SKU lama, atau buat baru.
            $current = $existing->get($baseId);

            $out[$baseId] = [
                'index' => null,
                'unit_id' => $baseId,
                'conversion_factor' => '1.0000',
                'barcode' => $current?->barcode,
                'sku' => $current?->sku,
                'is_base' => true,
                'is_default_purchase' => false,
                'is_default_sale' => false,
            ];
        }

        if (! $item->isStockable() && count($out) > 1) {
            $this->fail('units', 'Jasa dan non inventory hanya boleh memakai satuan dasar.');
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $incoming
     */
    private function assertBarcodesFree(Item $item, array $incoming): void
    {
        $seen = [];

        foreach ($incoming as $row) {
            if ($row['barcode'] === null) {
                continue;
            }

            $barcode = (string) $row['barcode'];
            $key = mb_strtolower($barcode);

            if (isset($seen[$key])) {
                $this->fail($this->field($row, 'barcode'), 'Barcode yang sama dipakai dua satuan pada item ini.');
            }

            $seen[$key] = true;

            $clash = ItemUnit::query()
                ->join('items', 'items.id', '=', 'item_units.item_id')
                ->where('item_units.item_id', '!=', $item->id)
                ->whereRaw('LOWER(item_units.barcode) = ?', [$key])
                ->value('items.code');

            if ($clash !== null) {
                $this->fail($this->field($row, 'barcode'), "Barcode {$barcode} sudah dipakai item {$clash}.");
            }
        }
    }

    /**
     * @param  Collection<int, ItemUnit>  $existing
     * @param  array<int, array<string, mixed>>  $incoming
     */
    private function assertConversionAllowed(Item $item, Collection $existing, array $incoming): void
    {
        if ($existing->isEmpty() || ! $this->usage->hasMutation($item)) {
            return;
        }

        foreach ($existing as $unitId => $row) {
            if ($row->is_base) {
                continue;
            }

            $name = $row->unit?->name ?? "#{$unitId}";

            if (! isset($incoming[$unitId])) {
                $this->fail('units', "Satuan {$name} tidak bisa dihapus karena item sudah punya mutasi.");
            }

            if (DecimalHelper::compare((string) $row->conversion_factor, (string) $incoming[$unitId]['conversion_factor']) !== 0) {
                $this->fail(
                    $this->field($incoming[$unitId], 'conversion_factor'),
                    "Konversi satuan {$name} terkunci karena item sudah punya mutasi.",
                );
            }
        }
    }

    /**
     * Tepat satu default pembelian dan satu default penjualan. Bila kosong, pakai satuan dasar.
     *
     * @param  array<int, array<string, mixed>>  $incoming
     * @return array<int, array<string, mixed>>
     */
    private function resolveDefaults(int $baseId, array $incoming): array
    {
        $labels = [
            'is_default_purchase' => 'pembelian',
            'is_default_sale' => 'penjualan',
        ];

        foreach ($labels as $flag => $label) {
            $flagged = array_filter($incoming, fn (array $row): bool => (bool) $row[$flag]);

            if (count($flagged) > 1) {
                $this->fail('units', "Hanya satu satuan yang boleh menjadi default {$label}.");
            }

            if ($flagged === []) {
                $incoming[$baseId][$flag] = true;
            }
        }

        return $incoming;
    }

    /**
     * @param  Collection<int, ItemUnit>  $existing
     * @param  array<int, array<string, mixed>>  $incoming
     */
    private function apply(Item $item, Collection $existing, array $incoming): void
    {
        // Kosongkan dulu barcode yang berubah atau dihapus supaya tukar barcode antar satuan tidak bentrok di unique index.
        foreach ($existing as $unitId => $row) {
            $changed = ! isset($incoming[$unitId]) || $row->barcode !== $incoming[$unitId]['barcode'];

            if ($changed && $row->barcode !== null) {
                $row->update(['barcode' => null]);
            }
        }

        foreach ($existing as $unitId => $row) {
            if (! isset($incoming[$unitId]) && ! $row->is_base) {
                $row->delete();
            }
        }

        foreach ($incoming as $unitId => $row) {
            $attributes = Arr::except($row, ['index']);

            if ($existing->has($unitId)) {
                $existing->get($unitId)->update($attributes);
            } else {
                $item->itemUnits()->create($attributes);
            }
        }
    }

    /**
     * @param  Collection<int, ItemUnit>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function snapshot(Collection $rows): array
    {
        return $rows
            ->map(fn (ItemUnit $row): array => [
                'unit' => $row->unit?->code,
                'conversion_factor' => (string) $row->conversion_factor,
                'barcode' => $row->barcode,
                'sku' => $row->sku,
                'is_base' => (bool) $row->is_base,
                'is_default_purchase' => (bool) $row->is_default_purchase,
                'is_default_sale' => (bool) $row->is_default_sale,
            ])
            ->sortKeys()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function field(array $row, string $column): string
    {
        return $row['index'] === null ? 'units' : "units.{$row['index']}.{$column}";
    }

    private function clean(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
