<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['code' => 'dashboard.view', 'module' => 'dashboard', 'name' => 'Lihat Dashboard'],
            ['code' => 'master-data.items.view', 'module' => 'master-data', 'name' => 'Lihat Item'],
            ['code' => 'master-data.items.manage', 'module' => 'master-data', 'name' => 'Kelola Item'],
            ['code' => 'master-data.suppliers.view', 'module' => 'master-data', 'name' => 'Lihat Supplier'],
            ['code' => 'master-data.suppliers.manage', 'module' => 'master-data', 'name' => 'Kelola Supplier'],
            ['code' => 'master-data.customers.view', 'module' => 'master-data', 'name' => 'Lihat Pelanggan & Grup'],
            ['code' => 'master-data.customers.manage', 'module' => 'master-data', 'name' => 'Kelola Pelanggan & Grup'],
            ['code' => 'master-data.salesmen.view', 'module' => 'master-data', 'name' => 'Lihat Sales'],
            ['code' => 'master-data.salesmen.manage', 'module' => 'master-data', 'name' => 'Kelola Sales'],
            ['code' => 'master-data.references.view', 'module' => 'master-data', 'name' => 'Lihat Referensi Master'],
            ['code' => 'master-data.references.manage', 'module' => 'master-data', 'name' => 'Kelola Referensi Master'],

            ['code' => 'purchases.orders.manage', 'module' => 'purchases', 'name' => 'Kelola Pesanan Pembelian'],
            ['code' => 'purchases.invoices.manage', 'module' => 'purchases', 'name' => 'Kelola Pembelian'],
            ['code' => 'purchases.invoices.post', 'module' => 'purchases', 'name' => 'Posting Pembelian'],
            ['code' => 'purchases.invoices.cancel', 'module' => 'purchases', 'name' => 'Batal Pembelian'],
            ['code' => 'purchases.returns.manage', 'module' => 'purchases', 'name' => 'Kelola Retur Pembelian'],
            ['code' => 'purchases.payments.manage', 'module' => 'purchases', 'name' => 'Kelola Pembayaran Hutang'],

            ['code' => 'sales.orders.manage', 'module' => 'sales', 'name' => 'Kelola Pesanan Penjualan'],
            ['code' => 'sales.invoices.manage', 'module' => 'sales', 'name' => 'Kelola Penjualan'],
            ['code' => 'sales.invoices.post', 'module' => 'sales', 'name' => 'Posting Penjualan'],
            ['code' => 'sales.invoices.cancel', 'module' => 'sales', 'name' => 'Batal Penjualan'],
            ['code' => 'sales.returns.manage', 'module' => 'sales', 'name' => 'Kelola Retur Penjualan'],
            ['code' => 'sales.payments.manage', 'module' => 'sales', 'name' => 'Kelola Pembayaran Piutang'],

            ['code' => 'pos.access', 'module' => 'pos', 'name' => 'Akses Kasir POS'],
            ['code' => 'pos.shift.manage', 'module' => 'pos', 'name' => 'Buka & Tutup Shift Kasir'],
            ['code' => 'pos.cancel', 'module' => 'pos', 'name' => 'Batal Transaksi POS'],

            ['code' => 'inventory.manage', 'module' => 'inventory', 'name' => 'Kelola Dokumen Persediaan'],
            ['code' => 'inventory.post', 'module' => 'inventory', 'name' => 'Posting Dokumen Persediaan'],
            ['code' => 'inventory.cancel', 'module' => 'inventory', 'name' => 'Batal Dokumen Persediaan'],

            ['code' => 'accounting.manage', 'module' => 'accounting', 'name' => 'Kelola Akuntansi & Kas'],
            ['code' => 'accounting.post', 'module' => 'accounting', 'name' => 'Posting Jurnal & Kas'],
            ['code' => 'accounting.cancel', 'module' => 'accounting', 'name' => 'Batal Jurnal & Kas'],

            ['code' => 'data-process.period.manage', 'module' => 'data-process', 'name' => 'Tutup & Buka Periode'],
            ['code' => 'data-process.import-export', 'module' => 'data-process', 'name' => 'Impor & Backup Data'],

            ['code' => 'reports.sales.view', 'module' => 'reports', 'name' => 'Laporan Penjualan'],
            ['code' => 'reports.payables-receivables.view', 'module' => 'reports', 'name' => 'Laporan Hutang Piutang'],
            ['code' => 'reports.inventory.view', 'module' => 'reports', 'name' => 'Laporan Persediaan'],
            ['code' => 'reports.profit-loss.view', 'module' => 'reports', 'name' => 'Laporan Laba Rugi'],

            ['code' => 'settings.manage', 'module' => 'settings', 'name' => 'Kelola Pengaturan & Pengguna'],
        ];

        $permissionIdsByCode = [];
        foreach ($permissions as $item) {
            $permission = Permission::updateOrCreate(
                ['code' => $item['code']],
                [
                    'module' => $item['module'],
                    'name' => $item['name'],
                ]
            );
            $permissionIdsByCode[$item['code']] = $permission->id;
        }

        $roles = [
            [
                'code' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Akses penuh seluruh sistem',
                'max_discount_percent' => '100.0000',
                'permissions' => array_keys($permissionIdsByCode),
            ],
            [
                'code' => 'owner',
                'name' => 'Pemilik',
                'description' => 'Akses penuh operasional, laporan, dan pengaturan',
                'max_discount_percent' => '100.0000',
                'permissions' => array_keys($permissionIdsByCode),
            ],
            [
                'code' => 'admin',
                'name' => 'Admin Backoffice & Gudang',
                'description' => 'Pengelolaan master, pembelian, penjualan, dan persediaan',
                'max_discount_percent' => '25.0000',
                'permissions' => [
                    'dashboard.view',
                    'master-data.items.view',
                    'master-data.items.manage',
                    'master-data.suppliers.view',
                    'master-data.suppliers.manage',
                    'master-data.customers.view',
                    'master-data.customers.manage',
                    'master-data.salesmen.view',
                    'master-data.references.view',
                    'purchases.orders.manage',
                    'purchases.invoices.manage',
                    'purchases.invoices.post',
                    'purchases.returns.manage',
                    'purchases.payments.manage',
                    'sales.orders.manage',
                    'sales.invoices.manage',
                    'sales.invoices.post',
                    'sales.returns.manage',
                    'sales.payments.manage',
                    'inventory.manage',
                    'inventory.post',
                    'reports.sales.view',
                    'reports.payables-receivables.view',
                    'reports.inventory.view',
                ],
            ],
            [
                'code' => 'cashier',
                'name' => 'Kasir',
                'description' => 'Operasional kasir POS dan shift kasir',
                'max_discount_percent' => '10.0000',
                'permissions' => [
                    'dashboard.view',
                    'master-data.items.view',
                    'master-data.customers.view',
                    'pos.access',
                    'pos.shift.manage',
                ],
            ],
            [
                'code' => 'accounting',
                'name' => 'Akunting',
                'description' => 'Pengelolaan jurnal, kas, hutang piutang, periode, dan laporan',
                'max_discount_percent' => '0.0000',
                'permissions' => [
                    'dashboard.view',
                    'purchases.payments.manage',
                    'sales.payments.manage',
                    'accounting.manage',
                    'accounting.post',
                    'accounting.cancel',
                    'data-process.period.manage',
                    'reports.sales.view',
                    'reports.payables-receivables.view',
                    'reports.inventory.view',
                    'reports.profit-loss.view',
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

            if ($roleData['code'] === 'super_admin') {
                $superAdminRoleId = $role->id;
            }
        }

        $adminUser = User::where('username', 'admin')->first();
        if ($adminUser !== null && $superAdminRoleId !== null) {
            $adminUser->roles()->syncWithoutDetaching([$superAdminRoleId]);
        }
    }
}
