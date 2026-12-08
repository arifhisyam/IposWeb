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
}

export interface MainMenuItem {
    key: string;
    label: string;
    href: string;
    icon: LucideIcon;
    children?: SubMenuItem[];
}

export const MAIN_MENUS: MainMenuItem[] = [
    {
        key: 'dashboard',
        label: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        key: 'master-data',
        label: 'Master Data',
        href: '/master-data',
        icon: Database,
        children: [
            { key: 'master-data.items', label: 'Item', href: '/master-data/items' },
            { key: 'master-data.suppliers', label: 'Supplier', href: '/master-data/suppliers' },
            { key: 'master-data.customers', label: 'Pelanggan & Grup', href: '/master-data/customers' },
            { key: 'master-data.salesmen', label: 'Sales', href: '/master-data/salesmen' },
            { key: 'master-data.references', label: 'Satuan, Jenis, Bank, Gudang', href: '/master-data/references' },
        ],
    },
    {
        key: 'purchases',
        label: 'Pembelian',
        href: '/purchases',
        icon: ShoppingBag,
        children: [
            { key: 'purchases.orders', label: 'Pesanan / PO', href: '/purchases/orders' },
            { key: 'purchases.invoices', label: 'Pembelian', href: '/purchases/invoices' },
            { key: 'purchases.returns', label: 'Retur Pembelian', href: '/purchases/returns' },
            { key: 'purchases.payments', label: 'Pembayaran Hutang', href: '/purchases/payments' },
        ],
    },
    {
        key: 'sales',
        label: 'Penjualan',
        href: '/sales',
        icon: ReceiptText,
        children: [
            { key: 'sales.orders', label: 'Pesanan Jual', href: '/sales/orders' },
            { key: 'sales.invoices', label: 'Penjualan', href: '/sales/invoices' },
            { key: 'sales.returns', label: 'Retur Penjualan', href: '/sales/returns' },
            { key: 'sales.payments', label: 'Pembayaran Piutang', href: '/sales/payments' },
        ],
    },
    {
        key: 'pos',
        label: 'Kasir',
        href: '/pos',
        icon: Monitor,
    },
    {
        key: 'inventory',
        label: 'Persediaan',
        href: '/inventory',
        icon: Boxes,
    },
    {
        key: 'accounting',
        label: 'Akuntansi',
        href: '/accounting',
        icon: BookOpen,
    },
    {
        key: 'data-process',
        label: 'Proses Data',
        href: '/data-process',
        icon: RefreshCw,
    },
    {
        key: 'reports',
        label: 'Laporan',
        href: '/reports',
        icon: BarChart3,
        children: [
            { key: 'reports.sales', label: 'Penjualan', href: '/reports/sales' },
            { key: 'reports.payables-receivables', label: 'Hutang Piutang', href: '/reports/payables-receivables' },
            { key: 'reports.inventory', label: 'Persediaan', href: '/reports/inventory' },
            { key: 'reports.profit-loss', label: 'Laba Rugi', href: '/reports/profit-loss' },
        ],
    },
    {
        key: 'settings',
        label: 'Pengaturan',
        href: '/settings',
        icon: SlidersHorizontal,
    },
];
