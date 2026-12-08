<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountPeriodBalance;
use App\Models\Bank;
use App\Models\CashierShift;
use App\Models\CashTransaction;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemDiscount;
use App\Models\ItemPrice;
use App\Models\ItemUnit;
use App\Models\Payable;
use App\Models\Period;
use App\Models\PointLedger;
use App\Models\PointRedemption;
use App\Models\PointReward;
use App\Models\PointRule;
use App\Models\Purchase;
use App\Models\Receivable;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Salesman;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_runs_idempotently_and_seeds_core_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->is_super_admin);
        $this->assertTrue($admin->hasPermission('pos.access'));
        $this->assertSame('100.0000', $admin->maxDiscountPercent());
        $this->assertSame('GD-UTAMA', $admin->defaultWarehouse()?->code);

        $cashierRole = Role::where('code', 'cashier')->firstOrFail();
        $this->assertSame('10.0000', $cashierRole->max_discount_percent);

        $this->assertNotNull(Company::where('code', 'MAIN')->first());
        $this->assertNotNull(Period::where('status', 'open')->first());
        $this->assertGreaterThan(10, Account::count());
        $this->assertNotNull(PointRule::where('code', 'PR-DEFAULT')->first());
    }

    public function test_item_pricing_discounts_and_opening_balances_work_as_designed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $unitPcs = Unit::where('code', 'PCS')->firstOrFail();
        $unitBox = Unit::where('code', 'BOX')->firstOrFail();
        $warehouse = Warehouse::where('code', 'GD-UTAMA')->firstOrFail();
        $supplier = Supplier::where('code', 'SUP-001')->firstOrFail();
        $customer = Customer::where('code', 'CUST-001')->firstOrFail();
        $salesman = Salesman::where('code', 'SLS-001')->firstOrFail();
        $bank = Bank::where('code', 'KAS')->firstOrFail();
        $account = Account::where('code', '6101')->firstOrFail();
        $period = Period::firstOrFail();
        $user = User::where('username', 'admin')->firstOrFail();

        $item = Item::create([
            'code' => 'ITM-001',
            'name' => 'Mouse Wireless',
            'item_type' => 'goods',
            'base_unit_id' => $unitPcs->id,
            'default_supplier_id' => $supplier->id,
            'min_stock' => '5.0000',
            'avg_cost' => '50000.0000',
            'price_mode' => 'customer_level',
            'uses_serial' => false,
        ]);

        $itemUnitBox = ItemUnit::create([
            'item_id' => $item->id,
            'unit_id' => $unitBox->id,
            'conversion_factor' => '10.0000',
            'barcode' => '8990001000012',
            'is_base' => false,
        ]);

        ItemPrice::create([
            'item_id' => $item->id,
            'item_unit_id' => $itemUnitBox->id,
            'price_level' => 2,
            'min_qty' => '1.0000',
            'sale_price' => '650000.00',
        ]);

        ItemDiscount::create([
            'item_id' => $item->id,
            'item_unit_id' => $itemUnitBox->id,
            'min_qty' => '2.0000',
            'discount_chain' => '10+5',
            'discount_amount' => '0.00',
        ]);

        $openingPayable = Payable::create([
            'supplier_id' => $supplier->id,
            'purchase_id' => null,
            'source_type' => 'opening',
            'doc_number' => 'SA-HTG-001',
            'doc_date' => '2026-12-01',
            'original_amount' => '1000000.00',
            'remaining_amount' => '1000000.00',
        ]);
        $this->assertNull($openingPayable->purchase_id);
        $this->assertSame('opening', $openingPayable->source_type);

        $openingReceivable = Receivable::create([
            'customer_id' => $customer->id,
            'sale_id' => null,
            'source_type' => 'opening',
            'doc_number' => 'SA-PTG-001',
            'doc_date' => '2026-12-01',
            'original_amount' => '500000.00',
            'remaining_amount' => '500000.00',
        ]);
        $this->assertNull($openingReceivable->sale_id);

        $cashTx = CashTransaction::create([
            'doc_number' => 'KK/202612/0001',
            'doc_date' => '2026-12-08',
            'tx_type' => 'out',
            'bank_id' => $bank->id,
            'amount' => '250000.00',
            'description' => 'Pembayaran biaya operasional',
            'created_by' => $user->id,
        ]);

        $cashTx->lines()->create([
            'line_no' => 1,
            'account_id' => $account->id,
            'amount' => '250000.00',
            'description' => 'Komisi sales',
        ]);
        $this->assertCount(1, $cashTx->lines);

        $salesOrder = SalesOrder::create([
            'doc_number' => 'SO/202612/0001',
            'order_type' => 'order',
            'doc_date' => '2026-12-08',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'subtotal' => '650000.00',
            'discount_chain' => '10+2',
            'discount_amount' => '76700.00',
            'grand_total' => '573300.00',
        ]);

        $salesOrder->salesmen()->create([
            'salesman_id' => $salesman->id,
            'slot_number' => 1,
            'share_percent' => '100.0000',
            'commission_amount' => '0.00',
        ]);
        $this->assertCount(1, $salesOrder->salesmen);

        $shift = CashierShift::create([
            'shift_number' => 'SH/20261208/001',
            'user_id' => $user->id,
            'warehouse_id' => $warehouse->id,
            'bank_id' => $bank->id,
            'opened_at' => now(),
            'opening_cash' => '200000.00',
            'status' => 'open',
        ]);

        $sale = Sale::create([
            'doc_number' => 'POS/20261208/0001',
            'idempotency_key' => 'pos-req-0001',
            'channel' => 'pos',
            'doc_date' => '2026-12-08',
            'sold_at' => now(),
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'cashier_shift_id' => $shift->id,
            'grand_total' => '573300.00',
        ]);
        $this->assertSame($shift->id, $sale->cashierShift->id);

        $purchase = Purchase::create([
            'doc_number' => 'PB/202612/0001',
            'doc_date' => '2026-12-08',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'payment_type' => 'mixed',
            'grand_total' => '1000000.00',
            'paid_amount' => '400000.00',
            'payable_amount' => '600000.00',
        ]);
        $purchase->payments()->create([
            'payment_method' => 'cash',
            'bank_id' => $bank->id,
            'amount' => '400000.00',
        ]);
        $purchase->payments()->create([
            'payment_method' => 'credit',
            'amount' => '600000.00',
        ]);
        $this->assertCount(2, $purchase->payments);

        $reward = PointReward::create([
            'code' => 'RWD-001',
            'name' => 'Voucher Belanja Rp25.000',
            'reward_type' => 'voucher',
            'points_required' => '250.00',
            'voucher_value' => '25000.00',
        ]);

        $redemption = PointRedemption::create([
            'doc_number' => 'PT/202612/0001',
            'doc_date' => '2026-12-08',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'total_points' => '250.00',
        ]);
        $redemption->lines()->create([
            'point_reward_id' => $reward->id,
            'qty' => '1.0000',
            'points_per_unit' => '250.00',
            'total_points' => '250.00',
        ]);

        PointLedger::create([
            'customer_id' => $customer->id,
            'movement_date' => now(),
            'direction' => 'expire',
            'source_type' => 'system_expiry',
            'source_id' => 1,
            'points' => '10.00',
            'remaining_points' => '0.00',
            'balance_after' => '0.00',
            'expires_at' => now(),
        ]);

        AccountPeriodBalance::create([
            'period_id' => $period->id,
            'account_id' => $account->id,
            'opening' => '0.00',
            'debit' => '250000.00',
            'credit' => '0.00',
            'closing' => '250000.00',
        ]);

        $this->expectException(QueryException::class);
        AccountPeriodBalance::create([
            'period_id' => $period->id,
            'account_id' => $account->id,
            'opening' => '0.00',
            'debit' => '0.00',
            'credit' => '0.00',
            'closing' => '0.00',
        ]);
    }
}
