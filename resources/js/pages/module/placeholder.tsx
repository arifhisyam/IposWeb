import { AppLayout } from '@/layouts/app-layout';
import { Layers } from 'lucide-react';

interface ModulePlaceholderProps {
    title: string;
    subtitle: string;
    activeMenu: string;
    activeSubmenu?: string | null;
}

export default function ModulePlaceholder({ title, subtitle, activeMenu, activeSubmenu = null }: ModulePlaceholderProps) {
    return (
        <AppLayout title={title} pageTitle={title} subtitle={subtitle} activeMenu={activeMenu} activeSubmenu={activeSubmenu}>
            <div className="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-accent-soft text-accent-600">
                    <Layers className="h-6 w-6" />
                </div>
                <h2 className="mt-4 text-base font-semibold text-slate-900 dark:text-slate-100">{title}</h2>
                <p className="mt-1.5 max-w-md text-sm text-slate-500 dark:text-slate-400">{subtitle}</p>
            </div>
        </AppLayout>
    );
}
