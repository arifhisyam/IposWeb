<?php

namespace Tests\Feature\Master;

use App\Http\Requests\ItemRequest;
use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\StockBalance;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ItemService;
use App\Services\ItemUnitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class ItemUnitServiceTest extends TestCase
{
    use RefreshDatabase;

    private Unit $pcs;

    private Unit $pak;

    private Unit $dus;

    private User $actor;

    private ItemService $items;

    private ItemUnitService $units;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->pak = Unit::create(['code' => 'PAK', 'name' => 'Pak', 'is_active' => true]);
        $this->dus = Unit::create(['code' => 'DUS', 'name' => 'Dus', 'is_active' => true]);
        $this->actor = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $this->items = app(ItemService::class);
        $this->units = app(ItemUnitService::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kabel USB-C 1m',
            'item_type' => 'goods',
            'base_unit_id' => $this->pcs->id,
        ], $overrides);
    }

    /**
     * @param  list<string>  $barcodes
     * @return list<array<string, mixed>>
     */
    private function threeUnits(array $barcodes = ['8991234567890', '8991234567906', '8991234567913']): array
    {
        return [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => $barcodes[0]],
            ['unit_id' => $this->pak->id, 'conversion_factor' => 10, 'barcode' => $barcodes[1]],
            ['unit_id' => $this->dus->id, 'conversion_factor' => 100, 'barcode' => $barcodes[2]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeItem(array $overrides = []): Item
    {
        return $this->items->create(
            $this->payload(array_merge(['units' => $this->threeUnits()], $overrides)),
            $this->actor,
        );
    }

    private function unitRow(Item $item, Unit $unit): ItemUnit
    {
        return ItemUnit::where('item_id', $item->id)->where('unit_id', $unit->id)->firstOrFail();
    }

    private function makeUsed(Item $item): void
    {
        $warehouse = Warehouse::create(['code' => 'GD-TES', 'name' => 'Gudang Tes', 'is_active' => true]);
        StockBalance::create(['item_id' => $item->id, 'warehouse_id' => $warehouse->id, 'qty_on_hand' => 5]);
    }

    private function assertInvalid(callable $callback, string $key): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());

            return;
        }

        $this->fail("Seharusnya gagal pada kolom {$key}.");
    }

    // ---------- Simpan satuan dan konversi ----------

    public function test_units_are_saved_with_factors_barcodes_and_defaults(): void
    {
        $rows = $this->threeUnits();
        $rows[0]['is_default_sale'] = true;
        $rows[2]['is_default_purchase'] = true;

        $item = $this->items->create($this->payload(['units' => $rows]), $this->actor);

        $this->assertSame(3, $item->itemUnits()->count());
        $this->assertSame('1.0000', (string) $this->unitRow($item, $this->pcs)->conversion_factor);
        $this->assertSame('10.0000', (string) $this->unitRow($item, $this->pak)->conversion_factor);
        $this->assertSame('100.0000', (string) $this->unitRow($item, $this->dus)->conversion_factor);
        $this->assertSame('8991234567906', $this->unitRow($item, $this->pak)->barcode);
        $this->assertTrue($this->unitRow($item, $this->pcs)->is_base);
        $this->assertTrue($this->unitRow($item, $this->pcs)->is_default_sale);
        $this->assertTrue($this->unitRow($item, $this->dus)->is_default_purchase);
        $this->assertFalse($this->unitRow($item, $this->pcs)->is_default_purchase);
    }

    public function test_base_unit_factor_is_always_one(): void
    {
        $rows = $this->threeUnits();
        $rows[0]['conversion_factor'] = 5;

        $item = $this->items->create($this->payload(['units' => $rows]), $this->actor);

        $this->assertSame('1.0000', (string) $this->unitRow($item, $this->pcs)->conversion_factor);
    }

    public function test_item_without_units_key_keeps_only_base_unit(): void
    {
        $item = $this->items->create($this->payload(), $this->actor);

        $this->assertSame(1, $item->itemUnits()->count());
        $this->assertTrue($this->unitRow($item, $this->pcs)->is_default_sale);
        $this->assertTrue($this->unitRow($item, $this->pcs)->is_default_purchase);
    }

    public function test_update_without_units_key_does_not_touch_units(): void
    {
        $item = $this->makeItem();

        $this->items->update($item, $this->payload(['name' => 'Nama Baru']), $this->actor);

        $this->assertSame(3, $item->itemUnits()->count());
    }

    // ---------- Konversi ----------

    public function test_conversion_to_and_from_base_quantity_is_correct(): void
    {
        $item = $this->makeItem();

        $this->assertSame('7.0000', $this->units->toBaseQty($item, $this->pcs->id, '7'));
        $this->assertSame('30.0000', $this->units->toBaseQty($item, $this->pak->id, '3'));
        $this->assertSame('250.0000', $this->units->toBaseQty($item, $this->dus->id, '2.5'));
        $this->assertSame('2.5000', $this->units->fromBaseQty($item, $this->pak->id, '25'));
        $this->assertSame('10.0000', $this->units->convert($item, $this->dus->id, $this->pak->id, '1'));
        $this->assertSame('0.5000', $this->units->convert($item, $this->pak->id, $this->dus->id, '5'));
    }

    public function test_conversion_rejects_unit_not_owned_by_item(): void
    {
        $item = $this->items->create($this->payload(), $this->actor);

        $this->expectException(InvalidArgumentException::class);

        $this->units->toBaseQty($item, $this->dus->id, '1');
    }

    // ---------- Barcode unik ----------

    public function test_duplicate_barcode_on_another_item_is_rejected(): void
    {
        $this->makeItem();

        $this->assertInvalid(fn () => $this->items->create($this->payload([
            'name' => 'Item Lain',
            'units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => '8991234567906']],
        ]), $this->actor), 'units.0.barcode');

        $this->assertDatabaseCount('items', 1);
    }

    public function test_duplicate_barcode_ignores_letter_case(): void
    {
        $this->items->create($this->payload(['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => 'ABC-123'],
        ]]), $this->actor);

        $this->assertInvalid(fn () => $this->items->create($this->payload([
            'name' => 'Item Lain',
            'units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => 'abc-123']],
        ]), $this->actor), 'units.0.barcode');
    }

    public function test_same_barcode_on_two_units_of_one_item_is_rejected(): void
    {
        $rows = $this->threeUnits(['111', '222', '222']);

        $this->assertInvalid(
            fn () => $this->items->create($this->payload(['units' => $rows]), $this->actor),
            'units.2.barcode',
        );
    }

    public function test_barcode_can_be_kept_when_item_is_updated(): void
    {
        $item = $this->makeItem();

        $this->items->update($item, $this->payload(['units' => $this->threeUnits()]), $this->actor);

        $this->assertSame('8991234567890', $this->unitRow($item, $this->pcs)->barcode);
    }

    public function test_barcodes_can_be_swapped_between_units(): void
    {
        $item = $this->makeItem();

        $this->items->update($item, $this->payload([
            'units' => $this->threeUnits(['8991234567906', '8991234567890', '8991234567913']),
        ]), $this->actor);

        $this->assertSame('8991234567906', $this->unitRow($item, $this->pcs)->barcode);
        $this->assertSame('8991234567890', $this->unitRow($item, $this->pak)->barcode);
    }

    public function test_barcode_is_freed_when_unit_is_removed_and_can_be_reused(): void
    {
        $first = $this->makeItem();

        $this->items->update($first, $this->payload([
            'units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => '8991234567890']],
        ]), $this->actor);

        // Lepas barcode dari item pertama.
        $this->items->update($first, $this->payload([
            'units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => null]],
        ]), $this->actor);

        $second = $this->items->create($this->payload([
            'name' => 'Item Lain',
            'units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => '8991234567890']],
        ]), $this->actor);

        $this->assertSame('8991234567890', $this->unitRow($second, $this->pcs)->barcode);
    }

    public function test_invalid_barcode_characters_and_factors_are_rejected(): void
    {
        $this->assertInvalid(fn () => $this->items->create($this->payload(['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1, 'barcode' => 'abc def'],
        ]]), $this->actor), 'units.0.barcode');

        $this->assertInvalid(fn () => $this->items->create($this->payload(['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
            ['unit_id' => $this->pak->id, 'conversion_factor' => 0],
        ]]), $this->actor), 'units.1.conversion_factor');

        $this->assertInvalid(fn () => $this->items->create($this->payload(['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
            ['unit_id' => $this->pak->id, 'conversion_factor' => -3],
        ]]), $this->actor), 'units.1.conversion_factor');
    }

    public function test_same_unit_twice_is_rejected(): void
    {
        $this->assertInvalid(fn () => $this->items->create($this->payload(['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
            ['unit_id' => $this->pak->id, 'conversion_factor' => 10],
            ['unit_id' => $this->pak->id, 'conversion_factor' => 12],
        ]]), $this->actor), 'units.2.unit_id');
    }

    // ---------- Aturan per tipe dan default ----------

    public function test_service_and_non_inventory_only_allow_base_unit(): void
    {
        foreach (['service', 'non_inventory'] as $type) {
            $this->assertInvalid(fn () => $this->items->create($this->payload([
                'item_type' => $type,
                'units' => $this->threeUnits(),
            ]), $this->actor), 'units');
        }

        $ok = $this->items->create($this->payload([
            'item_type' => 'service',
            'units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1]],
        ]), $this->actor);

        $this->assertSame(1, $ok->itemUnits()->count());
    }

    public function test_only_one_default_per_purpose(): void
    {
        $rows = $this->threeUnits();
        $rows[0]['is_default_sale'] = true;
        $rows[1]['is_default_sale'] = true;

        $this->assertInvalid(
            fn () => $this->items->create($this->payload(['units' => $rows]), $this->actor),
            'units',
        );
    }

    public function test_default_moves_to_another_unit_on_update(): void
    {
        $item = $this->makeItem();
        $rows = $this->threeUnits();
        $rows[2]['is_default_sale'] = true;

        $this->items->update($item, $this->payload(['units' => $rows]), $this->actor);

        $this->assertTrue($this->unitRow($item, $this->dus)->is_default_sale);
        $this->assertFalse($this->unitRow($item, $this->pcs)->is_default_sale);
    }

    // ---------- Kunci konversi setelah mutasi ----------

    public function test_conversion_can_change_before_any_mutation(): void
    {
        $item = $this->makeItem();
        $rows = $this->threeUnits();
        $rows[1]['conversion_factor'] = 12;

        $this->items->update($item, $this->payload(['units' => $rows]), $this->actor);
        $this->assertSame('12.0000', (string) $this->unitRow($item, $this->pak)->conversion_factor);

        $this->items->update($item, $this->payload(['units' => array_slice($this->threeUnits(), 0, 1)]), $this->actor);
        $this->assertSame(1, $item->itemUnits()->count());
    }

    public function test_conversion_is_locked_after_mutation(): void
    {
        $item = $this->makeItem();
        $this->makeUsed($item);

        $changed = $this->threeUnits();
        $changed[1]['conversion_factor'] = 12;
        $this->assertInvalid(
            fn () => $this->items->update($item, $this->payload(['units' => $changed]), $this->actor),
            'units.1.conversion_factor',
        );

        $this->assertInvalid(
            fn () => $this->items->update($item, $this->payload(['units' => array_slice($this->threeUnits(), 0, 2)]), $this->actor),
            'units',
        );

        $this->assertSame(3, $item->itemUnits()->count());
        $this->assertSame('10.0000', (string) $this->unitRow($item, $this->pak)->conversion_factor);
        $this->assertSame('100.0000', (string) $this->unitRow($item, $this->dus)->conversion_factor);
    }

    public function test_barcode_and_new_unit_are_still_allowed_after_mutation(): void
    {
        $item = $this->makeItem();
        $this->makeUsed($item);
        $lusin = Unit::create(['code' => 'LSN', 'name' => 'Lusin', 'is_active' => true]);

        $rows = $this->threeUnits(['8991234567890', '9990000000001', '8991234567913']);
        $rows[] = ['unit_id' => $lusin->id, 'conversion_factor' => 12, 'barcode' => '9990000000002'];

        $this->items->update($item, $this->payload(['units' => $rows]), $this->actor);

        $this->assertSame(4, $item->itemUnits()->count());
        $this->assertSame('9990000000001', $this->unitRow($item, $this->pak)->barcode);
        $this->assertSame('12.0000', (string) $this->unitRow($item, $lusin)->conversion_factor);
    }

    public function test_unit_changes_are_audited(): void
    {
        $item = $this->makeItem();

        $this->assertDatabaseHas('audit_logs', ['action' => 'item.units.update', 'auditable_id' => $item->id]);
    }

    // ---------- Aturan validasi request ----------

    /**
     * @param  array<string, mixed>  $data
     */
    private function validator(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, ItemRequest::baseRules());
    }

    public function test_request_rules_accept_valid_units(): void
    {
        $this->assertFalse($this->validator($this->payload(['units' => $this->threeUnits()]))->fails());
    }

    public function test_request_rules_reject_bad_units(): void
    {
        $zero = $this->threeUnits();
        $zero[1]['conversion_factor'] = 0;
        $this->assertTrue($this->validator($this->payload(['units' => $zero]))->errors()->has('units.1.conversion_factor'));

        $spaced = $this->threeUnits(['111', 'abc def', '333']);
        $this->assertTrue($this->validator($this->payload(['units' => $spaced]))->errors()->has('units.1.barcode'));

        $duplicateBarcode = $this->threeUnits(['ABC', 'abc', '333']);
        $this->assertTrue($this->validator($this->payload(['units' => $duplicateBarcode]))->errors()->has('units.1.barcode'));

        $duplicateUnit = $this->threeUnits();
        $duplicateUnit[2]['unit_id'] = $this->pak->id;
        $this->assertTrue($this->validator($this->payload(['units' => $duplicateUnit]))->errors()->has('units.2.unit_id'));

        $unknownUnit = $this->threeUnits();
        $unknownUnit[1]['unit_id'] = 9999;
        $this->assertTrue($this->validator($this->payload(['units' => $unknownUnit]))->errors()->has('units.1.unit_id'));
    }
}
