<?php

namespace Tests\Feature\Master;

use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class CustomerGroupTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();

        CustomerGroup::create(['code' => 'UMUM', 'name' => 'Umum', 'price_level' => 1, 'discount_percent' => 0, 'is_active' => true]);
        CustomerGroup::create(['code' => 'GROSIR', 'name' => 'Grosir', 'price_level' => 2, 'discount_percent' => 5, 'is_active' => true]);
        CustomerGroup::create(['code' => 'MEMBER', 'name' => 'Member', 'price_level' => 3, 'discount_percent' => 2, 'is_active' => true]);
    }

    private function payload(array $o = []): array
    {
        return array_merge(['name' => 'Reseller', 'price_level' => 2, 'discount_percent' => 5, 'is_active' => true], $o);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->post(route('master-data.customer-groups.store'), $this->payload(['code' => 'GRP-900']))->assertSessionHasNoErrors();
        $this->post(route('master-data.customer-groups.store'), $this->payload(['code' => 'GRP-900', 'name' => 'Lain']))
            ->assertSessionHasErrors('code');
    }

    public function test_used_group_cannot_be_deleted(): void
    {
        $group = CustomerGroup::where('name', 'Grosir')->firstOrFail();
        Customer::create([
            'customer_group_id' => $group->id, 'code' => 'PLG-0900', 'name' => 'Toko A',
            'credit_limit' => 0, 'term_days' => 0,
        ]);

        $this->delete(route('master-data.customer-groups.destroy', $group))->assertSessionHasErrors('base');

        $this->assertDatabaseHas('customer_groups', ['id' => $group->id]);
    }

    public function test_system_group_cannot_be_deleted_or_deactivated(): void
    {
        $umum = CustomerGroup::where('name', 'Umum')->firstOrFail();

        $this->delete(route('master-data.customer-groups.destroy', $umum))->assertSessionHasErrors('base');
        $this->put(route('master-data.customer-groups.update', $umum), $this->payload(['name' => 'Umum', 'is_active' => false]))
            ->assertSessionHasErrors('base');

        $this->assertDatabaseHas('customer_groups', ['id' => $umum->id, 'is_active' => true]);
    }

    public function test_unused_group_can_be_deleted(): void
    {
        $group = CustomerGroup::where('name', 'Member')->firstOrFail();

        $this->delete(route('master-data.customer-groups.destroy', $group))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('customer_groups', ['id' => $group->id]);
    }
}
