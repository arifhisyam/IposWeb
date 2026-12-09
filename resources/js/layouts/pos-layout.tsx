import { BrandLogo } from '@/components/common/brand-logo';
import { applyAppearance } from '@/lib/theme';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useEffect, type ReactNode } from 'react';

interface PosLayoutProps {
    title?: string;
    rightInfo?: string;
    children: ReactNode;
}

export function PosLayout({ title = 'Kasir', rightInfo, children }: PosLayoutProps) {
    const { auth, appearance } = usePage<SharedData>().props;
    const user = auth.user;

    useEffect(() => {
        applyAppearance(appearance);
    }, [appearance]);

    return (
        <>
            <Head title={title} />

            <div className="flex min-h-screen flex-col bg-[#EEF2F6] text-slate-900 dark:bg-[#090F1D] dark:text-slate-100">
                <header className="flex h-12 shrink-0 items-center justify-between border-b border-accent-600/40 bg-[#0B1324] px-5 text-white">
                    <div className="flex items-center gap-4">
                        <BrandLogo suffix="Kasir" />
                        <Link
                            href="/dashboard"
                            className="inline-flex items-center gap-1.5 rounded-md border border-slate-700 bg-slate-800/70 px-2.5 py-1 text-xs font-medium text-slate-200 transition-colors hover:bg-accent-600 hover:text-white"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            <span>Kembali</span>
                        </Link>
                    </div>

                    <div className="text-xs text-slate-300">
                        {rightInfo ?? `${user?.name ?? 'Kasir'} · ${user?.warehouse_label ?? 'Gudang Utama'}`}
                    </div>
                </header>

                <main className="flex-1 p-5">{children}</main>
            </div>
        </>
    );
}
