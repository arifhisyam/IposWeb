import { AppLayout } from '@/layouts/app-layout';
import { Link } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';

interface ForbiddenProps {
    message?: string;
}

export default function Forbidden({ message }: ForbiddenProps) {
    return (
        <AppLayout title="Akses Ditolak" pageTitle="Akses Ditolak" activeMenu="">
            <div className="mx-auto flex max-w-lg flex-col items-center justify-center rounded-xl border border-red-200 bg-white px-6 py-14 text-center shadow-2xs">
                <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    <ShieldAlert className="h-6 w-6" />
                </div>
                <p className="mt-4 text-xs font-semibold tracking-wider text-red-600 uppercase">HTTP 403</p>
                <h2 className="mt-1 text-lg font-semibold text-slate-900">Anda tidak memiliki hak akses</h2>
                <p className="mt-2 text-sm leading-relaxed text-slate-600">
                    {message ?? 'Halaman atau tindakan ini dibatasi untuk grup akses tertentu. Hubungi administrator bila Anda memerlukan akses.'}
                </p>
                <Link
                    href="/"
                    className="mt-6 inline-flex h-9 items-center justify-center rounded-lg bg-[#1D4ED8] px-4 text-sm font-medium text-white shadow-xs transition-colors hover:bg-[#1E40AF]"
                >
                    Kembali ke Halaman Utama
                </Link>
            </div>
        </AppLayout>
    );
}
