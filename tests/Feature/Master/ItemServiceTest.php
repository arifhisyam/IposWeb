<?php

namespace Tests\Feature\Master;

use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ItemCodeService;
use App\Services\ItemService;
use App\Services\ItemUsageService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class ItemServiceTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private User $actor;

    private ItemService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->actor = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $this->service = app(ItemService::class);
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
            'base_unit_id' => $this->unit->id,
        ], $overrides);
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

    private function makeUsed(Item $item): void
    {
        $warehouse = Warehouse::create(['code' => 'GD-TES', 'name' => 'Gudang Tes', 'is_active' => true]);
        StockBalance::create(['item_id' => $item->id, 'warehouse_id' => $warehouse->id, 'qty_on_hand' => 5]);
    }

    // ---------- Kode ----------

    public function test_each_type_gets_its_own_code_prefix(): void
    {
        $goods = $this->service->create($this->payload(), $this->actor);
        $service = $this->service->create($this->payload(['item_type' => 'service', 'name' => 'Jasa Pasang']), $this->actor);
        $assembly = $this->service->create($this->payload(['item_type' => 'assembly', 'assembly_mode' => 'stock', 'name' => 'Paket']), $this->actor);
        $nonInventory = $this->service->create($this->payload(['item_type' => 'non_inventory', 'name' => 'Biaya Kirim']), $this->actor);
        $second = $this->service->create($this->payload(['name' => 'Barang Kedua']), $this->actor);

        $this->assertSame('BRG-00001', $goods->code);
        $this->assertSame('JSA-00001', $service->code);
        $this->assertSame('RKT-00001', $assembly->code);
        $this->assertSame('NIV-00001', $nonInventory->code);
        $this->assertSame('BRG-00002', $second->code);
        $this->assertDatabaseCount('items', 5);
    }

    public function test_non_pattern_codes_are_ignored_when_counting(): void
    {
        $this->service->create($this->payload(['code' => 'brg-abc']), $this->actor);

        $this->assertSame('BRG-00001', app(ItemCodeService::class)->next('goods'));
    }

    public function test_code_service_rejects_unknown_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ItemCodeService::class)->next('lainnya');
    }

    public function test_manual_code_is_uppercased_and_duplicate_is_rejected(): void
    {
        $item = $this->service->create($this->payload(['code' => 'kbl-usbc']), $this->actor);

        $this->assertSame('KBL-USBC', $item->code);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->service->create($this->payload(['code' => 'KBL-USBC', 'name' => 'Lain']), $this->actor);
    }

    // ---------- Aturan per tipe ----------

    public function test_base_unit_row_is_created_with_factor_one(): void
    {
        $item = $this->service->create($this->payload(), $this->actor);

        $this->assertDatabaseHas('item_units', [
            'item_id' => $item->id,
            'unit_id' => $this->unit->id,
            'is_base' => true,
        ]);
        $this->assertSame('1.0000', (string) $item->itemUnits()->firstOrFail()->conversion_factor);
    }

    public function test_service_and_non_inventory_have_no_stock_settings(): void
    {
        foreach (['service', 'non_inventory'] as $type) {
            $item = $this->service->create($this->payload([
                'item_type' => $type,
                'name' => "Item {$type}",
                'min_stock' => 10,
                'max_stock' => 50,
                'uses_serial' => true,
                'allow_negative_stock' => true,
            ]), $this->actor)->fresh();

            $this->assertSame('0.0000', (string) $item->min_stock);
            $this->assertSame('0.0000', (string) $item->max_stock);
            $this->assertFalse($item->uses_serial);
            $this->assertFalse($item->allow_negative_stock);
            $this->assertFalse($item->isStockable());
        }
    }

    public function test_goods_keep_stock_settings_and_serial_flag(): void
    {
        $item = $this->service->create($this->payload([
            'min_stock' => 20,
            'max_stock' => 100,
            'uses_serial' => true,
        ]), $this->actor)->fresh();

        $this->assertSame('20.0000', (string) $item->min_stock);
        $this->assertSame('100.0000', (string) $item->max_stock);
        $this->assertTrue($item->uses_serial);
        $this->assertTrue($item->isStockable());
    }

    public function test_serial_flag_is_only_for_goods(): void
    {
        $item = $this->service->create($this->payload([
            'item_type' => 'assembly',
            'assembly_mode' => 'on_sale',
            'uses_serial' => true,
        ]), $this->actor)->fresh();

        $this->assertFalse($item->uses_serial);
    }

    public function test_assembly_requires_mode_and_other_types_clear_it(): void
    {
        $this->assertInvalid(
            fn () => $this->service->create($this->payload(['item_type' => 'assembly']), $this->actor),
            'assembly_mode',
        );

        $goods = $this->service->create($this->payload(['assembly_mode' => 'stock']), $this->actor)->fresh();
        $this->assertNull($goods->assembly_mode);
    }

    public function test_max_stock_below_min_stock_is_rejected(): void
    {
        $this->assertInvalid(
            fn () => $this->service->create($this->payload(['min_stock' => 10, 'max_stock' => 5]), $this->actor),
            'max_stock',
        );

        $ok = $this->service->create($this->payload(['min_stock' => 10, 'max_stock' => 0]), $this->actor);
        $this->assertSame('10.0000', (string) $ok->fresh()->min_stock);
    }

    // ---------- Ubah, nonaktif, hapus ----------

    public function test_update_cannot_change_code(): void
    {
        $item = $this->service->create($this->payload(), $this->actor);

        $updated = $this->service->update($item, $this->payload(['code' => 'BRG-99999', 'name' => 'Nama Baru']), $this->actor);

        $this->assertSame($item->code, $updated->code);
        $this->assertSame('Nama Baru', $updated->name);
    }

    public function test_unused_item_can_change_type_serial_and_base_unit(): void
    {
        $box = Unit::create(['code' => 'BOX', 'name' => 'Box', 'is_active' => true]);
        $item = $this->service->create($this->payload(), $this->actor);

        $updated = $this->service->update($item, $this->payload([
            'item_type' => 'goods',
            'uses_serial' => true,
            'base_unit_id' => $box->id,
        ]), $this->actor);

        $this->assertTrue($updated->uses_serial);
        $this->assertSame($box->id, $updated->base_unit_id);
        $this->assertDatabaseHas('item_units', ['item_id' => $item->id, 'unit_id' => $box->id, 'is_base' => true]);
        $this->assertDatabaseMissing('item_units', ['item_id' => $item->id, 'unit_id' => $this->unit->id]);
    }

    public function test_used_item_cannot_change_type_serial_or_base_unit(): void
    {
        $box = Unit::create(['code' => 'BOX', 'name' => 'Box', 'is_active' => true]);
        $item = $this->service->create($this->payload(), $this->actor);
        $this->makeUsed($item);

        $this->assertInvalid(fn () => $this->service->update($item, $this->payload(['item_type' => 'service']), $this->actor), 'item_type');
        $this->assertInvalid(fn () => $this->service->update($item, $this->payload(['uses_serial' => true]), $this->actor), 'uses_serial');
        $this->assertInvalid(fn () => $this->service->update($item, $this->payload(['base_unit_id' => $box->id]), $this->actor), 'base_unit_id');

        $renamed = $this->service->update($item, $this->payload(['name' => 'Tetap Bisa Ganti Nama']), $this->actor);
        $this->assertSame('Tetap Bisa Ganti Nama', $renamed->name);
    }

    public function test_used_item_cannot_be_deleted(): void
    {
        $item = $this->service->create($this->payload(), $this->actor);
        $this->makeUsed($item);

        $this->assertInvalid(fn () => $this->service->delete($item, $this->actor), 'base');
        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_unused_item_is_deleted_with_its_units(): void
    {
        $item = $this->service->create($this->payload(), $this->actor);

        $this->service->delete($item, $this->actor);

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseMissing('item_units', ['item_id' => $item->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item.delete', 'auditable_id' => $item->id]);
    }

    public function test_deactivate_and_bulk_deactivate_are_audited(): void
    {
        $a = $this->service->create($this->payload(['name' => 'A']), $this->actor);
        $b = $this->service->create($this->payload(['name' => 'B']), $this->actor);
        $c = $this->service->create($this->payload(['name' => 'C']), $this->actor);

        $this->service->setActive($a, false, $this->actor);
        $count = $this->service->bulkDeactivate([$a->id, $b->id], $this->actor);

        $this->assertSame(2, $count);
        $this->assertDatabaseHas('items', ['id' => $a->id, 'is_active' => false]);
        $this->assertDatabaseHas('items', ['id' => $b->id, 'is_active' => false]);
        $this->assertDatabaseHas('items', ['id' => $c->id, 'is_active' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item.deactivate', 'auditable_id' => $b->id]);

        $this->service->setActive($a, true, $this->actor);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item.activate', 'auditable_id' => $a->id]);
    }

    public function test_create_and_update_are_audited(): void
    {
        $item = $this->service->create($this->payload(), $this->actor);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'item.create',
            'auditable_type' => Item::class,
            'auditable_id' => $item->id,
        ]);

        $this->service->update($item, $this->payload(['name' => 'Nama Lain']), $this->actor);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item.update', 'auditable_id' => $item->id]);
    }

    // ---------- Aturan validasi request ----------

    /**
     * @param  array<string, mixed>  $data
     */
    private function validator(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, ItemRequest::baseRules() + ['code' => ItemRequest::codeRules()]);
    }

    public function test_request_rules_accept_a_valid_payload(): void
    {
        $category = Category::create(['code' => 'ATK', 'name' => 'ATK', 'is_active' => true]);

        $this->assertFalse($this->validator($this->payload(['category_id' => $category->id, 'min_stock' => 5]))->fails());
    }

    public function test_request_rules_reject_duplicate_code_bad_type_and_missing_assembly_mode(): void
    {
        $this->service->create($this->payload(['code' => 'BRG-00001']), $this->actor);

        $this->assertTrue($this->validator($this->payload(['code' => 'BRG-00001']))->errors()->has('code'));
        $this->assertTrue($this->validator($this->payload(['item_type' => 'lainnya']))->errors()->has('item_type'));
        $this->assertTrue($this->validator($this->payload(['item_type' => 'assembly']))->errors()->has('assembly_mode'));
        $this->assertTrue($this->validator($this->payload(['base_unit_id' => 9999]))->errors()->has('base_unit_id'));
        $this->assertTrue($this->validator($this->payload(['min_stock' => -1]))->errors()->has('min_stock'));
    }

    // ---------- Daftar tabel terpakai ----------

    public function test_usage_lists_match_every_foreign_key_to_items(): void
    {
        $toKey = fn (array $ref): string => "{$ref[0]}.{$ref[1]}";
        $expected = array_merge(
            array_map($toKey, ItemUsageService::REFERENCES),
            array_map($toKey, ItemUsageService::OWNED),
        );

        $found = [];
        foreach (Schema::getTables() as $table) {
            $tableName = Str::afterLast($table['name'], '.');

            foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
                if (Str::afterLast($foreignKey['foreign_table'], '.') !== 'items') {
                    continue;
                }

                foreach ($foreignKey['columns'] as $column) {
                    $found[] = "{$tableName}.{$column}";
                }
            }
        }

        sort($expected);
        sort($found);

        $this->assertSame($found, $expected, 'Daftar ItemUsageService tidak sama dengan foreign key ke tabel items.');
    }
}
