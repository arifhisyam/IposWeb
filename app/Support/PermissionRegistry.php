<?php

namespace App\Support;

use App\Models\User;

class PermissionRegistry
{
    public const ACTIONS = [
        'view' => 'Lihat',
        'create' => 'Tambah',
        'edit' => 'Ubah',
        'cancel' => 'Batal',
        'print' => 'Cetak',
        'export' => 'Ekspor',
        'bulk-price' => 'Ubah Harga Massal',
    ];

    public const SPECIAL_VIEW_COST = 'special.view_cost';

    public const SPECIAL_EDIT_PRICE = 'special.edit_price';

    public const SPECIAL_GIVE_DISCOUNT = 'special.give_discount';

    public const SPECIAL_SELL_BELOW_COST = 'special.sell_below_cost';

    /**
     * Menu matrix definitions ordered as displayed in navigation & role editor.
     *
     * @return list<array{
     *     key: string,
     *     module: string,
     *     group_label: string,
     *     label: string,
     *     route_name: string,
     *     actions: list<string>
     * }>
     */
    public static function menus(): array
    {
        return [
            [
                'key' => 'dashboard',
                'module' => 'dashboard',
                'group_label' => 'Dashboard',
                'label' => 'Dashboard',
                'route_name' => 'dashboard',
                'actions' => ['view'],
            ],
            [
                'key' => 'master-data.items',
                'module' => 'master-data',
                'group_label' => 'Master Data',
                'label' => 'Item',
                'route_name' => 'master-data.items',
                'actions' => ['view', 'create', 'edit', 'export', 'bulk-price'],
            ],
            [
                'key' => 'master-data.suppliers',
                'module' => 'master-data',
                'group_label' => 'Master Data',
                'label' => 'Supplier',
                'route_name' => 'master-data.suppliers',
                'actions' => ['view', 'create', 'edit', 'export'],
            ],
            [
                'key' => 'master-data.customers',
                'module' => 'master-data',
                'group_label' => 'Master Data',
                'label' => 'Pelanggan & Grup',
                'route_name' => 'master-data.customers',
                'actions' => ['view', 'create', 'edit', 'export'],
            ],
            [
                'key' => 'master-data.salesmen',
                'module' => 'master-data',
                'group_label' => 'Master Data',
                'label' => 'Sales',
                'route_name' => 'master-data.salesmen',
                'actions' => ['view', 'create', 'edit', 'export'],
            ],
            [
                'key' => 'master-data.references',
                'module' => 'master-data',
                'group_label' => 'Master Data',
                'label' => 'Satuan, Jenis, Bank, Gudang',
                'route_name' => 'master-data.references',
                'actions' => ['view', 'create', 'edit', 'export'],
            ],
            [
                'key' => 'purchases.orders',
                'module' => 'purchases',
                'group_label' => 'Pembelian',
                'label' => 'Pesanan / PO',
                'route_name' => 'purchases.orders',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'purchases.invoices',
                'module' => 'purchases',
                'group_label' => 'Pembelian',
                'label' => 'Pembelian',
                'route_name' => 'purchases.invoices',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'purchases.returns',
                'module' => 'purchases',
                'group_label' => 'Pembelian',
                'label' => 'Retur Pembelian',
                'route_name' => 'purchases.returns',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'purchases.payments',
                'module' => 'purchases',
                'group_label' => 'Pembelian',
                'label' => 'Pembayaran Hutang',
                'route_name' => 'purchases.payments',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'sales.orders',
                'module' => 'sales',
                'group_label' => 'Penjualan',
                'label' => 'Pesanan Jual',
                'route_name' => 'sales.orders',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'sales.invoices',
                'module' => 'sales',
                'group_label' => 'Penjualan',
                'label' => 'Penjualan',
                'route_name' => 'sales.invoices',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'sales.returns',
                'module' => 'sales',
                'group_label' => 'Penjualan',
                'label' => 'Retur Penjualan',
                'route_name' => 'sales.returns',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'sales.payments',
                'module' => 'sales',
                'group_label' => 'Penjualan',
                'label' => 'Pembayaran Piutang',
                'route_name' => 'sales.payments',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'pos',
                'module' => 'pos',
                'group_label' => 'Kasir',
                'label' => 'Kasir (POS)',
                'route_name' => 'pos.index',
                'actions' => ['view', 'create', 'cancel', 'print'],
            ],
            [
                'key' => 'inventory.opening',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Saldo Awal Stok',
                'route_name' => 'inventory.opening',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'inventory.in',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Item Masuk',
                'route_name' => 'inventory.in',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'inventory.out',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Item Keluar',
                'route_name' => 'inventory.out',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'inventory.opname',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Stok Opname',
                'route_name' => 'inventory.opname',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'inventory.transfer',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Transfer Gudang',
                'route_name' => 'inventory.transfer',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'inventory.assembly',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Perakitan',
                'route_name' => 'inventory.assembly',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'inventory.stock-card',
                'module' => 'inventory',
                'group_label' => 'Persediaan',
                'label' => 'Kartu Stok & Saldo',
                'route_name' => 'inventory.stock-card',
                'actions' => ['view', 'print', 'export'],
            ],
            [
                'key' => 'accounting.accounts',
                'module' => 'accounting',
                'group_label' => 'Akuntansi',
                'label' => 'Daftar Perkiraan',
                'route_name' => 'accounting.accounts',
                'actions' => ['view', 'create', 'edit', 'export'],
            ],
            [
                'key' => 'accounting.account-settings',
                'module' => 'accounting',
                'group_label' => 'Akuntansi',
                'label' => 'Setting Akun',
                'route_name' => 'accounting.account-settings',
                'actions' => ['view', 'edit'],
            ],
            [
                'key' => 'accounting.journals',
                'module' => 'accounting',
                'group_label' => 'Akuntansi',
                'label' => 'Jurnal Umum',
                'route_name' => 'accounting.journals',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'accounting.cash-in',
                'module' => 'accounting',
                'group_label' => 'Akuntansi',
                'label' => 'Kas Masuk',
                'route_name' => 'accounting.cash-in',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'accounting.cash-out',
                'module' => 'accounting',
                'group_label' => 'Akuntansi',
                'label' => 'Kas Keluar',
                'route_name' => 'accounting.cash-out',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'accounting.cash-transfer',
                'module' => 'accounting',
                'group_label' => 'Akuntansi',
                'label' => 'Transfer Kas',
                'route_name' => 'accounting.cash-transfer',
                'actions' => ['view', 'create', 'edit', 'cancel', 'print', 'export'],
            ],
            [
                'key' => 'data-process.periods',
                'module' => 'data-process',
                'group_label' => 'Proses Data',
                'label' => 'Tutup & Buka Periode',
                'route_name' => 'data-process.periods',
                'actions' => ['view', 'create', 'edit'],
            ],
            [
                'key' => 'data-process.import',
                'module' => 'data-process',
                'group_label' => 'Proses Data',
                'label' => 'Impor Data',
                'route_name' => 'data-process.import',
                'actions' => ['view', 'create'],
            ],
            [
                'key' => 'data-process.backup',
                'module' => 'data-process',
                'group_label' => 'Proses Data',
                'label' => 'Backup & Restore',
                'route_name' => 'data-process.backup',
                'actions' => ['view', 'create', 'export'],
            ],
            [
                'key' => 'reports.sales',
                'module' => 'reports',
                'group_label' => 'Laporan',
                'label' => 'Laporan Penjualan',
                'route_name' => 'reports.sales',
                'actions' => ['view', 'print', 'export'],
            ],
            [
                'key' => 'reports.payables-receivables',
                'module' => 'reports',
                'group_label' => 'Laporan',
                'label' => 'Laporan Hutang Piutang',
                'route_name' => 'reports.payables-receivables',
                'actions' => ['view', 'print', 'export'],
            ],
            [
                'key' => 'reports.inventory',
                'module' => 'reports',
                'group_label' => 'Laporan',
                'label' => 'Laporan Persediaan',
                'route_name' => 'reports.inventory',
                'actions' => ['view', 'print', 'export'],
            ],
            [
                'key' => 'reports.profit-loss',
                'module' => 'reports',
                'group_label' => 'Laporan',
                'label' => 'Laporan Laba Rugi',
                'route_name' => 'reports.profit-loss',
                'actions' => ['view', 'print', 'export'],
            ],
            [
                'key' => 'settings.users',
                'module' => 'settings',
                'group_label' => 'Pengaturan',
                'label' => 'Pengguna',
                'route_name' => 'settings.users.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            [
                'key' => 'settings.roles',
                'module' => 'settings',
                'group_label' => 'Pengaturan',
                'label' => 'Grup Akses',
                'route_name' => 'settings.roles.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            [
                'key' => 'settings.audit-logs',
                'module' => 'settings',
                'group_label' => 'Pengaturan',
                'label' => 'Log Aktivitas',
                'route_name' => 'settings.audit-logs.index',
                'actions' => ['view', 'export'],
            ],
            [
                'key' => 'settings.general',
                'module' => 'settings',
                'group_label' => 'Pengaturan',
                'label' => 'Perusahaan & Umum',
                'route_name' => 'settings.general',
                'actions' => ['view', 'edit'],
            ],
            [
                'key' => 'settings.number-formats',
                'module' => 'settings',
                'group_label' => 'Pengaturan',
                'label' => 'Format Nomor',
                'route_name' => 'settings.number-formats',
                'actions' => ['view', 'edit'],
            ],
        ];
    }

