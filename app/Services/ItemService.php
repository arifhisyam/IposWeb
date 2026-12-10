<?php

namespace App\Services;

use App\Models\Item;
use App\Models\User;
use App\Support\DecimalHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItemService
{
    /**
     * Nilai bawaan saat item dibuat.
     *
     * @var array<string, mixed>
     */
    private const DEFAULTS = [
        'assembly_mode' => null,
        'category_id' => null,
        'default_supplier_id' => null,
        'brand' => null,
        'rack_location' => null,
        'min_stock' => 0,
        'max_stock' => 0,
        'uses_serial' => false,
        'allow_negative_stock' => false,
        'is_for_sale' => true,
        'is_for_purchase' => true,
        'price_mode' => Item::PRICE_SINGLE,
        'notes' => null,
        'is_active' => true,
    ];

    public function __construct(
        private readonly ItemCodeService $codes,
        private readonly MasterCodeService $retry,
        private readonly MasterAuditService $audit,
        private readonly ItemUsageService $usage,
        private readonly ItemUnitService $units,
        private readonly ItemImageService $images,
        private readonly ItemPriceService $prices,
        private readonly AssemblyCompositionService $composition,
    ) {}

    /**
     * Kunci "units" berisi baris satuan dan konversi (lihat ItemUnitService).
     * Kunci "prices" dan "discount_chain" berisi harga jual dan diskon bertingkat (lihat ItemPriceService).
     * Kunci "components" berisi komposisi item rakitan (lihat AssemblyCompositionService).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Item
    {
        $units = $this->unitRows($data);
        $pricing = $this->pricingInput($data);
        $components = $this->componentRows($data);
        $data = $this->normalize(array_merge(self::DEFAULTS, $data));
        $manual = filled($data['code'] ?? null);

        return $this->retry->withRetry(
            fn (): Item => DB::transaction(function () use ($data, $units, $pricing, $components, $actor, $manual): Item {
                $data['code'] = $manual
                    ? strtoupper((string) $data['code'])
                    : $this->codes->next($data['item_type']);

                $item = Item::create($data);

                // Satuan dasar selalu ada, faktor 1.
                $item->itemUnits()->create([
                    'unit_id' => $item->base_unit_id,
                    'conversion_factor' => '1.0000',
                    'is_base' => true,
                    'is_default_purchase' => true,
                    'is_default_sale' => true,
                ]);

                if ($units !== null) {
                    $this->units->sync($item, $units, $actor);
                }

                $this->applyPricing($item, $pricing, $actor);
                $this->applyComponents($item, $components, false, $actor);

                $item->refresh();
                $this->audit->created($item, $actor);

                return $item;
            }),
            $manual ? 1 : 3,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Item $item, array $data, ?User $actor = null): Item
    {
        $units = $this->unitRows($data);
        $pricing = $this->pricingInput($data);
        $components = $this->componentRows($data);

        return DB::transaction(function () use ($item, $data, $units, $pricing, $components, $actor): Item {
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);
            $old = $this->audit->snapshot($locked);
            $wasAssembly = $locked->item_type === Item::TYPE_ASSEMBLY;

            $current = Arr::only($locked->attributesToArray(), (new Item)->getFillable());
            $payload = $this->normalize(array_merge($current, Arr::except($data, ['code'])));
            unset($payload['code']);

            $baseChanged = (int) $payload['base_unit_id'] !== (int) $locked->base_unit_id;
            $this->assertChangeAllowed($locked, $payload, $baseChanged);

            $locked->update($payload);

            if ($baseChanged) {
                $locked->itemUnits()->where('is_base', true)->update(['unit_id' => $locked->base_unit_id]);
            }

            $locked->refresh();

            if ($units !== null) {
                $this->units->sync($locked, $units, $actor);
            }

            $this->applyPricing($locked, $pricing, $actor);
            $this->applyComponents($locked, $components, $wasAssembly, $actor);

            $this->audit->updated($locked, $old, $actor);

            return $locked;
        });
    }

    public function setActive(Item $item, bool $active, ?User $actor = null): Item
    {
        return DB::transaction(function () use ($item, $active, $actor): Item {
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);

            if ($locked->is_active !== $active) {
                $locked->update(['is_active' => $active]);
                $this->audit->activationChanged($locked, ! $active, $actor);
            }

            return $locked;
        });
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function bulkDeactivate(array $ids, ?User $actor = null): int
    {
        return DB::transaction(function () use ($ids, $actor): int {
            $rows = Item::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($rows as $item) {
                if ($item->is_active) {
                    $item->update(['is_active' => false]);
                    $this->audit->activationChanged($item, true, $actor);
                }
            }

            return $rows->count();
        });
    }

    public function delete(Item $item, ?User $actor = null): void
    {
        $paths = DB::transaction(function () use ($item, $actor): array {
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);

            if ($this->usage->isUsed($locked)) {
                throw ValidationException::withMessages([
                    'base' => "Item {$locked->name} sudah dipakai, hanya bisa dinonaktifkan.",
                ]);
            }

            $paths = $this->images->pathsFor($locked);
            $snapshot = $this->audit->snapshot($locked);
            $locked->delete();
            $this->audit->deleted($locked, $snapshot, $actor);

            return $paths;
        });

        // File gambar dihapus setelah transaksi database berhasil.
        $this->images->deleteFiles($paths);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>|null null bila baris satuan tidak dikirim
     */
    private function unitRows(array $data): ?array
    {
        return isset($data['units']) && is_array($data['units']) ? array_values($data['units']) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>|null null bila komposisi tidak dikirim
     */
    private function componentRows(array $data): ?array
    {
        return isset($data['components']) && is_array($data['components']) ? array_values($data['components']) : null;
    }

    /**
     * Komposisi hanya disentuh bila dikirim. Bila item berhenti menjadi rakitan, komposisinya dikosongkan.
     *
     * @param  list<array<string, mixed>>|null  $rows
     */
    private function applyComponents(Item $item, ?array $rows, bool $wasAssembly, ?User $actor): void
    {
        if ($rows !== null) {
            $this->composition->sync($item, $rows, $actor);

            return;
        }

        if ($wasAssembly && $item->item_type !== Item::TYPE_ASSEMBLY) {
            $this->composition->sync($item, [], $actor);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{prices: list<array<string, mixed>>|null, has_discount: bool, discount_chain: string|null}
     */
    private function pricingInput(array $data): array
    {
        return [
            'prices' => isset($data['prices']) && is_array($data['prices']) ? array_values($data['prices']) : null,
            'has_discount' => array_key_exists('discount_chain', $data),
            'discount_chain' => isset($data['discount_chain']) ? (string) $data['discount_chain'] : null,
        ];
    }

    /**
     * Harga dan diskon hanya disentuh bila kuncinya dikirim.
     *
     * @param  array{prices: list<array<string, mixed>>|null, has_discount: bool, discount_chain: string|null}  $pricing
     */
    private function applyPricing(Item $item, array $pricing, ?User $actor): void
    {
        if ($pricing['prices'] !== null) {
            $this->prices->sync($item, (string) $item->price_mode, $pricing['prices'], $actor);
        }

        if ($pricing['has_discount']) {
            $this->prices->syncDiscount($item, $pricing['discount_chain'], $actor);
        }
    }

    /**
     * Terapkan aturan per tipe item dan rapikan nilainya.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $type = (string) ($data['item_type'] ?? '');

        if (! in_array($type, Item::TYPES, true)) {
            throw ValidationException::withMessages(['item_type' => 'Tipe item tidak valid.']);
        }

        foreach (['assembly_mode', 'category_id', 'default_supplier_id', 'brand', 'rack_location', 'notes'] as $key) {
            if (! filled($data[$key] ?? null)) {
                $data[$key] = null;
            }
        }

        if ($type === Item::TYPE_ASSEMBLY) {
            if (! in_array($data['assembly_mode'], Item::ASSEMBLY_MODES, true)) {
                throw ValidationException::withMessages(['assembly_mode' => 'Mode rakitan wajib dipilih untuk item rakitan.']);
            }
        } else {
            $data['assembly_mode'] = null;
        }

        $stockable = in_array($type, [Item::TYPE_GOODS, Item::TYPE_ASSEMBLY], true);

        if (! $stockable) {
            // Jasa dan non inventory tidak punya stok.
            $data['min_stock'] = 0;
            $data['max_stock'] = 0;
            $data['allow_negative_stock'] = false;
        }

        if ($type !== Item::TYPE_GOODS) {
            // Penanda serial hanya untuk barang.
            $data['uses_serial'] = false;
        }

        $data['min_stock'] = DecimalHelper::normalize($data['min_stock'] ?? 0);
        $data['max_stock'] = DecimalHelper::normalize($data['max_stock'] ?? 0);

        if (DecimalHelper::compare($data['max_stock'], '0') > 0
            && DecimalHelper::compare($data['max_stock'], $data['min_stock']) < 0) {
            throw ValidationException::withMessages([
                'max_stock' => 'Stok maksimum tidak boleh lebih kecil dari stok minimum.',
            ]);
        }

        $data['price_mode'] = filled($data['price_mode'] ?? null) ? (string) $data['price_mode'] : Item::PRICE_SINGLE;

        if (! in_array($data['price_mode'], Item::PRICE_MODES, true)) {
            throw ValidationException::withMessages(['price_mode' => 'Mode harga tidak valid.']);
        }

        foreach (['uses_serial', 'allow_negative_stock', 'is_for_sale', 'is_for_purchase', 'is_active'] as $flag) {
            $data[$flag] = (bool) ($data[$flag] ?? false);
        }

        return Arr::only($data, (new Item)->getFillable());
    }

    /**
     * Aturan perubahan untuk item yang sudah dipakai.
     *
     * @param  array<string, mixed>  $payload
     */
    private function assertChangeAllowed(Item $locked, array $payload, bool $baseChanged): void
    {
        $typeChanged = $payload['item_type'] !== $locked->item_type;
        $serialChanged = (bool) $payload['uses_serial'] !== (bool) $locked->uses_serial;

        if (! $typeChanged && ! $serialChanged && ! $baseChanged) {
            return;
        }

        $used = $this->usage->isUsed($locked);

        if ($used && $typeChanged) {
            throw ValidationException::withMessages([
                'item_type' => 'Tipe item tidak bisa diubah karena item sudah dipakai.',
            ]);
        }

        if ($used && $serialChanged) {
            throw ValidationException::withMessages([
                'uses_serial' => 'Penanda serial tidak bisa diubah karena item sudah dipakai.',
            ]);
        }

        if ($baseChanged && ($used || $locked->itemUnits()->count() > 1)) {
            throw ValidationException::withMessages([
                'base_unit_id' => 'Satuan dasar tidak bisa diubah karena item sudah dipakai atau punya satuan konversi.',
            ]);
        }
    }
}
