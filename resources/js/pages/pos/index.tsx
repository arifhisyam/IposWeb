import { PosLayout } from '@/layouts/pos-layout';
import { Monitor } from 'lucide-react';

export default function PosIndex() {
    return (
        <PosLayout title="Kasir">
            <div className="mx-auto flex max-w-3xl flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-accent-soft text-accent-600">
                    <Monitor className="h-6 w-6" />
                </div>
                <h1 className="mt-4 text-lg font-semibold text-slate-900 dark:text-slate-100">Modul Kasir (Point of Sale)</h1>
                <p className="mt-1.5 max-w-md text-sm text-slate-500 dark:text-slate-400">
                    Kerangka layar kasir siap digunakan. Fitur scan barcode, multi metode pembayaran, dan shift kasir akan dilengkapi pada sesi Kasir.
                </p>
            </div>
        </PosLayout>
    );
}
