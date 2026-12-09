import { Button } from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { formatCurrency } from '@/lib/format';
import { usePermission } from '@/lib/permissions';
import { Link } from '@inertiajs/react';

export default function Dashboard() {
    const { user, can } = usePermission();

    const kpiCards = [
        { label: 'Penjualan hari ini', value: formatCurrency(0) },
        { label: 'Piutang jatuh tempo', value: formatCurrency(0) },
        { label: 'Hutang jatuh tempo', value: formatCurrency(0) },
        { label: 'Item di bawah stok minimum', value: '0 item' },
    ];

    return (
        <AppLayout
            title="Dashboard"
            pageTitle="Ringkasan hari ini"
            activeMenu="dashboard"
            actions={
                <>
                    <Button variant="outline" size="md" type="button">
                        {user?.warehouse_label ?? 'Gudang Utama'}
                    </Button>
                    {can('pos.view') ? (
                        <Link
                            href="/pos"
                            className="inline-flex h-9 items-center justify-center rounded-lg bg-accent-600 px-4 text-sm font-medium text-white shadow-xs transition-colors hover:bg-accent-700"
                        >
                            Buka Kasir
                        </Link>
                    ) : null}
                </>
            }
        >
            <div className="space-y-5">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {kpiCards.map((card) => (
                        <div key={card.label} className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                            <p className="text-xs font-medium text-slate-500 dark:text-slate-400">{card.label}</p>
                            <p className="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums dark:text-slate-100">{card.value}</p>
                        </div>
                    ))}
                </div>

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs lg:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                            Penjualan 7 hari terakhir
                        </h2>
                        <div className="mt-4 flex h-44 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 text-sm text-slate-400 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-500">
                            Grafik penjualan akan tampil setelah modul penjualan aktif.
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs lg:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                            Stok di bawah minimum
                        </h2>
                        <div className="mt-4 flex h-44 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 text-sm text-slate-400 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-500">
                            Belum ada item di bawah batas stok minimum.
                        </div>
                    </div>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                        Jatuh tempo minggu ini
                    </h2>
                    <div className="mt-4 flex h-28 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 text-sm text-slate-400 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-500">
                        Belum ada hutang atau piutang jatuh tempo minggu ini.
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
