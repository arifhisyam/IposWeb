<?php

namespace Tests\Feature\Master;

use App\Http\Requests\ItemRequest;
use App\Models\AssemblyComponent;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Unit;
use App\Services\AssemblyCompositionService;
use App\Services\ItemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssemblyCompositionServiceTest extends TestCase
{
    use RefreshDatabase;

    private Unit $pcs;

    private Unit $dus;

    private Unit $set;

    private ItemService $items;

    private AssemblyCompositionService $composition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->dus = Unit::create(['code' => 'DUS', 'name' => 'Dus', 'is_active' => true]);
        $this->set = Unit::create(['code' => 'SET', 'name' => 'Set', 'is_active' => true]);
        $this->items = app(ItemService::class);
        $this->composition = app(AssemblyCompositionService::class);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function item(string $name, string $type = 'goods', array $extra = []): Item
    {
        return $this->items->create(array_merge([
            'name' => $name,
            'item_type' => $type,
            'base_unit_id' => $this->pcs->id,
        ], $type === 'assembly' ? ['assembly_mode' => 'stock'] : [], $extra));
    }

    /**
     * Barang dengan satuan Pcs (dasar) dan Dus (10 Pcs).
     *
     * @param  array<string, mixed>  $extra
     */
    private function boxed(string $name, array $extra = []): Item
    {
        return $this->item($name, 'goods', $extra + ['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
            ['unit_id' => $this->dus->id, 'conversion_factor' => 10],
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Item $component, Unit $unit, string|int $qty): array
    {
        return ['component_item_id' => $component->id, 'unit_id' => $unit->id, 'qty' => $qty];
    }

    /**
     * @return array<string, list<string>>
     */
    private function errorsOf(callable $action): array
    {
        try {
            $action();
        } catch (ValidationException $e) {
            return $e->errors();
        }

        $this->fail('Operasi seharusnya ditolak.');
    }

    private function componentCountOf(Item $assembly): int
    {
        return AssemblyComponent::where('assembly_item_id', $assembly->id)->count();
    }

    public function test_sync_stores_qty_base_qty_and_order(): void
    {
        $a = $this->item('Kabel');
        $b = $this->boxed('Baterai');
        $x = $this->item('Paket Hemat', 'assembly');

        $this->composition->sync($x, [$this->row($a, $this->pcs, 2), $this->row($b, $this->dus, '1.5')]);

        $rows = AssemblyComponent::where('assembly_item_id', $x->id)->orderBy('sort_order')->get();

        $this->assertCount(2, $rows);
        $this->assertSame($a->id, $rows[0]->component_item_id);
        $this->assertSame('2.0000', $rows[0]->base_qty);
        $this->assertSame($b->id, $rows[1]->component_item_id);
        $this->assertSame('1.5000', $rows[1]->qty);
        $this->assertSame('15.0000', $rows[1]->base_qty);
        $this->assertSame($this->dus->id, $rows[1]->component_unit_id);
        $this->assertSame(1, $rows[1]->sort_order);
    }

    public function test_item_cannot_contain_itself(): void
    {
        $x = $this->item('Paket A', 'assembly');

        $errors = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($x, $this->pcs, 1)]));

        $this->assertStringContainsString('dirinya sendiri', $errors['components.0.component_item_id'][0]);
    }

    public function test_direct_cycle_is_rejected(): void
    {
        $x = $this->item('Paket X', 'assembly');
        $y = $this->item('Paket Y', 'assembly');

        $this->composition->sync($x, [$this->row($y, $this->pcs, 1)]);

        $errors = $this->errorsOf(fn () => $this->composition->sync($y, [$this->row($x, $this->pcs, 1)]));

        $this->assertStringContainsString('melingkar', $errors['components.0.component_item_id'][0]);
        $this->assertSame(0, $this->componentCountOf($y));
    }

    public function test_indirect_cycle_is_rejected(): void
    {
        $x = $this->item('Paket X', 'assembly');
        $y = $this->item('Paket Y', 'assembly');
        $z = $this->item('Paket Z', 'assembly');

        $this->composition->sync($x, [$this->row($y, $this->pcs, 1)]);
        $this->composition->sync($y, [$this->row($z, $this->pcs, 1)]);

        $errors = $this->errorsOf(fn () => $this->composition->sync($z, [$this->row($x, $this->pcs, 1)]));

        $this->assertStringContainsString('melingkar', $errors['components.0.component_item_id'][0]);
        $this->assertSame(0, $this->componentCountOf($z));
    }

    public function test_cycle_is_found_on_any_row_not_only_the_first(): void
    {
        $a = $this->item('Kabel');
        $x = $this->item('Paket X', 'assembly');
        $y = $this->item('Paket Y', 'assembly');

        $this->composition->sync($x, [$this->row($y, $this->pcs, 1)]);

        $errors = $this->errorsOf(fn () => $this->composition->sync($y, [
            $this->row($a, $this->pcs, 1),
            $this->row($x, $this->pcs, 1),
        ]));

        $this->assertArrayHasKey('components.1.component_item_id', $errors);
    }

    public function test_nested_assemblies_and_shared_components_are_allowed(): void
    {
        $a = $this->item('Kabel');
        $x = $this->item('Paket X', 'assembly');
        $y = $this->item('Paket Y', 'assembly');
        $z = $this->item('Paket Z', 'assembly');

        // Belah ketupat: X memuat Y dan Z, keduanya memuat A.
        $this->composition->sync($y, [$this->row($a, $this->pcs, 1)]);
        $this->composition->sync($z, [$this->row($a, $this->pcs, 2)]);
        $this->composition->sync($x, [$this->row($y, $this->pcs, 1), $this->row($z, $this->pcs, 1)]);

        $this->assertSame(2, $this->componentCountOf($x));
    }

    public function test_service_and_non_inventory_cannot_be_components(): void
    {
        $service = $this->item('Ongkos Pasang', 'service');
        $other = $this->item('Biaya Lain', 'non_inventory');
        $x = $this->item('Paket X', 'assembly');

        $first = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($service, $this->pcs, 1)]));
        $second = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($other, $this->pcs, 1)]));

        $this->assertStringContainsString('tidak bisa menjadi komponen', $first['components.0.component_item_id'][0]);
        $this->assertStringContainsString('tidak bisa menjadi komponen', $second['components.0.component_item_id'][0]);
    }

    public function test_unit_must_belong_to_the_component(): void
    {
        $b = $this->boxed('Baterai');
        $x = $this->item('Paket X', 'assembly');

        $errors = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($b, $this->set, 1)]));

        $this->assertArrayHasKey('components.0.unit_id', $errors);
    }

    public function test_same_component_cannot_appear_twice(): void
    {
        $a = $this->item('Kabel');
        $x = $this->item('Paket X', 'assembly');

        $errors = $this->errorsOf(fn () => $this->composition->sync($x, [
            $this->row($a, $this->pcs, 1),
            $this->row($a, $this->pcs, 2),
        ]));

        $this->assertStringContainsString('dua kali', $errors['components.1.component_item_id'][0]);
    }

    public function test_serial_component_needs_whole_qty_in_base_unit(): void
    {
        $s = $this->boxed('Laptop', ['uses_serial' => true]);
        $x = $this->item('Paket X', 'assembly');

        $fraction = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($s, $this->pcs, '1.5')]));

        $this->assertStringContainsString('bilangan bulat', $fraction['components.0.qty'][0]);

        // 0,5 Dus = 5 Pcs, hasil konversinya bulat sehingga boleh.
        $this->composition->sync($x, [$this->row($s, $this->dus, '0.5')]);

        $this->assertSame('5.0000', AssemblyComponent::where('assembly_item_id', $x->id)->firstOrFail()->base_qty);
    }

    public function test_qty_must_be_positive_and_conversion_must_fit_four_decimals(): void
    {
        $half = $this->item('Pita', 'goods', ['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
            ['unit_id' => $this->set->id, 'conversion_factor' => '0.5'],
        ]]);
        $x = $this->item('Paket X', 'assembly');

        $zero = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($half, $this->pcs, 0)]));
        $tiny = $this->errorsOf(fn () => $this->composition->sync($x, [$this->row($half, $this->set, '0.0001')]));

        $this->assertStringContainsString('lebih dari 0', $zero['components.0.qty'][0]);
        $this->assertStringContainsString('lebih dari 4 desimal', $tiny['components.0.qty'][0]);
    }

    public function test_assembly_needs_a_component_and_other_types_cannot_have_any(): void
    {
        $a = $this->item('Kabel');
        $x = $this->item('Paket X', 'assembly');

        $empty = $this->errorsOf(fn () => $this->composition->sync($x, []));
        $wrong = $this->errorsOf(fn () => $this->composition->sync($a, [$this->row($a, $this->pcs, 1)]));

        $this->assertStringContainsString('minimal satu komponen', $empty['components'][0]);
        $this->assertStringContainsString('hanya untuk item bertipe Rakitan', $wrong['components'][0]);

        // Daftar kosong untuk item biasa tidak apa-apa.
        $this->composition->sync($a, []);
        $this->assertSame(0, $this->componentCountOf($a));
    }

    public function test_sync_replaces_rows_and_audits_only_real_changes(): void
    {
        $a = $this->item('Kabel');
        $b = $this->boxed('Baterai');
        $x = $this->item('Paket X', 'assembly');

        $this->composition->sync($x, [$this->row($a, $this->pcs, 1), $this->row($b, $this->dus, 1)]);
        $this->composition->sync($x, [$this->row($b, $this->dus, 1)]);

        $rows = AssemblyComponent::where('assembly_item_id', $x->id)->get();

        $this->assertCount(1, $rows);
        $this->assertSame($b->id, $rows[0]->component_item_id);
        $this->assertSame(2, AuditLog::where('action', 'item.components.update')->where('auditable_id', $x->id)->count());

        // Kirim ulang isi yang sama: tidak ada perubahan, tidak ada log baru.
        $this->composition->sync($x, [$this->row($b, $this->dus, 1)]);

        $this->assertSame(2, AuditLog::where('action', 'item.components.update')->where('auditable_id', $x->id)->count());
    }

    public function test_inactive_component_is_rejected_when_added_but_kept_when_already_there(): void
    {
        $a = $this->item('Kabel');
        $c = $this->item('Casing');
        $x = $this->item('Paket X', 'assembly');

        $this->composition->sync($x, [$this->row($a, $this->pcs, 1)]);
        $this->items->setActive($a, false);
        $this->items->setActive($c, false);

        $this->composition->sync($x, [$this->row($a, $this->pcs, 3)]);

        $errors = $this->errorsOf(fn () => $this->composition->sync($x, [
            $this->row($a, $this->pcs, 3),
            $this->row($c, $this->pcs, 1),
        ]));

        $this->assertStringContainsString('nonaktif', $errors['components.1.component_item_id'][0]);
    }

    public function test_item_service_saves_components_with_create_and_update(): void
    {
        $a = $this->item('Kabel');
        $b = $this->boxed('Baterai');

        $x = $this->item('Paket X', 'assembly', ['components' => [$this->row($a, $this->pcs, 2)]]);

        $this->assertSame(1, $this->componentCountOf($x));

        // Tanpa kunci "components" komposisi tidak disentuh.
        $this->items->update($x, ['name' => 'Paket X Baru']);
        $this->assertSame(1, $this->componentCountOf($x));

        $this->items->update($x, ['components' => [$this->row($b, $this->dus, 1)]]);

        $row = AssemblyComponent::where('assembly_item_id', $x->id)->firstOrFail();
        $this->assertSame($b->id, $row->component_item_id);
    }

    public function test_item_service_clears_components_when_item_stops_being_an_assembly(): void
    {
        $a = $this->item('Kabel');
        $x = $this->item('Paket X', 'assembly', ['components' => [$this->row($a, $this->pcs, 2)]]);

        $this->items->update($x, ['item_type' => 'goods']);

        $this->assertSame(0, $this->componentCountOf($x));
    }

    public function test_item_service_rejects_components_on_a_non_assembly_item(): void
    {
        $a = $this->item('Kabel');

        $errors = $this->errorsOf(fn () => $this->item('Barang Biasa', 'goods', ['components' => [$this->row($a, $this->pcs, 1)]]));

        $this->assertArrayHasKey('components', $errors);
        $this->assertSame(0, Item::where('name', 'Barang Biasa')->count());
    }

    public function test_request_rules_validate_the_component_rows(): void
    {
        $a = $this->item('Kabel');

        $validator = Validator::make([
            'name' => 'Paket X',
            'item_type' => 'assembly',
            'assembly_mode' => 'stock',
            'base_unit_id' => $this->pcs->id,
            'components' => [
                $this->row($a, $this->pcs, 0),
                $this->row($a, $this->pcs, '1.23456'),
            ],
        ], ItemRequest::baseRules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('components.0.qty'));
        $this->assertTrue($validator->errors()->has('components.1.qty'));
        $this->assertTrue($validator->errors()->has('components.0.component_item_id'));
    }

    public function test_form_rows_describe_each_component_with_its_units(): void
    {
        $s = $this->boxed('Laptop', ['uses_serial' => true]);
        $x = $this->item('Paket X', 'assembly');

        $this->composition->sync($x, [$this->row($s, $this->dus, 2)]);

        $rows = $this->composition->formRows($x);

        $this->assertCount(1, $rows);
        $this->assertSame($s->id, $rows[0]['component_item_id']);
        $this->assertSame($this->dus->id, $rows[0]['unit_id']);
        $this->assertSame('2.0000', $rows[0]['qty']);
        $this->assertTrue($rows[0]['item']['uses_serial']);
        $this->assertSame([$this->pcs->id, $this->dus->id], array_column($rows[0]['item']['units'], 'unit_id'));
    }
}
