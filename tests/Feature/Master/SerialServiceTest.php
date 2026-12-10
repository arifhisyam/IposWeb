<?php

namespace Tests\Feature\Master;

use App\Models\Item;
use App\Models\SerialHistory;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ItemService;
use App\Services\SerialService;
use App\Support\SerialSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class SerialServiceTest extends TestCase
{
    use RefreshDatabase;

    private Unit $pcs;

    private Warehouse $main;

    private Warehouse $branch;

    private Item $item;

    private User $actor;

    private SerialService $serials;

    private SerialSource $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->main = Warehouse::create(['code' => 'GD-A', 'name' => 'Gudang A']);
        $this->branch = Warehouse::create(['code' => 'GD-B', 'name' => 'Gudang B']);
        $this->actor = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $this->serials = app(SerialService::class);
        $this->item = $this->makeItem('Laptop', true);
        $this->source = new SerialSource('test_doc', 1, 'DOC-001');
    }

    private function makeItem(string $name, bool $usesSerial): Item
    {
        return app(ItemService::class)->create([
            'name' => $name,
            'item_type' => 'goods',
            'base_unit_id' => $this->pcs->id,
            'uses_serial' => $usesSerial,
        ]);
    }

    /**
     * @param  list<string>  $serials
     */
    private function receive(array $serials, ?Item $item = null, ?Warehouse $warehouse = null): void
    {
        $this->serials->receive(
            $item ?? $this->item,
            ($warehouse ?? $this->main)->id,
            $serials,
            '1500',
            $this->source,
            $this->actor,
        );
    }

    /**
     * @param  list<string>  $serials
     */
    private function sell(array $serials, ?Warehouse $warehouse = null): void
    {
        $this->serials->issue(
            $this->item,
            ($warehouse ?? $this->main)->id,
            $serials,
            SerialNumber::STATUS_SOLD,
            'sale',
            $this->source,
            $this->actor,
        );
    }

    private function row(string $serial, ?Item $item = null): SerialNumber
    {
        return SerialNumber::query()
            ->where('item_id', ($item ?? $this->item)->id)
            ->where('serial_number', $serial)
            ->firstOrFail();
    }

    /**
     * @return list<string>
     */
    private function messagesOf(callable $action): array
    {
        try {
            $action();
        } catch (ValidationException $e) {
            return array_values(Arr::flatten($e->errors()));
        }

        $this->fail('Operasi seharusnya ditolak.');
    }

    public function test_prepare_returns_serials_when_count_equals_base_qty(): void
    {
        $result = $this->serials->prepare($this->item, 'SN001-SN003', '3.0000');

        $this->assertSame(['SN001', 'SN002', 'SN003'], $result);
    }

    public function test_prepare_rejects_count_that_differs_from_base_qty(): void
    {
        $messages = $this->messagesOf(fn () => $this->serials->prepare($this->item, "SN001\nSN002", 3));

        $this->assertStringContainsString('harus sama dengan qty', $messages[0]);
    }

    public function test_prepare_rejects_fractional_or_zero_qty(): void
    {
        $fraction = $this->messagesOf(fn () => $this->serials->prepare($this->item, 'SN001', '1.5'));
        $zero = $this->messagesOf(fn () => $this->serials->prepare($this->item, '', 0));

        $this->assertStringContainsString('bilangan bulat', $fraction[0]);
        $this->assertStringContainsString('lebih dari 0', $zero[0]);
    }

    public function test_prepare_rejects_item_without_serial(): void
    {
        $plain = $this->makeItem('Kabel', false);

        $messages = $this->messagesOf(fn () => $this->serials->prepare($plain, 'SN001', 1));

        $this->assertStringContainsString('tidak memakai nomor serial', $messages[0]);
    }

    public function test_prepare_rejects_duplicates_inside_the_input(): void
    {
        $messages = $this->messagesOf(fn () => $this->serials->prepare($this->item, "SN001\nSN001", 2));

        $this->assertStringContainsString('dobel', $messages[0]);
    }

    public function test_receive_registers_available_serials_with_warehouse_cost_and_history(): void
    {
        $this->receive(['SN001', 'SN002']);

        $row = $this->row('SN001');

        $this->assertSame(SerialNumber::STATUS_IN_STOCK, $row->status);
        $this->assertSame($this->main->id, $row->warehouse_id);
        $this->assertSame('1500.0000', $row->unit_cost);
        $this->assertNotNull($row->received_at);
        $this->assertSame(2, SerialHistory::count());

        $history = SerialHistory::query()->where('serial_number_id', $row->id)->firstOrFail();

        $this->assertSame('in', $history->event_type);
        $this->assertSame('DOC-001', $history->doc_number);
        $this->assertSame($this->actor->id, $history->created_by);
        $this->assertSame($this->main->id, $history->warehouse_id);
    }

    public function test_receive_rejects_serial_that_already_exists_for_the_same_item(): void
    {
        $this->receive(['SN001', 'SN002']);

        $messages = $this->messagesOf(fn () => $this->receive(['SN002', 'SN003']));

        $this->assertStringContainsString('SN002', $messages[0]);
        $this->assertSame(2, SerialNumber::count());
    }

    public function test_receive_rejects_serial_even_when_it_was_sold(): void
    {
        $this->receive(['SN001']);
        $this->sell(['SN001']);

        $this->messagesOf(fn () => $this->receive(['SN001']));

        $this->assertSame(SerialNumber::STATUS_SOLD, $this->row('SN001')->status);
    }

    public function test_same_serial_is_allowed_on_different_items(): void
    {
        $other = $this->makeItem('Monitor', true);

        $this->receive(['SN001']);
        $this->receive(['SN001'], $other);

        $this->assertSame(2, SerialNumber::where('serial_number', 'SN001')->count());
    }

    public function test_receive_rejects_duplicates_inside_the_list(): void
    {
        $messages = $this->messagesOf(fn () => $this->receive(['SN001', 'SN001']));

        $this->assertStringContainsString('dobel', $messages[0]);
        $this->assertSame(0, SerialNumber::count());
    }

    public function test_receive_is_all_or_nothing(): void
    {
        $this->receive(['SN002']);

        $this->messagesOf(fn () => $this->receive(['SN001', 'SN002', 'SN003']));

        $this->assertSame(1, SerialNumber::count());
        $this->assertSame(1, SerialHistory::count());
    }

    public function test_receive_rejects_item_without_serial(): void
    {
        $plain = $this->makeItem('Kabel', false);

        $messages = $this->messagesOf(fn () => $this->receive(['SN001'], $plain));

        $this->assertStringContainsString('tidak memakai nomor serial', $messages[0]);
    }

    public function test_issue_marks_serials_as_sold_with_time_and_history(): void
    {
        $this->receive(['SN001', 'SN002']);

        $this->sell(['SN001']);

        $sold = $this->row('SN001');

        $this->assertSame(SerialNumber::STATUS_SOLD, $sold->status);
        $this->assertNotNull($sold->sold_at);
        $this->assertSame(SerialNumber::STATUS_IN_STOCK, $this->row('SN002')->status);
        $this->assertSame(['in', 'sale'], $this->serials->history($this->item, 'SN001')->pluck('event_type')->all());
    }

    public function test_issue_to_supplier_marks_serial_as_returned(): void
    {
        $this->receive(['SN001']);

        $this->serials->issue(
            $this->item,
            $this->main->id,
            ['SN001'],
            SerialNumber::STATUS_RETURNED_TO_SUPPLIER,
            'purchase_return',
            $this->source,
            $this->actor,
        );

        $this->assertSame(SerialNumber::STATUS_RETURNED_TO_SUPPLIER, $this->row('SN001')->status);
        $this->assertNull($this->row('SN001')->sold_at);
    }

    public function test_issue_rejects_serial_that_is_not_available(): void
    {
        $this->receive(['SN001', 'SN002']);
        $this->sell(['SN001']);

        $messages = $this->messagesOf(fn () => $this->sell(['SN001', 'SN002']));

        $this->assertStringContainsString('SN001 (Terjual)', $messages[0]);
        $this->assertSame(SerialNumber::STATUS_IN_STOCK, $this->row('SN002')->status);
    }

    public function test_issue_rejects_unknown_serial_and_serial_in_another_warehouse(): void
    {
        $this->receive(['SN001'], null, $this->branch);

        $messages = $this->messagesOf(fn () => $this->sell(['SN001', 'SN999']));

        $this->assertStringContainsString('SN999', $messages[0]);
        $this->assertStringContainsString('gudang lain', $messages[1]);
        $this->assertSame(SerialNumber::STATUS_IN_STOCK, $this->row('SN001')->status);
    }

    public function test_issue_rejects_status_and_event_that_do_not_match(): void
    {
        $this->receive(['SN001']);

        $this->expectException(InvalidArgumentException::class);

        $this->serials->issue($this->item, $this->main->id, ['SN001'], SerialNumber::STATUS_SOLD, 'assembly', $this->source);
    }

    public function test_restore_returns_a_sold_serial_to_stock_in_the_chosen_warehouse(): void
    {
        $this->receive(['SN001']);
        $this->sell(['SN001']);

        $this->serials->restore(
            $this->item,
            $this->branch->id,
            ['SN001'],
            [SerialNumber::STATUS_SOLD],
            'sale_return',
            $this->source,
            $this->actor,
        );

        $row = $this->row('SN001');

        $this->assertSame(SerialNumber::STATUS_IN_STOCK, $row->status);
        $this->assertSame($this->branch->id, $row->warehouse_id);
        $this->assertNull($row->sold_at);
        $this->assertSame(
            ['in', 'sale', 'sale_return'],
            $this->serials->history($this->item, 'SN001')->pluck('event_type')->all(),
        );
    }

    public function test_restore_rejects_serial_that_is_still_in_stock_or_has_another_status(): void
    {
        $this->receive(['SN001', 'SN002']);
        $this->sell(['SN002']);

        $messages = $this->messagesOf(fn () => $this->serials->restore(
            $this->item,
            $this->main->id,
            ['SN001', 'SN002'],
            [SerialNumber::STATUS_RETURNED_TO_SUPPLIER],
            'void',
            $this->source,
        ));

        $this->assertStringContainsString('SN001 (Tersedia)', $messages[0]);
        $this->assertStringContainsString('SN002 (Terjual)', $messages[0]);
        $this->assertSame(SerialNumber::STATUS_SOLD, $this->row('SN002')->status);
    }

    public function test_transfer_moves_serials_between_warehouses_and_logs_it(): void
    {
        $this->receive(['SN001']);

        $this->serials->transfer($this->item, $this->main->id, $this->branch->id, ['SN001'], $this->source, $this->actor);

        $this->assertSame($this->branch->id, $this->row('SN001')->warehouse_id);
        $this->assertSame(['in', 'transfer'], $this->serials->history($this->item, 'SN001')->pluck('event_type')->all());
    }

    public function test_transfer_rejects_same_warehouse_and_wrong_source_warehouse(): void
    {
        $this->receive(['SN001']);

        $same = $this->messagesOf(fn () => $this->serials->transfer(
            $this->item, $this->main->id, $this->main->id, ['SN001'], $this->source,
        ));
        $wrong = $this->messagesOf(fn () => $this->serials->transfer(
            $this->item, $this->branch->id, $this->main->id, ['SN001'], $this->source,
        ));

        $this->assertStringContainsString('tidak boleh sama', $same[0]);
        $this->assertStringContainsString('gudang lain', $wrong[0]);
    }

    public function test_assert_available_passes_for_stock_and_fails_otherwise(): void
    {
        $this->receive(['SN001', 'SN002']);
        $this->sell(['SN002']);

        $this->serials->assertAvailable($this->item, $this->main->id, ['SN001']);

        $messages = $this->messagesOf(fn () => $this->serials->assertAvailable($this->item, $this->main->id, ['SN001', 'SN002']));

        $this->assertStringContainsString('SN002 (Terjual)', $messages[0]);
    }

    public function test_history_is_empty_for_unknown_serial(): void
    {
        $this->assertCount(0, $this->serials->history($this->item, 'TIDAK-ADA'));
    }
}