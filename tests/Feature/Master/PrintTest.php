<?php

namespace Tests\Feature\Master;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class PrintTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();

        $umumGroup = CustomerGroup::create(['code' => 'UMUM', 'name' => 'Umum', 'price_level' => 1, 'discount_percent' => 0, 'is_active' => true]);
        Customer::create([
            'customer_group_id' => $umumGroup->id,
            'code' => 'UMUM',
            'name' => 'Pelanggan Umum (Tunai)',
            'credit_limit' => 0,
            'term_days' => 0,
            'is_active' => true,
        ]);
    }

    public function test_supplier_print_contains_only_selected_rows(): void
    {
        $a = Supplier::create(['code' => 'SUP-001', 'name' => 'A', 'term_days' => 0]);
        Supplier::create(['code' => 'SUP-002', 'name' => 'B', 'term_days' => 0]);

        $this->get(route('master-data.suppliers.print', ['ids' => [$a->id]]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Suppliers/Print')
                ->has('suppliers', 1)
                ->where('suppliers.0.code', 'SUP-001'));
    }

    public function test_customer_print_follows_filters_when_nothing_selected(): void
    {
        $this->get(route('master-data.customers.print', ['active' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Customers/Print')
                ->has('customers', 1)); // hanya pelanggan Umum
    }
}
