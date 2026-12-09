import { AppLayout } from '@/layouts/app-layout';
import { usePermission } from '@/lib/permissions';
import { Link } from '@inertiajs/react';
import { Building2, FileDigit, History, ShieldCheck, Users } from 'lucide-react';

interface SettingCard {
    key: string;
    title: string;
    description: string;
    href: string;
    permission: string;
    icon: typeof Users;
}

const SETTING_CARDS: SettingCard[] = [
    {
        key: 'settings.users',
        title: 'Pengguna',
        description: 'Tambah, ubah, reset password, nonaktifkan akun, dan atur akses gudang per pengguna.',
        href: '/settings/users',
        permission: 'settings.users.view',
        icon: Users,
    },
    {
        key: 'settings.roles',
        title: 'Grup Akses',
        description: 'Buat grup akses dan atur matriks hak per menu, aksi, batas diskon, dan akses HPP.',
        href: '/settings/roles',
        permission: 'settings.roles.view',
        icon: ShieldCheck,
    },
    {
        key: 'settings.audit-logs',
        title: 'Log Aktivitas',
        description: 'Pantau riwayat perubahan pengguna, grup akses, login, serta aktivitas transaksi penting.',
        href: '/settings/audit-logs',
        permission: 'settings.audit-logs.view',
        icon: History,
    },
    {
        key: 'settings.general',
        title: 'Perusahaan & Umum',
        description: 'Profil perusahaan, logo, gudang default, stok minus, pembulatan, teks nota, dan tampilan.',
        href: '/settings/general',
        permission: 'settings.general.view',
        icon: Building2,
    },
    {
        key: 'settings.number-formats',
        title: 'Format Nomor',
        description: 'Pengaturan awalan, pola tanggal, dan reset nomor urut dokumen transaksi.',
        href: '/settings/number-formats',
        permission: 'settings.number-formats.view',
        icon: FileDigit,
    },
];

export default function SettingsIndex() {
    const { can } = usePermission();
    const visibleCards = SETTING_CARDS.filter((card) => can(card.permission));

    return (
        <AppLayout
            title="Pengaturan"
            pageTitle="Pengaturan"
            subtitle="Kelola pengguna, grup akses, log aktivitas, profil perusahaan, dan format nomor."
            activeMenu="settings"
        >
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                {visibleCards.map((card) => {
                    const Icon = card.icon;
                    return (
                        <Link
                            key={card.key}
                            href={card.href}
                            className="group rounded-xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-accent-600/40 hover:bg-slate-50/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-accent-500/50 dark:hover:bg-slate-800/70"
                        >
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-accent-soft text-accent-600">
                                <Icon className="h-5 w-5" />
                            </div>
                            <h2 className="mt-4 text-base font-semibold text-slate-900 group-hover:text-accent-600 dark:text-slate-100">{card.title}</h2>
                            <p className="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">{card.description}</p>
                        </Link>
                    );
                })}
            </div>
        </AppLayout>
    );
}
