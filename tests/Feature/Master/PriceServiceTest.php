<?php

namespace Tests\Feature\Master;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\ItemDiscount;
use App\Models\ItemPrice;
use App\Models\ItemUnit;
use App\Models\Unit;
use App\Models\User;
use App\Services\ItemService;
use App\Services\PriceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PriceServiceTest extends TestCase
{
    use RefreshDatabase;

    private Unit $pcs;

    private Unit $pak;

    private Unit $dus;

    private PriceService $prices;

    private Item $item;

    private Customer $grosir;

    private Customer $member;

    private Customer $level4;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->pak = Unit::create(['code' => 'PAK', 'name' => 'Pak', 'is_active' => true]);
        $this->dus = Unit::create(['code' => 'DUS', 'name' => 'Dus', 'is_active' => true]);
        $actor = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $this->prices = app(PriceService::class);

        $this->item = app(ItemService::class)->create([
            'name' => 'Kabel USB-C 1m',
            'item_type' => 'goods',
            'base_unit_id' => $this->pcs->id,
            'units' => [
                ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
                ['unit_id' => $this->pak->id, 'conversion_factor' => 10],
                ['unit_id' => $this->dus->id, 'conversion_factor' => 100],
            ],
        ], $actor);

        $this->grosir = $this->customerWithLevel('GROSIR', 2);
        $this->member = $this->customerWithLevel('MEMBER', 3);
        $this->level4 = $this->customerWithLevel('VIP', 4);
    }

    private function customerWithLevel(string $code, int $level): Customer
    {
        $group = CustomerGroup::create([
            'code' => $code,
            'name' => ucfirst(strtolower($code)),
            'price_level' => $level,
            'discount_percent' => 0,
            'is_active' => true,
        ]);

        return Customer::create([
            'customer_group_id' => $group->id,
            'code' => 'C-'.$code,
            'name' => 'Pelanggan '.$code,
            'is_active' => true,
        ]);
    }

    private function unit(Unit $unit): ItemUnit
    {
        return $this->item->itemUnits()->where('unit_id', $unit->id)->firstOrFail();
    }

    private function mode(string $mode): void
    {
        $this->item->update(['price_mode' => $mode]);
        $this->item->refresh();
    }

    private function price(Unit $unit, string|int $salePrice, ?int $level = null, string|int $minQty = 1, bool $active = true): void
    {
        ItemPrice::create([
            'item_id' => $this->item->id,
            'item_unit_id' => $this->unit($unit)->id,
            'price_level' => $level,
            'min_qty' => $minQty,
            'sale_price' => $salePrice,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function discount(string $chain, array $overrides = []): void
    {
        ItemDiscount::create(array_merge([
            'item_id' => $this->item->id,
            'discount_chain' => $chain,
            'is_active' => true,
        ], $overrides));
    }

    private function net(?Unit $unit, string|int $qty, ?Customer $customer = null): string
    {
        return $this->prices->quote($this->item, $unit ? $this->unit($unit) : null, $qty, $customer)->netPrice;
    }

    public function test_single_price_uses_base_price_times_conversion(): void
    {
        $this->mode(Item::PRICE_SINGLE);
        $this->price($this->pcs, 12500);

        $this->assertSame('12500.00', $this->net(null, 1));
        $this->assertSame('125000.00', $this->net($this->pak, 1));
        $this->assertSame('1250000.00', $this->net($this->dus, 1, $this->grosir));
    }

    public function test_qty_tier_range_boundaries(): void
    {
        $this->mode(Item::PRICE_QTY_TIER);
        $this->price($this->pcs, 18000, 1, 1);
        $this->price($this->pcs, 17500, 1, 10);
        $this->price($this->pcs, 17000, 1, 50);

        $this->assertSame('18000.00', $this->net($this->pcs, 1));
        $this->assertSame('18000.00', $this->net($this->pcs, 9));
        $this->assertSame('17500.00', $this->net($this->pcs, 10));
        $this->assertSame('17500.00', $this->net($this->pcs, 49));
        $this->assertSame('17000.00', $this->net($this->pcs, 50));
        $this->assertSame('17000.00', $this->net($this->pcs, 1000));
        $this->assertSame('18000.00', $this->net($this->pcs, '9.9999'));

        // Di bawah rentang terkecil: tidak ada harga.
        $quote = $this->prices->quote($this->item, $this->unit($this->pcs), '0.5');
        $this->assertFalse($quote->hasPrice());
        $this->assertSame('0.00', $quote->netPrice);
    }

    public function test_qty_tier_combined_with_customer_level(): void
    {
        $this->mode(Item::PRICE_QTY_TIER);
        // Sesuai desain: Umum / Grosir / Member.
        foreach ([[1, 18000, 17500, 18000], [10, 17500, 16000, 16500]] as [$min, $umum, $grosir, $member]) {
            $this->price($this->pcs, $umum, 1, $min);
            $this->price($this->pcs, $grosir, 2, $min);
            $this->price($this->pcs, $member, 3, $min);
        }
        $this->price($this->dus, 1700000, 1, 1);
        $this->price($this->dus, 1600000, 2, 1);
        $this->price($this->dus, 1650000, 3, 1);

        $this->assertSame('17500.00', $this->net($this->pcs, 9, $this->grosir));
        $this->assertSame('16000.00', $this->net($this->pcs, 10, $this->grosir));
        $this->assertSame('16500.00', $this->net($this->pcs, 10, $this->member));
        $this->assertSame('1600000.00', $this->net($this->dus, 1, $this->grosir));
        $this->assertSame('1700000.00', $this->net($this->dus, 1));

        // Level 4 tidak punya harga: kembali ke level 1.
        $quote = $this->prices->quote($this->item, $this->unit($this->pcs), 10, $this->level4);
        $this->assertSame(4, $quote->priceLevel);
        $this->assertSame('17500.00', $quote->netPrice);
        $this->assertSame('qty_tier:unit:level1', $quote->source);
    }

    public function test_qty_tier_falls_back_to_base_unit_with_base_qty(): void
    {
        $this->mode(Item::PRICE_QTY_TIER);
        $this->price($this->pcs, 18000, 1, 1);
        $this->price($this->pcs, 17500, 1, 10);

        // Pak tidak punya rentang: 1 Pak = 10 Pcs, masuk rentang >= 10.
        $quote = $this->prices->quote($this->item, $this->unit($this->pak), 1);
        $this->assertSame('175000.00', $quote->netPrice);
        $this->assertSame('qty_tier:base:level1', $quote->source);

        // 0,5 Pak = 5 Pcs, masuk rentang 1-9.
        $this->assertSame('180000.00', $this->net($this->pak, '0.5'));
        $this->assertSame('175000.00', $this->net($this->pak, 3));
    }

    public function test_customer_level_price(): void
    {
        $this->mode(Item::PRICE_CUSTOMER_LEVEL);
        $this->price($this->pcs, 18000, 1);
        $this->price($this->pcs, 17000, 2);
        $this->price($this->pcs, 17500, 3);
        $this->price($this->dus, 1650000, 1);

        $this->assertSame('18000.00', $this->net($this->pcs, 1));
        $this->assertSame('17000.00', $this->net($this->pcs, 1, $this->grosir));
        $this->assertSame('17500.00', $this->net($this->pcs, 100, $this->member));
        $this->assertSame('18000.00', $this->net($this->pcs, 1, $this->level4));

        // Dus hanya punya level 1.
        $this->assertSame('1650000.00', $this->net($this->dus, 1, $this->grosir));
        // Pak tidak punya harga: harga dasar level pelanggan x 10.
        $this->assertSame('170000.00', $this->net($this->pak, 1, $this->grosir));
    }

    public function test_unit_price(): void
    {
        $this->mode(Item::PRICE_UNIT);
        $this->price($this->pcs, 18000);
        $this->price($this->dus, 1650000);

        $this->assertSame('18000.00', $this->net($this->pcs, 5));
        $this->assertSame('1650000.00', $this->net($this->dus, 1, $this->grosir));
        $this->assertSame('180000.00', $this->net($this->pak, 1));
    }

    public function test_inactive_price_rows_are_ignored(): void
    {
        $this->mode(Item::PRICE_UNIT);
        $this->price($this->pcs, 18000);
        $this->price($this->dus, 1000000, null, 1, false);

        $this->assertSame('1800000.00', $this->net($this->dus, 1));
    }

    public function test_discount_chain_and_rounding_at_the_end(): void
    {
        $this->mode(Item::PRICE_SINGLE);
        $this->price($this->pcs, 100000);
        $this->discount('10+5+2');

        $quote = $this->prices->quote($this->item, null, 2);
        $this->assertSame('100000.00', $quote->price);
        $this->assertSame('10+5+2', $quote->discountChain);
        $this->assertSame('16.21', $quote->discountPercent);
        $this->assertSame('16210.00', $quote->discountAmount);
        $this->assertSame('83790.00', $quote->netPrice);
        $this->assertSame('167580.00', $quote->subtotal);

        // 12.345 x 0,8379 = 10.343,8755 dibulatkan 10.344 per satuan, baru dikali qty.
        $this->item->prices()->update(['sale_price' => 12345]);
        $this->item->unsetRelation('prices');
        $quote = $this->prices->quote($this->item, null, 3);
        $this->assertSame('10344.00', $quote->netPrice);
        $this->assertSame('2001.00', $quote->discountAmount);
        $this->assertSame('31032.00', $quote->subtotal);
    }

    public function test_subtotal_with_decimal_qty(): void
    {
        $this->mode(Item::PRICE_SINGLE);
        $this->price($this->pcs, 15000);

        $quote = $this->prices->quote($this->item, null, '1.5');
        $this->assertSame('1.5000', $quote->qty);
        $this->assertSame('22500.00', $quote->subtotal);
    }

    public function test_discount_period_and_status_are_respected(): void
    {
        $this->mode(Item::PRICE_SINGLE);
        $this->price($this->pcs, 100000);
        $this->discount('50', ['end_date' => '2026-11-30']);
        $this->discount('20', ['is_active' => false]);
        $this->discount('10', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);

        $inPeriod = $this->prices->quote($this->item, null, 1, null, Carbon::parse('2026-12-10', 'Asia/Jakarta'));
        $this->assertSame('90000.00', $inPeriod->netPrice);

        $afterPeriod = $this->prices->quote($this->item, null, 1, null, Carbon::parse('2027-01-01', 'Asia/Jakarta'));
        $this->assertNull($afterPeriod->discountChain);
        $this->assertSame('100000.00', $afterPeriod->netPrice);
        $this->assertSame('0.00', $afterPeriod->discountAmount);
    }

    public function test_item_without_price_returns_zero(): void
    {
        $quote = $this->prices->quote($this->item, null, 1);

        $this->assertFalse($quote->hasPrice());
        $this->assertSame('none', $quote->source);
        $this->assertSame('0.00', $quote->subtotal);
    }

    public function test_invalid_qty_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->prices->quote($this->item, null, 0);
    }

    public function test_unit_from_other_item_is_rejected(): void
    {
        $other = app(ItemService::class)->create([
            'name' => 'Item Lain',
            'item_type' => 'goods',
            'base_unit_id' => $this->pcs->id,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->prices->quote($this->item, $other->itemUnits()->firstOrFail(), 1);
    }
}