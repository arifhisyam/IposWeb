<?php

namespace Tests\Feature\Master;

use App\Models\Sale;
use App\Models\SaleSalesman;
use App\Models\Salesman;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class SalesmanTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'name' => 'Andi', 'phone' => '0811', 'email' => 'andi@example.com',
            'commission_type' => 'percent_sale', 'commission_rate' => 2.5, 'is_active' => true,
        ], $o);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->post(route('master-data.salesmen.store'), $this->payload(['code' => 'SLS-900']))->assertSessionHasNoErrors();
        $this->post(route('master-data.salesmen.store'), $this->payload(['code' => 'SLS-900', 'name' => 'Budi']))
            ->assertSessionHasErrors('code');
    }

    public function test_invalid_commission_is_rejected(): void
    {
        $this->post(route('master-data.salesmen.store'), $this->payload(['commission_rate' => 101]))
            ->assertSessionHasErrors('commission_rate');
        $this->post(route('master-data.salesmen.store'), $this->payload(['commission_rate' => -1]))
            ->assertSessionHasErrors('commission_rate');
        $this->post(route('master-data.salesmen.store'), $this->payload(['commission_type' => 'lain']))
            ->assertSessionHasErrors('commission_type');
    }

    public function test_used_salesman_cannot_be_deleted(): void
    {
        $warehouse = Warehouse::create(['code' => 'GD-1', 'name' => 'Gudang', 'is_default' => true, 'is_active' => true]);
        $user = User::firstOrFail();

        $sale = Sale::create([
            'doc_number' => 'INV-001',
            'doc_date' => now()->toDateString(),
            'sold_at' => now(),
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
        ]);

        $s = Salesman::create($this->payload(['code' => 'SLS-001']));
        SaleSalesman::create([
            'sale_id' => $sale->id,
            'salesman_id' => $s->id,
            'slot_number' => 1,
        ]);

        $this->delete(route('master-data.salesmen.destroy', $s))->assertSessionHasErrors('base');

        $this->assertDatabaseHas('salesmen', ['id' => $s->id]);
    }

    public function test_unused_salesman_can_be_deleted_and_bulk_deactivated(): void
    {
        $a = Salesman::create($this->payload(['code' => 'SLS-001']));
        $b = Salesman::create($this->payload(['code' => 'SLS-002', 'name' => 'Budi']));

        $this->post(route('master-data.salesmen.bulk-deactivate'), ['ids' => [$a->id]])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->is_active);

        $this->delete(route('master-data.salesmen.destroy', $b))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('salesmen', ['id' => $b->id]);
    }
}