    /**
     * Special rights outside standard menu CRUD actions.
     *
     * @return list<array{code: string, name: string, description: string}>
     */
    public static function specialPermissions(): array
    {
        return [
            [
                'code' => self::SPECIAL_VIEW_COST,
                'name' => 'Lihat HPP',
                'description' => 'Melihat harga pokok penjualan, harga beli terakhir, dan margin pada master/transaksi/laporan.',
            ],
            [
                'code' => self::SPECIAL_EDIT_PRICE,
                'name' => 'Ubah Harga',
                'description' => 'Mengubah harga jual langsung pada kasir maupun transaksi penjualan.',
            ],
            [
                'code' => self::SPECIAL_GIVE_DISCOUNT,
                'name' => 'Beri Diskon',
                'description' => 'Memberikan diskon manual pada transaksi penjualan sesuai batas maksimal grup.',
            ],
            [
                'code' => self::SPECIAL_SELL_BELOW_COST,
                'name' => 'Jual di Bawah HPP',
                'description' => 'Mengizinkan harga jual bersih di bawah HPP item saat transaksi.',
            ],
        ];
    }

    /**
     * Flat list of all permission records for seeding and validation.
     *
     * @return list<array{code: string, module: string, name: string, description: string|null}>
     */
    public static function all(): array
    {
        $items = [];

        foreach (self::menus() as $menu) {
            foreach ($menu['actions'] as $action) {
                $actionLabel = self::ACTIONS[$action] ?? ucfirst($action);
                $items[] = [
                    'code' => "{$menu['key']}.{$action}",
                    'module' => $menu['module'],
                    'name' => "{$actionLabel} {$menu['label']}",
                    'description' => "Hak {$actionLabel} pada menu {$menu['group_label']} - {$menu['label']}",
                ];
            }
        }

        foreach (self::specialPermissions() as $special) {
            $items[] = [
                'code' => $special['code'],
                'module' => 'special',
                'name' => $special['name'],
                'description' => $special['description'],
            ];
        }

        return $items;
    }

    /**
     * All valid permission codes.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    /**
     * View permission codes belonging to a top-level module.
     *
     * @return list<string>
     */
    public static function viewCodesForModule(string $module): array
    {
        $codes = [];
        foreach (self::menus() as $menu) {
            if ($menu['module'] === $module && in_array('view', $menu['actions'], true)) {
                $codes[] = "{$menu['key']}.view";
            }
        }

        return $codes;
    }

    /**
     * Resolve the first route name the user is allowed to open after login.
     */
    public static function firstAccessibleRouteName(User $user): ?string
    {
        foreach (self::menus() as $menu) {
            if ($user->hasPermission("{$menu['key']}.view")) {
                return $menu['route_name'];
            }
        }

        return null;
    }
}
