import { hasPermission } from '@/lib/permissions';
import { type User } from '@/types';
import {
    BarChart3,
    BookOpen,
    Boxes,
    Database,
    LayoutGrid,
    Monitor,
    ReceiptText,
    RefreshCw,
    ShoppingBag,
    SlidersHorizontal,
    type LucideIcon,
} from 'lucide-react';

export interface SubMenuItem {
    key: string;
    label: string;
    href: string;
    permission: string;
}

export interface MainMenuItem {
    key: string;
    label: string;
    href: string;
    icon: LucideIcon;
    permission?: string;
    children?: SubMenuItem[];
}

export const MAIN_MENUS: MainMenuItem[] = [
    {
        key: 'dashboard',
        label: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        permission: 'dashboard.view',
    },
    {
        key: 'master-data',
        label: 'Master Data',
        href: '/master-data',
        icon: Database,
        children: [
            { key: 'master-data.items', label: 'Item', href: '/master-data/items', permission: 'master-data.items.view' },
            {
                key: 'master-data.items.bulk-price',
                label: 'Ubah Harga Massal',
                href: '/master-data/items/bulk-price',
                permission: 'master-data.items.bulk-price',
            },
            { key: 'master-data.suppliers', label: 'Supplier', href: '/master-data/suppliers', permission: 'master-data.suppliers.view' },
            {
                key: 'master-data.customers',
                label: 'Pelanggan & Grup',
                href: '/master-data/customers',
                permission: 'master-data.customers.view',
            },
            { key: 'master-data.salesmen', label: 'Sales', href: '/master-data/salesmen', permission: 'master-data.salesmen.view' },
            {
                key: 'master-data.references',
                label: 'Satuan, Jenis, Bank, Gudang',
                href: '/master-data/references',
                permission: 'master-data.references.view',
            },
        ],
    },
    {
        key: 'purchases',
        label: 'Pembelian',
        href: '/purchases',
        icon: ShoppingBag,
        children: [
            { key: 'purchases.orders', label: 'Pesanan / PO', href: '/purchases/orders', permission: 'purchases.orders.view' },
            { key: 'purchases.invoices', label: 'Pembelian', href: '/purchases/invoices', permission: 'purchases.invoices.view' },
            { key: 'purchases.returns', label: 'Retur Pembelian', href: '/purchases/returns', permission: 'purchases.returns.view' },
            { key: 'purchases.payments', label: 'Pembayaran Hutang', href: '/purchases/payments', permission: 'purchases.payments.view' },
        ],
    },
    {
        key: 'sales',
        label: 'Penjualan',
        href: '/sales',
        icon: ReceiptText,
        children: [
            { key: 'sales.orders', label: 'Pesanan Jual', href: '/sales/orders', permission: 'sales.orders.view' },
            { key: 'sales.invoices', label: 'Penjualan', href: '/sales/invoices', permission: 'sales.invoices.view' },
            { key: 'sales.returns', label: 'Retur Penjualan', href: '/sales/returns', permission: 'sales.returns.view' },
            { key: 'sales.payments', label: 'Pembayaran Piutang', href: '/sales/payments', permission: 'sales.payments.view' },
        ],
    },
    {
        key: 'pos',
        label: 'Kasir',
        href: '/pos',
        icon: Monitor,
        permission: 'pos.view',
    },
    {
        key: 'inventory',
        label: 'Persediaan',
        href: '/inventory',
        icon: Boxes,
        children: [
            { key: 'inventory.opening', label: 'Saldo Awal Stok', href: '/inventory/opening', permission: 'inventory.opening.view' },
            { key: 'inventory.in', label: 'Item Masuk', href: '/inventory/in', permission: 'inventory.in.view' },
            { key: 'inventory.out', label: 'Item Keluar', href: '/inventory/out', permission: 'inventory.out.view' },
            { key: 'inventory.opname', label: 'Stok Opname', href: '/inventory/opname', permission: 'inventory.opname.view' },
            { key: 'inventory.transfer', label: 'Transfer Gudang', href: '/inventory/transfer', permission: 'inventory.transfer.view' },
            { key: 'inventory.assembly', label: 'Perakitan', href: '/inventory/assembly', permission: 'inventory.assembly.view' },
            {
                key: 'inventory.stock-card',
                label: 'Kartu Stok & Saldo',
                href: '/inventory/stock-card',
                permission: 'inventory.stock-card.view',
            },
        ],
    },
    {
        key: 'accounting',
        label: 'Akuntansi',
        href: '/accounting',
        icon: BookOpen,
        children: [
            { key: 'accounting.accounts', label: 'Daftar Perkiraan', href: '/accounting/accounts', permission: 'accounting.accounts.view' },
            {
                key: 'accounting.account-settings',
                label: 'Setting Akun',
                href: '/accounting/account-settings',
                permission: 'accounting.account-settings.view',
            },
            { key: 'accounting.journals', label: 'Jurnal Umum', href: '/accounting/journals', permission: 'accounting.journals.view' },
            { key: 'accounting.cash-in', label: 'Kas Masuk', href: '/accounting/cash-in', permission: 'accounting.cash-in.view' },
            { key: 'accounting.cash-out', label: 'Kas Keluar', href: '/accounting/cash-out', permission: 'accounting.cash-out.view' },
            {
                key: 'accounting.cash-transfer',
                label: 'Transfer Kas',
                href: '/accounting/cash-transfer',
                permission: 'accounting.cash-transfer.view',
            },
        ],
    },
    {
        key: 'data-process',
        label: 'Proses Data',
        href: '/data-process',
        icon: RefreshCw,
        children: [
            {
                key: 'data-process.periods',
                label: 'Tutup & Buka Periode',
                href: '/data-process/periods',
                permission: 'data-process.periods.view',
            },
            { key: 'data-process.import', label: 'Impor Data', href: '/data-process/import', permission: 'data-process.import.view' },
            {
                key: 'data-process.backup',
                label: 'Backup & Restore',
                href: '/data-process/backup',
                permission: 'data-process.backup.view',
            },
        ],
    },
    {
        key: 'reports',
        label: 'Laporan',
        href: '/reports',
        icon: BarChart3,
        children: [
            { key: 'reports.sales', label: 'Penjualan', href: '/reports/sales', permission: 'reports.sales.view' },
            {
                key: 'reports.payables-receivables',
                label: 'Hutang Piutang',
                href: '/reports/payables-receivables',
                permission: 'reports.payables-receivables.view',
            },
            { key: 'reports.inventory', label: 'Persediaan', href: '/reports/inventory', permission: 'reports.inventory.view' },
            { key: 'reports.profit-loss', label: 'Laba Rugi', href: '/reports/profit-loss', permission: 'reports.profit-loss.view' },
        ],
    },
    {
        key: 'settings',
        label: 'Pengaturan',
        href: '/settings',
        icon: SlidersHorizontal,
        children: [
            { key: 'settings.users', label: 'Pengguna', href: '/settings/users', permission: 'settings.users.view' },
            { key: 'settings.roles', label: 'Grup Akses', href: '/settings/roles', permission: 'settings.roles.view' },
            { key: 'settings.audit-logs', label: 'Log Aktivitas', href: '/settings/audit-logs', permission: 'settings.audit-logs.view' },
            { key: 'settings.general', label: 'Perusahaan & Umum', href: '/settings/general', permission: 'settings.general.view' },
            {
                key: 'settings.number-formats',
                label: 'Format Nomor',
                href: '/settings/number-formats',
                permission: 'settings.number-formats.view',
            },
        ],
    },
];

export function filterMenusForUser(menus: MainMenuItem[], user: User | null | undefined): MainMenuItem[] {
    return menus.reduce<MainMenuItem[]>((acc, menu) => {
        if (menu.children && menu.children.length > 0) {
            const visibleChildren = menu.children.filter((sub) => hasPermission(user, sub.permission));
            if (visibleChildren.length > 0) {
                acc.push({
                    ...menu,
                    children: visibleChildren,
                });
            }
            return acc;
        }

        if (hasPermission(user, menu.permission)) {
            acc.push(menu);
        }

        return acc;
    }, []);
}
