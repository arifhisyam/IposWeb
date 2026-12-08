import { PosLayout } from '@/layouts/pos-layout';
import { Monitor } from 'lucide-react';

export default function PosIndex() {
    return (
        <PosLayout title="Kasir">
            <div className="mx-auto flex max-w-3xl flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center shadow-2xs">
                <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-[#1D4ED8]">
                    <Monitor className="h-6 w-6" />
                </div>
                <h1 className="mt-4 text-lg font-semibold text-slate-900">Modul Kasir (Point of Sale)</h1>
                <p className="mt-1.5 max-w-md text-sm text-slate-500">
                    Kerangka layar kasir siap digunakan. Fitur scan barcode, multi metode pembayaran, dan shift kasir akan dilengkapi pada sesi Kasir.
                </p>
            </div>
        </PosLayout>
    );
}
