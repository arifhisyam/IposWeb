<?php

namespace Tests\Feature\Master;

use App\Models\Payable;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class SupplierTest extends TestCase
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
            'name' => 'PT Sumber Jaya', 'contact_person' => 'Bu Dewi', 'phone' => '081234567901',
            'address' => 'Jl. Mawar 1', 'city' => 'Jakarta', 'term_days' => 30, 'is_active' => true,
        ], $o);
    }

    public function test_code_is_generated_when_blank(): void
    {
        $this->post(route('master-data.suppliers.store'), $this->payload())->assertSessionHasNoErrors();

        $this->assertStringStartsWith('SUP-', Supplier::firstOrFail()->code);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->post(route('master-data.suppliers.store'), $this->payload(['code' => 'SUP-900']))->assertSessionHasNoErrors();
        $this->post(route('master-data.suppliers.store'), $this->payload(['code' => 'SUP-900', 'name' => 'Lain']))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_code_cannot_be_changed_on_update(): void
    {
        $s = Supplier::create(['code' => 'SUP-001', 'name' => 'A', 'term_days' => 0]);

        $this->put(route('master-data.suppliers.update', $s), $this->payload(['code' => 'SUP-777']))
            ->assertSessionHasErrors('code');
    }

    public function test_used_supplier_cannot_be_deleted(): void
    {
        $s = Supplier::create(['code' => 'SUP-001', 'name' => 'A', 'term_days' => 0]);
        Payable::create([
            'supplier_id' => $s->id,
            'source_type' => 'opening',
            'doc_number' => 'OP-001',
            'doc_date' => now()->toDateString(),
            'original_amount' => 1000,
            'remaining_amount' => 1000,
            'status' => 'open',
        ]);

        $this->delete(route('master-data.suppliers.destroy', $s))->assertSessionHasErrors('base');

        $this->assertDatabaseHas('suppliers', ['id' => $s->id]);
    }

    public function test_unused_supplier_can_be_deleted(): void
    {
        $s = Supplier::create(['code' => 'SUP-001', 'name' => 'A', 'term_days' => 0]);

        $this->delete(route('master-data.suppliers.destroy', $s))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('suppliers', ['id' => $s->id]);
    }

    public function test_bulk_deactivate(): void
    {
        $a = Supplier::create(['code' => 'SUP-001', 'name' => 'A', 'term_days' => 0]);
        $b = Supplier::create(['code' => 'SUP-002', 'name' => 'B', 'term_days' => 0]);

        $this->post(route('master-data.suppliers.bulk-deactivate'), ['ids' => [$a->id, $b->id]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('suppliers', ['id' => $a->id, 'is_active' => false]);
        $this->assertDatabaseHas('suppliers', ['id' => $b->id, 'is_active' => false]);
    }

    public function test_filters_city_active_and_debt(): void
    {
        $a = Supplier::create(['code' => 'SUP-001', 'name' => 'A', 'city' => 'Jakarta', 'term_days' => 0]);
        Supplier::create(['code' => 'SUP-002', 'name' => 'B', 'city' => 'Bandung', 'term_days' => 0, 'is_active' => false]);
        Payable::create([
            'supplier_id' => $a->id,
            'source_type' => 'opening',
            'doc_number' => 'OP-001',
            'doc_date' => now()->toDateString(),
            'original_amount' => 500,
            'remaining_amount' => 500,
            'status' => 'open',
        ]);

        $svc = app(\App\Services\SupplierService::class);

        $this->assertCount(1, $svc->query(['city' => 'Jakarta'])->get());
        $this->assertCount(1, $svc->query(['active' => 1])->get());
        $this->assertCount(1, $svc->query(['has_debt' => 1])->get());
        $this->assertCount(2, $svc->query([])->get());
    }
}
