<?php

namespace Tests\Feature\Master;

use App\Http\Requests\ItemRequest;
use App\Models\AuditLog;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\ItemDiscount;
use App\Models\ItemPrice;
use App\Models\Unit;
use App\Services\ItemService;
use App\Services\PriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class ItemPriceServiceTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    private Unit $pcs;

    private Unit $pak;

    private Unit $dus;

    private ItemService $items;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->pak = Unit::create(['code' => 'PAK', 'name' => 'Pak', 'is_active' => true]);
        $this->dus = Unit::create(['code' => 'DUS', 'name' => 'Dus', 'is_active' => true]);
        $this->items = app(ItemService::class);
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
            'units' => [
                ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
                ['unit_id' => $this->pak->id, 'conversion_factor' => 10],
                ['unit_id' => $this->dus->id, 'conversion_factor' => 100],
            ],
        ], $overrides);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function qtyTierRows(): array
    {
        return [
            ['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => 1, 'sale_price' => 18000],
            ['unit_id' => $this->pcs->id, 'price_level' => 2, 'min_qty' => 1, 'sale_price' => 17500],
            ['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => 10, 'sale_price' => 17500],
            ['unit_id' => $this->pcs->id, 'price_level' => 2, 'min_qty' => 10, 'sale_price' => 16000],
            ['unit_id' => $this->dus->id, 'price_level' => 1, 'min_qty' => 1, 'sale_price' => 1700000],
        ];
    }

    private function quote(Item $item, Unit $unit, string|int $qty): string
    {
        $item = $item->fresh();
        $itemUnit = $item->itemUnits()->where('unit_id', $unit->id)->firstOrFail();

        return app(PriceService::class)->quote($item, $itemUnit, $qty)->netPrice;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function assertRejected(array $overrides, string $key): void
    {
        try {
            $this->items->create($this->payload($overrides));
            $this->fail("Seharusnya ditolak pada {$key}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_create_with_qty_tier_prices_and_discount(): void
    {
        $item = $this->items->create($this->payload([
            'price_mode' => Item::PRICE_QTY_TIER,
            'prices' => $this->qtyTierRows(),
            'discount_chain' => ' 10 + 5 + 2 ',
        ]));

        $this->assertSame(Item::PRICE_QTY_TIER, $item->price_mode);
        $this->assertSame(5, ItemPrice::where('item_id', $item->id)->count());
        $this->assertSame('10+5+2', ItemDiscount::where('item_id', $item->id)->value('discount_chain'));

        // 17.500 x 0,8379 = 14.663,25 dibulatkan 14.663.
        $this->assertSame('14663.00', $this->quote($item, $this->pcs, 10));
        // 18.000 x 0,8379 = 15.082,2 dibulatkan 15.082.
        $this->assertSame('15082.00', $this->quote($item, $this->pcs, 9));
    }

    public function test_update_replaces_prices_and_mode(): void
    {
        $item = $this->items->create($this->payload([
            'price_mode' => Item::PRICE_QTY_TIER,
            'prices' => $this->qtyTierRows(),
        ]));

        $this->items->update($item, [
            'price_mode' => Item::PRICE_UNIT,
            'prices' => [
                ['unit_id' => $this->pcs->id, 'sale_price' => 18000],
                ['unit_id' => $this->dus->id, 'sale_price' => '1650000.50'],
            ],
        ]);

        $rows = ItemPrice::where('item_id', $item->id)->get();
        $this->assertCount(2, $rows);
        $this->assertTrue($rows->every(fn (ItemPrice $row): bool => $row->price_level === null));
        $this->assertSame('1650001.00', $this->quote($item, $this->dus, 1));
        $this->assertSame('180000.00', $this->quote($item, $this->pak, 1));

        $this->assertTrue(AuditLog::where('action', 'item.prices.update')->exists());
    }

    public function test_update_without_price_keys_keeps_prices_and_discount(): void
    {
        $item = $this->items->create($this->payload([
            'price_mode' => Item::PRICE_SINGLE,
            'prices' => [['unit_id' => $this->pcs->id, 'sale_price' => 12500]],
            'discount_chain' => '10',
        ]));

        $this->items->update($item, ['name' => 'Kabel USB-C 2m']);

        $this->assertSame(1, ItemPrice::where('item_id', $item->id)->count());
        $this->assertSame('11250.00', $this->quote($item, $this->pcs, 1));
    }

    public function test_empty_discount_removes_it(): void
    {
        $item = $this->items->create($this->payload(['discount_chain' => '10+5']));

        $this->items->update($item, ['discount_chain' => null]);

        $this->assertSame(0, ItemDiscount::where('item_id', $item->id)->count());
        $this->assertSame(2, AuditLog::where('action', 'item.discount.update')->count());
    }

    public function test_removed_unit_drops_its_prices(): void
    {
        $item = $this->items->create($this->payload([
            'price_mode' => Item::PRICE_UNIT,
            'prices' => [
                ['unit_id' => $this->pcs->id, 'sale_price' => 18000],
                ['unit_id' => $this->dus->id, 'sale_price' => 1650000],
            ],
        ]));

        $this->items->update($item, ['units' => [['unit_id' => $this->pcs->id, 'conversion_factor' => 1]]]);

        $this->assertSame(1, ItemPrice::where('item_id', $item->id)->count());
    }

    public function test_rules_per_mode_are_enforced(): void
    {
        $this->assertRejected([
            'price_mode' => Item::PRICE_SINGLE,
            'prices' => [['unit_id' => $this->dus->id, 'sale_price' => 1000]],
        ], 'prices.0.unit_id');

        $this->assertRejected([
            'price_mode' => Item::PRICE_SINGLE,
            'prices' => [
                ['unit_id' => $this->pcs->id, 'sale_price' => 1000],
                ['unit_id' => $this->pcs->id, 'sale_price' => 1100],
            ],
        ], 'prices.1.min_qty');

        $this->assertRejected([
            'price_mode' => Item::PRICE_QTY_TIER,
            'prices' => [
                ['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => 10, 'sale_price' => 1000],
                ['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => '10.0', 'sale_price' => 900],
            ],
        ], 'prices.1.min_qty');

        $this->assertRejected([
            'price_mode' => Item::PRICE_QTY_TIER,
            'prices' => [['unit_id' => $this->pcs->id, 'price_level' => 1, 'min_qty' => 0, 'sale_price' => 1000]],
        ], 'prices.0.min_qty');

        $this->assertRejected([
            'price_mode' => Item::PRICE_CUSTOMER_LEVEL,
            'prices' => [['unit_id' => $this->pcs->id, 'price_level' => 6, 'sale_price' => 1000]],
        ], 'prices.0.price_level');

        // Satuan tidak terdaftar di item.
        $box = Unit::create(['code' => 'BOX', 'name' => 'Box', 'is_active' => true]);
        $this->assertRejected([
            'price_mode' => Item::PRICE_UNIT,
            'prices' => [['unit_id' => $box->id, 'sale_price' => 1000]],
        ], 'prices.0.unit_id');

        $this->assertRejected([
            'price_mode' => Item::PRICE_UNIT,
            'prices' => [['unit_id' => $this->pcs->id, 'sale_price' => '10.555']],
        ], 'prices.0.sale_price');

        $this->assertRejected(['price_mode' => 'promo'], 'price_mode');
        $this->assertRejected(['discount_chain' => '10++5'], 'discount_chain');

        $this->assertSame(0, Item::count());
    }

    public function test_request_rejects_wrong_discount_format(): void
    {
        foreach (['abc', '10++5', '10+5+', '101', '0', '10%', '1+1+1+1+1+1'] as $chain) {
            $validator = Validator::make($this->payload(['discount_chain' => $chain]), ItemRequest::baseRules());
            $this->assertTrue($validator->fails(), "Format {$chain} seharusnya ditolak.");
            $this->assertArrayHasKey('discount_chain', $validator->errors()->toArray());
        }

        $ok = Validator::make($this->payload([
            'discount_chain' => '10+5+2',
            'price_mode' => Item::PRICE_QTY_TIER,
            'prices' => $this->qtyTierRows(),
        ]), ItemRequest::baseRules());
        $this->assertFalse($ok->fails());
    }

    public function test_form_shows_prices_discount_and_level_labels(): void
    {
        $this->signIn();
        CustomerGroup::create(['code' => 'UMUM', 'name' => 'Umum', 'price_level' => 1, 'is_active' => true]);
        CustomerGroup::create(['code' => 'GROSIR', 'name' => 'Grosir', 'price_level' => 2, 'is_active' => true]);

        $item = $this->items->create($this->payload([
            'price_mode' => Item::PRICE_QTY_TIER,
            'prices' => $this->qtyTierRows(),
            'discount_chain' => '10+5+2',
        ]));

        $this->get(route('master-data.items.edit', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Items/Form', false)
                ->where('item.price_mode', Item::PRICE_QTY_TIER)
                ->where('item.discount_chain', '10+5+2')
                ->has('item.prices', 5)
                ->where('item.prices.0.unit_id', $this->pcs->id)
                ->has('priceLevels', 5)
                ->where('priceLevels.0.label', 'Umum')
                ->where('priceLevels.1.label', 'Grosir')
                ->where('priceLevels.2.label', 'Level 3'));
    }

    public function test_http_update_saves_prices(): void
    {
        $this->signIn();
        $item = $this->items->create($this->payload());

        $this->put(route('master-data.items.update', $item), $this->payload([
            'price_mode' => Item::PRICE_CUSTOMER_LEVEL,
            'prices' => [
                ['unit_id' => $this->pcs->id, 'price_level' => 1, 'sale_price' => 18000],
                ['unit_id' => $this->pcs->id, 'price_level' => 2, 'sale_price' => 17000],
            ],
            'discount_chain' => '5',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(Item::PRICE_CUSTOMER_LEVEL, $item->fresh()->price_mode);
        $this->assertSame(2, ItemPrice::where('item_id', $item->id)->count());

        $this->put(route('master-data.items.update', $item), $this->payload(['discount_chain' => '10+abc']))
            ->assertSessionHasErrors('discount_chain');
    }
}