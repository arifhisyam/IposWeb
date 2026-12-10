<?php

namespace App\Services;

use App\Models\AssemblyComponent;
use App\Models\Item;
use App\Models\User;
use App\Support\DecimalHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Komposisi item rakitan: daftar komponen, satuan, dan qty.
 * Qty disimpan dua kali: sesuai satuan yang dipilih (qty) dan dalam satuan dasar komponen (base_qty).
 * Panggil sync() di dalam DB::transaction milik pemanggil (ItemService).
 *
 * Aturan:
 *  - hanya item bertipe Rakitan yang punya komponen, minimal satu;
 *  - komponen berupa Barang atau Rakitan lain (bertingkat), bukan Jasa atau Non Inventory;
 *  - satu komponen hanya boleh muncul sekali, dan satuannya harus satuan milik komponen itu;
 *  - komponen ber-serial harus punya qty satuan dasar bilangan bulat (satu serial per unit);
 *  - komposisi melingkar ditolak, baik langsung (A memuat A) maupun lewat rakitan lain (A -> B -> A).
 */
class AssemblyCompositionService
{
    public const MAX_ROWS = 50;

    /**
     * Batas kolom decimal(18,4).
     */
    private const MAX_BASE_QTY = '99999999999999.9999';

    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * Ganti seluruh komposisi item. Baris tiap komponen: component_item_id, unit_id, qty.
     * Untuk item yang bukan rakitan, hanya daftar kosong yang diterima (dan komposisi lama dihapus).
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function sync(Item $item, array $rows, ?User $actor = null): void
    {
        $existing = $this->load($item, lock: true);
        $before = $this->snapshot($existing);

        $incoming = $this->normalize($item, array_values($rows), $existing);
        $this->assertNotCircular($item, $incoming);
        $this->apply($item, $existing, $incoming);

        $after = $this->snapshot($this->load($item, lock: false));

        if ($before != $after) {
            $this->auditLog->record(
                action: 'item.components.update',
                auditable: $item,
                summary: "Mengubah komposisi rakitan {$item->code} ({$item->name})",
                oldValues: $before,
                newValues: $after,
                actor: $actor,
            );
        }
    }

