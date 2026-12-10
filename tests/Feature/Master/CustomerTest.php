<?php

namespace Tests\Feature\Master;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Receivable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();

        $umumGroup = CustomerGroup::create(['code' => 'UMUM', 'name' => 'Umum', 'price_level' => 1, 'discount_percent' => 0, 'is_active' => true]);
        CustomerGroup::create(['code' => 'GROSIR', 'name' => 'Grosir', 'price_level' => 2, 'discount_percent' => 5, 'is_active' => true]);
        CustomerGroup::create(['code' => 'MEMBER', 'name' => 'Member', 'price_level' => 3, 'discount_percent' => 2, 'is_active' => true]);

        Customer::create([
            'customer_group_id' => $umumGroup->id,
            'code' => 'UMUM',
            'name' => 'Pelanggan Umum (Tunai)',
            'credit_limit' => 0,
            'term_days' => 0,
            'is_active' => true,
        ]);
    }

    private function group(string $name): CustomerGroup
    {
        return CustomerGroup::where('name', $name)->firstOrFail();
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'customer_group_id' => $this->group('Member')->id, 'name' => 'Bu Retna', 'phone' => '085766001188',
            'address' => 'Jl. Melati 2', 'credit_limit' => 2000000, 'term_days' => 14, 'is_active' => true,
        ], $o);
    }

    private function umum(): Customer
    {
        return Customer::where('code', 'UMUM')->firstOrFail();
    }

    private function make(string $code, string $group = 'Member'): Customer
    {
        return Customer::create([
            'code' => $code, 'customer_group_id' => $this->group($group)->id, 'name' => "P {$code}",
            'credit_limit' => 0, 'term_days' => 0,
        ]);
    }

    public function test_general_customer_is_seeded(): void
    {
        $this->assertSame('UMUM', $this->umum()->code);
        $this->assertTrue($this->umum()->is_general);
    }

    public function test_code_is_generated_after_general(): void
    {
        $this->post(route('master-data.customers.store'), $this->payload())->assertSessionHasNoErrors();

        $created = Customer::where('name', 'Bu Retna')->firstOrFail();
        $this->assertStringStartsWith('PLG-', $created->code);
        $this->assertNotSame('UMUM', $created->code);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->post(route('master-data.customers.store'), $this->payload(['code' => 'PLG-0900']))->assertSessionHasNoErrors();
        $this->post(route('master-data.customers.store'), $this->payload(['code' => 'PLG-0900', 'name' => 'Lain']))
            ->assertSessionHasErrors('code');
        $this->post(route('master-data.customers.store'), $this->payload(['code' => 'UMUM', 'name' => 'Lain']))
            ->assertSessionHasErrors('code');
    }

    public function test_used_customer_cannot_be_deleted(): void
    {
        $c = $this->make('PLG-0100');
        Receivable::create([
            'customer_id' => $c->id,
            'source_type' => 'opening',
            'doc_number' => 'OP-001',
            'doc_date' => now()->toDateString(),
            'original_amount' => 1000,
            'remaining_amount' => 1000,
            'status' => 'open',
        ]);

        $this->delete(route('master-data.customers.destroy', $c))->assertSessionHasErrors('base');

        $this->assertDatabaseHas('customers', ['id' => $c->id]);
    }

    public function test_unused_customer_can_be_deleted(): void
    {
        $c = $this->make('PLG-0100');

        $this->delete(route('master-data.customers.destroy', $c))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('customers', ['id' => $c->id]);
    }

    public function test_general_customer_is_protected(): void
    {
        $umum = $this->umum();

        $this->delete(route('master-data.customers.destroy', $umum))->assertSessionHasErrors('base');
        $this->put(route('master-data.customers.update', $umum), $this->payload())->assertSessionHasErrors('base');
        $this->post(route('master-data.customers.bulk-deactivate'), ['ids' => [$umum->id]])->assertSessionHasErrors('base');
        $this->post(route('master-data.customers.bulk-group'), [
            'ids' => [$umum->id], 'customer_group_id' => $this->group('Grosir')->id,
        ])->assertSessionHasErrors('base');

        $umum->refresh();
        $this->assertTrue($umum->is_active);
        $this->assertSame('Umum', $umum->group->name);
    }

    public function test_bulk_change_group(): void
    {
        $a = $this->make('PLG-0100');
        $b = $this->make('PLG-0101');
        $grosir = $this->group('Grosir');

        $this->post(route('master-data.customers.bulk-group'), [
            'ids' => [$a->id, $b->id], 'customer_group_id' => $grosir->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($grosir->id, $a->fresh()->customer_group_id);
        $this->assertSame($grosir->id, $b->fresh()->customer_group_id);
    }

    public function test_bulk_deactivate_and_filters(): void
    {
        $a = $this->make('PLG-0100', 'Grosir');
        $this->make('PLG-0101', 'Member');
        Receivable::create([
            'customer_id' => $a->id,
            'source_type' => 'opening',
            'doc_number' => 'OP-001',
            'doc_date' => now()->toDateString(),
            'original_amount' => 500,
            'remaining_amount' => 500,
            'status' => 'open',
        ]);

        $svc = app(\App\Services\CustomerService::class);
        $this->assertCount(1, $svc->query(['group_id' => $this->group('Grosir')->id])->get());
        $this->assertCount(1, $svc->query(['has_receivable' => 1])->get());

        $this->post(route('master-data.customers.bulk-deactivate'), ['ids' => [$a->id]])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->is_active);
        $this->assertCount(2, $svc->query(['active' => 1])->get()); // Umum + PLG-0101
    }
}
