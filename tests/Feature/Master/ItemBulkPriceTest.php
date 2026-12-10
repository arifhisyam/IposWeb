<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\ItemBulkPriceService;
use App\Services\ItemService;
use App\Services\PriceService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class ItemBulkPriceTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    private Unit $pcs;

    private Unit $pak;

    private ItemBulkPriceService $bulk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->pak = Unit::create(['code' => 'PAK', 'name' => 'Pak', 'is_active' => true]);
        $this->bulk = app(ItemBulkPriceService::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function item(string $name, string $mode, array $prices, array $overrides = []): Item
    {
        return app(ItemService::class)->create(array_merge([
            'name' => $name,
            'item_type' => 'goods',
            'base_unit_id' => $this->pcs->id,
            'units' => [
                ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
                ['unit_id' => $this->pak->id, 'conversion_factor' => 10],
            ],
            'price_mode' => $mode,
            'prices' => $prices,
        ], $overrides));
    }

    /**
     * Item mode "unit": Pcs 12.300 dan Pak 125.000.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function unitItem(string $name = 'Kabel', array $overrides = []): Item
    {
        return $this->item($name, Item::PRICE_UNIT, [
            ['unit_id' => $this->pcs->id, 'sale_price' => 12300],
            ['unit_id' => $this->pak->id, 'sale_price' => 125000],
        ], $overrides);
    }

    /**
     * @return array<string, string>
     */
    private function prices(Item $item): array
    {
        return ItemPrice::query()
            ->where('item_id', $item->id)
            ->with('itemUnit.unit')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (ItemPrice $row): array => [
                $row->itemUnit->unit->code.'|L'.($row->price_level ?? '-').'|'.(int) $row->min_qty => (string) $row->sale_price,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function params(string $operation, string $value, array $overrides = []): array
    {
        return array_merge(['operation' => $operation, 'value' => $value], $overrides);
    }

    private function apply(array $params, ?User $actor = null): array
    {
        $preview = $this->bulk->preview($params);

        return $this->bulk->apply($params, $preview['signature'], $actor);
    }

    public function test_percent_up_with_each_rounding(): void
    {
        $item = $this->unitItem();

        // 12.300 x 1,05 = 12.915 | 125.000 x 1,05 = 131.250
        $expected = [
            1 => ['12915.00', '131250.00'],
            100 => ['12900.00', '131300.00'],
            500 => ['13000.00', '131500.00'],
            1000 => ['13000.00', '131000.00'],
        ];

        foreach ($expected as $rounding => [$pcs, $pak]) {
            $preview = $this->bulk->preview($this->params('percent_up', '5', ['rounding' => $rounding]));
            $rows = $preview['items'][0]['rows'];

            $this->assertSame($pcs, $rows[0]['new'], "pcs rounding {$rounding}");
            $this->assertSame($pak, $rows[1]['new'], "pak rounding {$rounding}");
        }

        $this->assertSame(['PCS|L-|1' => '12300.00', 'PAK|L-|1' => '125000.00'], $this->prices($item));
    }

    public function test_percent_down_and_decimal_comma(): void
    {
        $item = $this->unitItem();

        $this->apply($this->params('percent_down', '12,5'));

        // 12.300 x 0,875 = 10.762,50 -> 10.763 | 125.000 x 0,875 = 109.375
        $this->assertSame(['PCS|L-|1' => '10763.00', 'PAK|L-|1' => '109375.00'], $this->prices($item));
    }

    public function test_amount_is_per_base_unit_and_scaled_by_conversion(): void
    {
        $item = $this->unitItem();

        $this->apply($this->params('amount_up', '1000'));
        $this->assertSame(['PCS|L-|1' => '13300.00', 'PAK|L-|1' => '135000.00'], $this->prices($item));

        $this->apply($this->params('amount_down', '500'));
        $this->assertSame(['PCS|L-|1' => '12800.00', 'PAK|L-|1' => '130000.00'], $this->prices($item));
    }

    public function test_set_price_uses_conversion_for_other_units(): void
    {
        $item = $this->unitItem();

        $this->apply($this->params('set', '15000'));

        $this->assertSame(['PCS|L-|1' => '15000.00', 'PAK|L-|1' => '150000.00'], $this->prices($item));
    }

    public function test_price_below_zero_becomes_zero_and_is_flagged(): void
    {
        $item = $this->unitItem();

        $preview = $this->bulk->preview($this->params('amount_down', '20000'));

        $this->assertSame(1, $preview['summary']['items_changed']);
        // Pcs: 12.300 - 20.000 dan Pak: 125.000 - 200.000, keduanya di bawah 0.
        $this->assertSame(2, $preview['summary']['rows_zeroed']);
        $this->assertSame(2, $preview['summary']['rows_changed']);
        $this->assertSame('0.00', $preview['items'][0]['rows'][0]['new']);
        $this->assertTrue($preview['items'][0]['rows'][0]['zeroed']);

        $this->apply($this->params('amount_down', '20000'));
        $this->assertSame(['PCS|L-|1' => '0.00', 'PAK|L-|1' => '0.00'], $this->prices($item));
    }

    public function test_qty_tier_changes_every_range_and_level(): void
    {
        $item = $this->item('Bertingkat', Item::PRICE_QTY_TIER, [
            ['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => 1, 'sale_price' => 18000],
            ['unit_id' => $this->pcs->id, 'price_level' => 2, 'min_qty' => 1, 'sale_price' => 17500],
            ['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => 10, 'sale_price' => 17500],
        ]);

        $this->apply($this->params('percent_up', '10'));

        $this->assertSame([
            'PCS|L1|1' => '19800.00',
            'PCS|L2|1' => '19250.00',
            'PCS|L1|10' => '19250.00',
        ], $this->prices($item));
    }

    public function test_level_filter_only_touches_that_level(): void
    {
        $item = $this->item('Per level', Item::PRICE_CUSTOMER_LEVEL, [
            ['unit_id' => $this->pcs->id, 'price_level' => 1, 'sale_price' => 10000],
            ['unit_id' => $this->pcs->id, 'price_level' => 2, 'sale_price' => 9000],
        ]);

        $this->apply($this->params('amount_up', '1000', ['level' => 2]));

        $this->assertSame(['PCS|L1|1' => '10000.00', 'PCS|L2|1' => '10000.00'], $this->prices($item));
    }

    public function test_filters_by_category_supplier_mode_and_status(): void
    {
        $category = Category::create(['code' => 'AKS', 'name' => 'Aksesoris', 'is_active' => true]);
        $supplier = Supplier::create(['code' => 'SUP-1', 'name' => 'PT Sumber Jaya', 'is_active' => true]);

        $match = $this->unitItem('Cocok', ['category_id' => $category->id, 'default_supplier_id' => $supplier->id]);
        $otherCategory = $this->unitItem('Beda jenis', ['default_supplier_id' => $supplier->id]);
        $otherSupplier = $this->unitItem('Beda supplier', ['category_id' => $category->id]);
        $inactive = $this->unitItem('Nonaktif', [
            'category_id' => $category->id,
            'default_supplier_id' => $supplier->id,
            'is_active' => false,
        ]);
        $otherMode = $this->item('Beda mode', Item::PRICE_SINGLE, [
            ['unit_id' => $this->pcs->id, 'sale_price' => 5000],
        ], ['category_id' => $category->id, 'default_supplier_id' => $supplier->id]);

        $this->apply($this->params('amount_up', '100', [
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'price_mode' => Item::PRICE_UNIT,
        ]));

        $this->assertSame('12400.00', $this->prices($match)['PCS|L-|1']);
        $this->assertSame('12300.00', $this->prices($otherCategory)['PCS|L-|1']);
        $this->assertSame('12300.00', $this->prices($otherSupplier)['PCS|L-|1']);
        $this->assertSame('12300.00', $this->prices($inactive)['PCS|L-|1']);
        $this->assertSame('5000.00', $this->prices($otherMode)['PCS|L-|1']);

        $this->apply($this->params('amount_up', '100', ['category_id' => $category->id, 'status' => 'inactive']));
        $this->assertSame('12400.00', $this->prices($inactive)['PCS|L-|1']);

        $this->apply($this->params('amount_up', '100', ['status' => 'all', 'price_mode' => Item::PRICE_SINGLE]));
        $this->assertSame('5100.00', $this->prices($otherMode)['PCS|L-|1']);
    }

    public function test_items_without_price_rows_are_counted_and_skipped(): void
    {
        $this->unitItem();
        $this->item('Tanpa harga', Item::PRICE_SINGLE, []);

        $preview = $this->bulk->preview($this->params('percent_up', '10'));

        $this->assertSame(2, $preview['summary']['items_matched']);
        $this->assertSame(1, $preview['summary']['items_without_price']);
        $this->assertSame(1, $preview['summary']['items_changed']);
    }

    public function test_unchanged_rows_are_not_listed(): void
    {
        $this->unitItem();

        // Naik 0,01% lalu dibulatkan ke 100: 12.301,23 -> 12.300 dan 125.012,5 -> 125.000, jadi tidak ada yang berubah.
        $preview = $this->bulk->preview($this->params('percent_up', '0.01', ['rounding' => 100]));

        $this->assertSame(0, $preview['summary']['items_changed']);
        $this->assertSame(2, $preview['summary']['rows_unchanged']);
        $this->assertSame([], $preview['items']);
    }

    public function test_preview_saves_nothing_and_apply_saves_with_audit(): void
    {
        $actor = $this->signIn();
        $item = $this->unitItem();
        AuditLog::query()->delete();

        $params = $this->params('percent_up', '10');
        $preview = $this->bulk->preview($params);

        $this->assertSame('12300.00', $this->prices($item)['PCS|L-|1']);
        $this->assertSame(0, AuditLog::count());
        $this->assertSame(64, strlen($preview['signature']));

        $summary = $this->bulk->apply($params, $preview['signature'], $actor);

        $this->assertSame(1, $summary['items_changed']);
        $this->assertSame(2, $summary['rows_changed']);
        $this->assertSame(['PCS|L-|1' => '13530.00', 'PAK|L-|1' => '137500.00'], $this->prices($item));

        $log = AuditLog::query()->where('action', 'item.prices.bulk-update')->firstOrFail();
        $this->assertSame($actor->id, $log->user_id);
        $this->assertSame($item->id, $log->auditable_id);
        $this->assertSame(['PAK L- min 1.0000 = 125000.00', 'PCS L- min 1.0000 = 12300.00'], $log->old_values['prices']);
        $this->assertSame(['PAK L- min 1.0000 = 137500.00', 'PCS L- min 1.0000 = 13530.00'], $log->new_values['prices']);
        $this->assertSame('naik 10%', $log->new_values['operation']);

        $batch = AuditLog::query()->where('action', 'item.prices.bulk-update.batch')->firstOrFail();
        $this->assertNull($batch->auditable_id);
        $this->assertSame(1, $batch->new_values['summary']['items_changed']);
    }

    public function test_apply_rejects_stale_or_foreign_signature(): void
    {
        $item = $this->unitItem();
        $params = $this->params('percent_up', '10');
        $preview = $this->bulk->preview($params);

        // Harga diubah orang lain setelah pratinjau.
        ItemPrice::query()->where('item_id', $item->id)->orderBy('id')->first()->update(['sale_price' => 12400]);

        try {
            $this->bulk->apply($params, $preview['signature']);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('signature', $e->errors());
        }

        // Pratinjau milik parameter lain tidak boleh dipakai.
        $fresh = $this->bulk->preview($params)['signature'];

        try {
            $this->bulk->apply($this->params('percent_up', '20'), $fresh);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('signature', $e->errors());
        }

        $this->assertSame('12400.00', $this->prices($item)['PCS|L-|1']);
        $this->assertSame(0, AuditLog::where('action', 'like', 'item.prices.bulk-update%')->count());
    }

    public function test_apply_without_changes_is_rejected(): void
    {
        $this->unitItem();
        $params = $this->params('percent_up', '0.01', ['rounding' => 100]);

        $this->expectException(ValidationException::class);

        $this->bulk->apply($params, $this->bulk->preview($params)['signature']);
    }

    public function test_preview_limits_listed_items_but_apply_changes_all(): void
    {
        $a = $this->unitItem('A');
        $b = $this->unitItem('B');
        $c = $this->unitItem('C');

        $params = $this->params('amount_up', '100');
        $preview = $this->bulk->preview($params, 2);

        $this->assertCount(2, $preview['items']);
        $this->assertTrue($preview['truncated']);
        $this->assertSame(3, $preview['summary']['items_changed']);

        $this->bulk->apply($params, $preview['signature']);

        foreach ([$a, $b, $c] as $item) {
            $this->assertSame('12400.00', $this->prices($item)['PCS|L-|1']);
        }
    }

    public function test_values_are_validated(): void
    {
        $bad = [
            ['operation' => 'bogus', 'value' => '5'],
            ['operation' => 'percent_up', 'value' => ''],
            ['operation' => 'percent_up', 'value' => '0'],
            ['operation' => 'percent_up', 'value' => '1001'],
            ['operation' => 'percent_up', 'value' => '1,2,3'],
            ['operation' => 'percent_up', 'value' => '5.123'],
            ['operation' => 'percent_up', 'value' => '-5'],
            ['operation' => 'percent_down', 'value' => '100.01'],
            ['operation' => 'amount_up', 'value' => '0'],
            ['operation' => 'set', 'value' => 'abc'],
            ['operation' => 'set', 'value' => '1000', 'rounding' => 7],
            ['operation' => 'set', 'value' => '1000', 'level' => 6],
            ['operation' => 'set', 'value' => '1000', 'status' => 'x'],
            ['operation' => 'set', 'value' => '1000', 'price_mode' => 'x'],
        ];

        foreach ($bad as $input) {
            try {
                $this->bulk->normalizeParams($input);
                $this->fail('Seharusnya ditolak: '.json_encode($input));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $ok = $this->bulk->normalizeParams(['operation' => 'set', 'value' => '0']);
        $this->assertSame('0.00', $ok['value']);
        $this->assertSame(1, $ok['rounding']);
        $this->assertSame('active', $ok['status']);

        $max = $this->bulk->normalizeParams(['operation' => 'percent_down', 'value' => '100']);
        $this->assertSame('100.00', $max['value']);
    }

    public function test_quote_uses_new_price_after_apply(): void
    {
        $item = $this->unitItem();
        $this->apply($this->params('set', '20000'));

        $quote = app(PriceService::class)->quote($item->fresh(), null, 1);

        $this->assertSame('20000.00', $quote->price);
    }

    public function test_customer_level_item_quote_after_bulk_change(): void
    {
        $item = $this->item('Per level', Item::PRICE_CUSTOMER_LEVEL, [
            ['unit_id' => $this->pcs->id, 'price_level' => 1, 'sale_price' => 10000],
            ['unit_id' => $this->pcs->id, 'price_level' => 2, 'sale_price' => 9000],
        ]);
        $group = CustomerGroup::create([
            'code' => 'GROSIR', 'name' => 'Grosir', 'price_level' => 2, 'discount_percent' => 0, 'is_active' => true,
        ]);
        $customer = Customer::create([
            'customer_group_id' => $group->id, 'code' => 'C-1', 'name' => 'Toko', 'is_active' => true,
        ]);

        $this->apply($this->params('percent_up', '10'));

        $quote = app(PriceService::class)->quote($item->fresh(), null, 1, $customer->fresh());

        $this->assertSame('9900.00', $quote->price);
    }

    public function test_permission_is_required_for_all_routes(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->unitItem();

        $role = Role::create(['code' => 'viewer', 'name' => 'Viewer', 'max_discount_percent' => '0.0000', 'is_system' => false]);
        $role->permissions()->attach(Permission::where('code', 'master-data.items.edit')->value('id'));
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);
        $this->actingAs($user);

        $query = ['operation' => 'percent_up', 'value' => '5'];

        $this->get(route('master-data.items.bulk-price'))->assertForbidden();
        $this->get(route('master-data.items.bulk-price.preview', $query))->assertForbidden();
        $this->post(route('master-data.items.bulk-price.apply'), $query + ['signature' => str_repeat('a', 64)])->assertForbidden();
    }

    public function test_permission_is_registered_and_cashier_and_admin_do_not_have_it(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $permission = Permission::where('code', 'master-data.items.bulk-price')->first();
        $this->assertNotNull($permission);
        $this->assertSame('Ubah Harga Massal Item', $permission->name);

        $owner = Role::where('code', 'owner')->first();
        $this->assertTrue($owner->permissions()->where('code', 'master-data.items.bulk-price')->exists());

        $cashier = Role::where('code', 'cashier')->first();
        $this->assertFalse($cashier->permissions()->where('code', 'master-data.items.bulk-price')->exists());
    }

    public function test_pages_preview_and_apply_over_http(): void
    {
        $this->signIn();
        $item = $this->unitItem();

        $this->get(route('master-data.items.bulk-price'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Items/BulkPrice', false)
                ->where('preview', null)
                ->where('params', null)
                ->has('roundings', 4)
                ->has('priceModes', 4));

        $query = ['operation' => 'percent_up', 'value' => '10', 'rounding' => '1'];
        $signature = null;

        $this->get(route('master-data.items.bulk-price.preview', $query))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$signature): void {
                $page->component('Master/Items/BulkPrice', false)
                    ->where('params.operation', 'percent_up')
                    ->where('preview.summary.items_changed', 1)
                    ->where('preview.items.0.rows.0.old', '12300.00')
                    ->where('preview.items.0.rows.0.new', '13530.00')
                    ->has('preview.signature');
                $signature = $page->toArray()['props']['preview']['signature'];
            });

        $this->assertSame('12300.00', $this->prices($item)['PCS|L-|1']);

        $this->post(route('master-data.items.bulk-price.apply'), $query)
            ->assertSessionHasErrors('signature');

        $this->post(route('master-data.items.bulk-price.apply'), $query + ['signature' => $signature])
            ->assertRedirect(route('master-data.items.bulk-price'))
            ->assertSessionHas('success');

        $this->assertSame('13530.00', $this->prices($item)['PCS|L-|1']);
    }

    public function test_http_rejects_invalid_input(): void
    {
        $this->signIn();

        $this->get(route('master-data.items.bulk-price.preview', ['operation' => 'bogus', 'value' => '5']))
            ->assertSessionHasErrors('operation');
        $this->get(route('master-data.items.bulk-price.preview', ['operation' => 'percent_down', 'value' => '150']))
            ->assertSessionHasErrors('value');
        $this->get(route('master-data.items.bulk-price.preview', ['operation' => 'set', 'value' => '10', 'rounding' => '7']))
            ->assertSessionHasErrors('rounding');
    }
}