    /**
     * Baris komposisi untuk form ubah item, lengkap dengan data komponen dan satuannya.
     *
     * @return list<array<string, mixed>>
     */
    public function formRows(Item $item): array
    {
        return $item->assemblyComponents()
            ->with(['componentItem.itemUnits.unit'])
            ->get()
            ->map(fn (AssemblyComponent $row): array => [
                'component_item_id' => $row->component_item_id,
                'unit_id' => $row->component_unit_id,
                'qty' => (string) $row->qty,
                'item' => $this->present($row->componentItem),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Item $component): array
    {
        return [
            'id' => $component->id,
            'code' => $component->code,
            'name' => $component->name,
            'item_type' => $component->item_type,
            'uses_serial' => $component->uses_serial,
            'base_unit_id' => $component->base_unit_id,
            'units' => $component->itemUnits
                ->sortBy([['is_base', 'desc'], ['conversion_factor', 'asc']])
                ->map(fn ($u): array => [
                    'unit_id' => $u->unit_id,
                    'code' => $u->unit?->code,
                    'name' => $u->unit?->name,
                    'conversion_factor' => (string) $u->conversion_factor,
                    'is_base' => $u->is_base,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return Collection<int, AssemblyComponent> dikunci dengan component_item_id
     */
    private function load(Item $item, bool $lock): Collection
    {
        $query = AssemblyComponent::query()
            ->with(['componentItem', 'componentUnit'])
            ->where('assembly_item_id', $item->id)
            ->orderBy('sort_order');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->keyBy('component_item_id');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  Collection<int, AssemblyComponent>  $existing
     * @return array<int, array<string, mixed>> dikunci dengan component_item_id
     */
    private function normalize(Item $item, array $rows, Collection $existing): array
    {
        if ($item->item_type !== Item::TYPE_ASSEMBLY) {
            if ($rows !== []) {
                $this->fail('components', 'Komponen hanya untuk item bertipe Rakitan.');
            }

            return [];
        }

        if ($rows === []) {
            $this->fail('components', 'Item rakitan harus punya minimal satu komponen.');
        }

        if (count($rows) > self::MAX_ROWS) {
            $this->fail('components', 'Komponen maksimal '.self::MAX_ROWS.' baris.');
        }

        $ids = array_values(array_filter(array_map(fn (array $row): int => (int) ($row['component_item_id'] ?? 0), $rows)));
        $components = Item::query()->with('itemUnits')->whereIn('id', $ids)->get()->keyBy('id');
        $out = [];

        foreach ($rows as $i => $row) {
            $key = "components.{$i}";
            $id = (int) ($row['component_item_id'] ?? 0);

            if ($id <= 0) {
                $this->fail("{$key}.component_item_id", 'Item komponen wajib dipilih.');
            }

            if ($id === (int) $item->id) {
                $this->fail("{$key}.component_item_id", 'Item rakitan tidak boleh menjadi komponen dirinya sendiri.');
            }

            if (isset($out[$id])) {
                $this->fail("{$key}.component_item_id", 'Komponen tidak boleh dipakai dua kali pada rakitan yang sama.');
            }

            $component = $components->get($id);

            if ($component === null) {
                $this->fail("{$key}.component_item_id", 'Item komponen tidak ditemukan.');
            }

            if (! $component->isStockable()) {
                $this->fail("{$key}.component_item_id", "Item {$component->code} adalah jasa atau non inventory dan tidak bisa menjadi komponen.");
            }

            if (! $component->is_active && ! $existing->has($id)) {
                $this->fail("{$key}.component_item_id", "Item {$component->code} nonaktif dan tidak bisa ditambahkan sebagai komponen.");
            }

            $unitId = (int) ($row['unit_id'] ?? 0);
            $itemUnit = $component->itemUnits->firstWhere('unit_id', $unitId);

            if ($itemUnit === null) {
                $this->fail("{$key}.unit_id", "Satuan tidak dikenal oleh item {$component->code}.");
            }

            $qty = DecimalHelper::normalize($row['qty'] ?? 0);

            if (DecimalHelper::compare($qty, '0') <= 0) {
                $this->fail("{$key}.qty", 'Qty komponen harus lebih dari 0.');
            }

            // Hitung dengan 8 desimal lalu pastikan hasilnya muat persis di 4 desimal.
            $exact = bcmul($qty, DecimalHelper::normalize((string) $itemUnit->conversion_factor), 8);
            $base = bcadd($exact, '0', 4);

            if (bccomp($exact, $base, 8) !== 0) {
                $this->fail("{$key}.qty", 'Hasil konversi ke satuan dasar punya lebih dari 4 desimal. Ubah qty atau satuannya.');
            }

            if (DecimalHelper::compare($base, '0') <= 0 || DecimalHelper::compare($base, self::MAX_BASE_QTY) > 0) {
                $this->fail("{$key}.qty", 'Qty dalam satuan dasar harus lebih dari 0 dan tidak melewati batas.');
            }

            if ($component->uses_serial && ! str_ends_with($base, '.0000')) {
                $this->fail("{$key}.qty", "Item {$component->code} memakai nomor serial, qty dalam satuan dasar harus bilangan bulat.");
            }

            $out[$id] = [
                'index' => $i,
                'code' => $component->code,
                'component_unit_id' => $unitId,
                'qty' => $qty,
                'base_qty' => $base,
                'sort_order' => $i,
            ];
        }

        return $out;
    }

    /**
     * Telusuri komponen setiap baris sampai ke dasar. Jika item rakitan ini ketemu di tengah jalan,
     * komposisinya melingkar. Baris komponen yang dibaca dikunci agar dua pengubahan bersamaan
     * tidak bisa menyusun lingkaran (A memuat B di satu sisi, B memuat A di sisi lain).
     *
     * @param  array<int, array<string, mixed>>  $incoming
     */
    private function assertNotCircular(Item $item, array $incoming): void
    {
        foreach ($incoming as $componentId => $row) {
            $frontier = [(int) $componentId];
            $seen = [];

            while ($frontier !== []) {
                if (in_array((int) $item->id, $frontier, true)) {
                    $this->fail(
                        "components.{$row['index']}.component_item_id",
                        "Komposisi melingkar: item {$row['code']} sudah memuat {$item->code} sebagai komponen (langsung atau lewat rakitan lain).",
                    );
                }

                foreach ($frontier as $id) {
                    $seen[$id] = true;
                }

                $frontier = AssemblyComponent::query()
                    ->whereIn('assembly_item_id', $frontier)
                    ->lockForUpdate()
                    ->pluck('component_item_id')
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->reject(fn (int $id): bool => isset($seen[$id]))
                    ->values()
                    ->all();
            }
        }
    }

    /**
     * @param  Collection<int, AssemblyComponent>  $existing
     * @param  array<int, array<string, mixed>>  $incoming
     */
    private function apply(Item $item, Collection $existing, array $incoming): void
    {
        foreach ($existing as $id => $row) {
            if (! isset($incoming[$id])) {
                $row->delete();
            }
        }

        foreach ($incoming as $id => $row) {
            $attributes = Arr::only($row, ['component_unit_id', 'qty', 'base_qty', 'sort_order']);

            if ($existing->has($id)) {
                $existing->get($id)->update($attributes);
            } else {
                $item->assemblyComponents()->create(['component_item_id' => $id] + $attributes);
            }
        }
    }

    /**
     * @param  Collection<int, AssemblyComponent>  $rows
     * @return array<string, array<string, mixed>>
     */
    private function snapshot(Collection $rows): array
    {
        return $rows
            ->mapWithKeys(fn (AssemblyComponent $row): array => [
                ($row->componentItem?->code ?? "#{$row->component_item_id}") => [
                    'qty' => (string) $row->qty,
                    'unit' => $row->componentUnit?->code,
                ],
            ])
            ->sortKeys()
            ->all();
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
