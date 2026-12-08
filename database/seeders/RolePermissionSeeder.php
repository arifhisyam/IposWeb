<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = PermissionRegistry::all();
        $validCodes = array_column($definitions, 'code');

        $permissionIdsByCode = [];
        foreach ($definitions as $item) {
            $permission = Permission::updateOrCreate(
                ['code' => $item['code']],
                [
                    'module' => $item['module'],
                    'name' => $item['name'],
                    'description' => $item['description'],
                ]
            );
            $permissionIdsByCode[$item['code']] = $permission->id;
        }

        Permission::query()->whereNotIn('code', $validCodes)->delete();

        $allCodes = array_keys($permissionIdsByCode);

        $roles = [
            [
                'code' => Role::CODE_SUPER_ADMIN,
                'name' => 'Super Admin',
                'description' => 'Akses penuh seluruh sistem termasuk manajemen super admin',
                'max_discount_percent' => '100.0000',
                'permissions' => $allCodes,
            ],
            [
                'code' => 'owner',
                'name' => 'Pemilik',
                'description' => 'Akses penuh operasional, laporan, dan pengaturan toko',
                'max_discount_percent' => '100.0000',
                'permissions' => $allCodes,
            ],
            [
                'code' => 'admin',
                'name' => 'Admin',
                'description' => 'Pengelolaan master data, pembelian, penjualan, persediaan, dan laporan operasional',
                'max_discount_percent' => '25.0000',
                'permissions' => [
                    'dashboard.view',
                    'master-data.items.view',
                    'master-data.items.create',
                    'master-data.items.edit',
                    'master-data.items.export',
                    'master-data.suppliers.view',
                    'master-data.suppliers.create',
                    'master-data.suppliers.edit',
                    'master-data.suppliers.export',
                    'master-data.customers.view',
                    'master-data.customers.create',
                    'master-data.customers.edit',
                    'master-data.customers.export',
                    'master-data.salesmen.view',
                    'master-data.salesmen.create',
                    'master-data.salesmen.edit',
                    'master-data.references.view',
                    'master-data.references.create',
                    'master-data.references.edit',
                    'purchases.orders.view',
                    'purchases.orders.create',
                    'purchases.orders.edit',
                    'purchases.orders.print',
                    'purchases.orders.export',
                    'purchases.invoices.view',
                    'purchases.invoices.create',
                    'purchases.invoices.edit',
                    'purchases.invoices.print',
                    'purchases.invoices.export',
                    'purchases.returns.view',
                    'purchases.returns.create',
                    'purchases.returns.print',
                    'purchases.payments.view',
                    'purchases.payments.create',
                    'purchases.payments.print',
                    'sales.orders.view',
                    'sales.orders.create',
                    'sales.orders.edit',
                    'sales.orders.print',
                    'sales.orders.export',
                    'sales.invoices.view',
                    'sales.invoices.create',
                    'sales.invoices.edit',
                    'sales.invoices.print',
                    'sales.invoices.export',
                    'sales.returns.view',
                    'sales.returns.create',
                    'sales.returns.print',
                    'sales.payments.view',
                    'sales.payments.create',
                    'sales.payments.print',
                    'inventory.opening.view',
                    'inventory.opening.create',
                    'inventory.in.view',
                    'inventory.in.create',
                    'inventory.in.print',
                    'inventory.out.view',
                    'inventory.out.create',
                    'inventory.out.print',
                    'inventory.opname.view',
                    'inventory.opname.create',
                    'inventory.opname.print',
                    'inventory.transfer.view',
                    'inventory.transfer.create',
                    'inventory.transfer.print',
                    'inventory.assembly.view',
                    'inventory.assembly.create',
                    'inventory.assembly.print',
                    'inventory.stock-card.view',
                    'inventory.stock-card.print',
                    'inventory.stock-card.export',
                    'reports.sales.view',
                    'reports.sales.print',
                    'reports.sales.export',
                    'reports.payables-receivables.view',
                    'reports.payables-receivables.print',
                    'reports.payables-receivables.export',
                    'reports.inventory.view',
                    'reports.inventory.print',
                    'reports.inventory.export',
                    PermissionRegistry::SPECIAL_VIEW_COST,
                    PermissionRegistry::SPECIAL_EDIT_PRICE,
                    PermissionRegistry::SPECIAL_GIVE_DISCOUNT,
                ],
            ],
            [
                'code' => 'cashier',
                'name' => 'Kasir',
                'description' => 'Operasional kasir POS, lihat item, dan kelola pelanggan walk-in',
                'max_discount_percent' => '10.0000',
                'permissions' => [
                    'dashboard.view',
                    'master-data.items.view',
                    'master-data.customers.view',
                    'master-data.customers.create',
                    'pos.view',
                    'pos.create',
                    'pos.print',
                    PermissionRegistry::SPECIAL_GIVE_DISCOUNT,
                ],
            ],
            [
                'code' => 'warehouse',
                'name' => 'Gudang',
                'description' => 'Pengelolaan stok, penerimaan, pengeluaran, opname, transfer, dan perakitan barang',
                'max_discount_percent' => '0.0000',
                'permissions' => [
                    'dashboard.view',
                    'master-data.items.view',
                    'master-data.items.create',
                    'master-data.items.edit',
                    'master-data.references.view',
                    'purchases.orders.view',
                    'purchases.orders.print',
                    'purchases.invoices.view',
                    'purchases.invoices.create',
                    'purchases.invoices.edit',
                    'purchases.invoices.print',
                    'inventory.opening.view',
                    'inventory.opening.create',
                    'inventory.opening.edit',
                    'inventory.opening.print',
                    'inventory.opening.export',
                    'inventory.in.view',
                    'inventory.in.create',
                    'inventory.in.edit',
                    'inventory.in.print',
                    'inventory.in.export',
                    'inventory.out.view',
                    'inventory.out.create',
                    'inventory.out.edit',
                    'inventory.out.print',
                    'inventory.out.export',
                    'inventory.opname.view',
                    'inventory.opname.create',
                    'inventory.opname.edit',
                    'inventory.opname.print',
                    'inventory.opname.export',
                    'inventory.transfer.view',
                    'inventory.transfer.create',
                    'inventory.transfer.edit',
                    'inventory.transfer.print',
                    'inventory.transfer.export',
                    'inventory.assembly.view',
                    'inventory.assembly.create',
                    'inventory.assembly.edit',
                    'inventory.assembly.print',
                    'inventory.assembly.export',
                    'inventory.stock-card.view',
                    'inventory.stock-card.print',
                    'inventory.stock-card.export',
                    'reports.inventory.view',
                    'reports.inventory.print',
                    'reports.inventory.export',
                ],
            ],
            [
                'code' => 'accounting',
                'name' => 'Akuntan',
                'description' => 'Pengelolaan jurnal, kas, hutang piutang, tutup periode, dan laporan keuangan',
                'max_discount_percent' => '0.0000',
                'permissions' => [
                    'dashboard.view',
                    'purchases.payments.view',
                    'purchases.payments.create',
                    'purchases.payments.edit',
                    'purchases.payments.cancel',
                    'purchases.payments.print',
                    'purchases.payments.export',
                    'sales.payments.view',
                    'sales.payments.create',
                    'sales.payments.edit',
                    'sales.payments.cancel',
                    'sales.payments.print',
                    'sales.payments.export',
                    'accounting.accounts.view',
                    'accounting.accounts.create',
                    'accounting.accounts.edit',
                    'accounting.accounts.export',
                    'accounting.account-settings.view',
                    'accounting.account-settings.edit',
                    'accounting.journals.view',
                    'accounting.journals.create',
                    'accounting.journals.edit',
                    'accounting.journals.cancel',
                    'accounting.journals.print',
                    'accounting.journals.export',
                    'accounting.cash-in.view',
                    'accounting.cash-in.create',
                    'accounting.cash-in.edit',
                    'accounting.cash-in.cancel',
                    'accounting.cash-in.print',
                    'accounting.cash-in.export',
                    'accounting.cash-out.view',
                    'accounting.cash-out.create',
                    'accounting.cash-out.edit',
                    'accounting.cash-out.cancel',
                    'accounting.cash-out.print',
                    'accounting.cash-out.export',
                    'accounting.cash-transfer.view',
                    'accounting.cash-transfer.create',
                    'accounting.cash-transfer.edit',
                    'accounting.cash-transfer.cancel',
                    'accounting.cash-transfer.print',
                    'accounting.cash-transfer.export',
                    'data-process.periods.view',
                    'data-process.periods.create',
                    'data-process.periods.edit',
                    'reports.sales.view',
                    'reports.sales.print',
                    'reports.sales.export',
                    'reports.payables-receivables.view',
                    'reports.payables-receivables.print',
                    'reports.payables-receivables.export',
                    'reports.inventory.view',
                    'reports.inventory.print',
                    'reports.inventory.export',
                    'reports.profit-loss.view',
                    'reports.profit-loss.print',
                    'reports.profit-loss.export',
                    PermissionRegistry::SPECIAL_VIEW_COST,
                ],
            ],
        ];

        $superAdminRoleId = null;
        foreach ($roles as $roleData) {
            $role = Role::updateOrCreate(
                ['code' => $roleData['code']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                    'max_discount_percent' => $roleData['max_discount_percent'],
                    'is_system' => true,
                ]
            );

            $syncIds = array_values(array_intersect_key(
                $permissionIdsByCode,
                array_flip($roleData['permissions'])
            ));
            $role->permissions()->sync($syncIds);

            if ($roleData['code'] === Role::CODE_SUPER_ADMIN) {
                $superAdminRoleId = $role->id;
            }
        }

        $adminUser = User::where('username', 'admin')->first();
        if ($adminUser !== null && $superAdminRoleId !== null) {
            $adminUser->roles()->syncWithoutDetaching([$superAdminRoleId]);
        }
    }
}
