<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Salesman;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Menentukan apakah sebuah data master sudah dipakai data lain.
 * Data terpakai tidak boleh dihapus, hanya dinonaktifkan.
 */
class MasterUsageService
{
    /**
     * Daftar kolom (tabel, kolom) yang merujuk ke tiap master.
     * Tes MasterFoundationTest memastikan daftar ini sama dengan foreign key di skema,
     * jadi migration baru yang lupa didaftarkan akan membuat tes gagal.
     *
     * @var array<class-string<Model>, list<array{0: string, 1: string}>>
     */
    public const REFERENCES = [
        Unit::class => [
            ['items', 'base_unit_id'],
            ['item_units', 'unit_id'],
            ['assembly_components', 'component_unit_id'],
        ],
        Category::class => [
            ['items', 'category_id'],
            ['categories', 'parent_id'],
        ],
        Bank::class => [
            ['down_payments', 'bank_id'],
            ['cashier_shifts', 'bank_id'],
            ['purchases', 'bank_id'],
            ['purchase_payments', 'bank_id'],
            ['purchase_returns', 'bank_id'],
            ['sale_payments', 'bank_id'],
            ['sale_returns', 'bank_id'],
            ['payments', 'bank_id'],
            ['cash_transactions', 'bank_id'],
            ['cash_transfers', 'from_bank_id'],
            ['cash_transfers', 'to_bank_id'],
        ],
        Warehouse::class => [
            ['user_warehouse', 'warehouse_id'],
            ['stock_balances', 'warehouse_id'],
            ['stock_movements', 'warehouse_id'],
            ['serial_numbers', 'warehouse_id'],
            ['serial_histories', 'warehouse_id'],
            ['stock_opening_balances', 'warehouse_id'],
            ['stock_adjustments', 'warehouse_id'],
            ['stock_opnames', 'warehouse_id'],
            ['stock_transfers', 'from_warehouse_id'],
            ['stock_transfers', 'to_warehouse_id'],
            ['stock_assemblies', 'warehouse_id'],
            ['purchase_orders', 'warehouse_id'],
            ['sales_orders', 'warehouse_id'],
            ['cashier_shifts', 'warehouse_id'],
            ['purchases', 'warehouse_id'],
            ['purchase_returns', 'warehouse_id'],
            ['sales', 'warehouse_id'],
            ['sale_returns', 'warehouse_id'],
            ['held_sales', 'warehouse_id'],
            ['point_redemptions', 'warehouse_id'],
        ],
        Supplier::class => [
            ['items', 'default_supplier_id'],
            ['purchase_orders', 'supplier_id'],
            ['down_payments', 'supplier_id'],
            ['purchases', 'supplier_id'],
            ['purchase_returns', 'supplier_id'],
            ['payables', 'supplier_id'],
            ['payments', 'supplier_id'],
        ],
        CustomerGroup::class => [
            ['customers', 'customer_group_id'],
            ['item_discounts', 'customer_group_id'],
            ['point_rules', 'customer_group_id'],
        ],
        Customer::class => [
            ['sales_orders', 'customer_id'],
            ['down_payments', 'customer_id'],
            ['sales', 'customer_id'],
            ['sale_returns', 'customer_id'],
            ['held_sales', 'customer_id'],
            ['point_redemptions', 'customer_id'],
            ['point_ledger', 'customer_id'],
            ['receivables', 'customer_id'],
            ['payments', 'customer_id'],
        ],
        Salesman::class => [
            ['sales_order_salesmen', 'salesman_id'],
            ['sale_salesmen', 'salesman_id'],
        ],
    ];

    /**
     * @param  Model|class-string<Model>  $record
     * @return list<array{0: string, 1: string}>
     */
    public function references(Model|string $record): array
    {
        $class = $record instanceof Model ? $record::class : $record;

        return self::REFERENCES[$class]
            ?? throw new InvalidArgumentException("Model {$class} tidak terdaftar sebagai master data.");
    }

    public function isUsed(Model $record): bool
    {
        foreach ($this->references($record) as [$table, $column]) {
            if (DB::table($table)->where($column, $record->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @throws ValidationException bila data sudah dipakai.
     */
    public function assertDeletable(Model $record, string $label = 'Data'): void
    {
        if ($this->isUsed($record)) {
            throw ValidationException::withMessages([
                'delete' => "{$label} sudah dipakai sehingga tidak dapat dihapus. Nonaktifkan saja.",
            ]);
        }
    }
}