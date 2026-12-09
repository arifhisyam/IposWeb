import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

interface BrandLogoProps {
    suffix?: string;
    className?: string;
}

export function BrandLogo({ suffix, className }: BrandLogoProps) {
    const page = usePage<SharedData>();
    const company = page.props.company;
    const displayName = company?.name?.trim() || 'IPOS 4.0';
    const isDefaultBrand = displayName === 'IPOS 4.0' || displayName === 'IPOS 4.0 Retail & Grosir';

    return (
        <div className={cn('flex items-center gap-2.5 select-none', className)}>
            {company?.logo_url ? (
                <img
                    src={company.logo_url}
                    alt={displayName}
                    className="h-8 w-8 shrink-0 rounded-lg bg-white object-contain p-0.5 shadow-xs"
                />
            ) : (
                <span className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-600 text-sm font-bold tracking-tight text-white shadow-xs">
                    iP
                </span>
            )}
            <div className="flex min-w-0 items-baseline gap-1.5 leading-none">
                {isDefaultBrand && !company?.logo_url ? (
                    <>
                        <span className="text-[17px] font-bold tracking-tight text-white">IPOS</span>
                        <span className="text-[17px] font-bold tracking-tight text-accent-500">4.0</span>
                    </>
                ) : (
                    <span className="truncate text-[16px] font-bold tracking-tight text-white">{displayName}</span>
                )}
                {suffix ? (
                    <span className="ml-0.5 shrink-0 text-sm font-medium text-slate-300">· {suffix}</span>
                ) : null}
            </div>
        </div>
    );
}
