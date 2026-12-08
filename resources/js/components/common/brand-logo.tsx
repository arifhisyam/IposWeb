import { cn } from '@/lib/utils';

interface BrandLogoProps {
    suffix?: string;
    className?: string;
}

export function BrandLogo({ suffix, className }: BrandLogoProps) {
    return (
        <div className={cn('flex items-center gap-2.5 select-none', className)}>
            <span className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#1D4ED8] text-sm font-bold tracking-tight text-white shadow-xs">
                iP
            </span>
            <div className="flex items-baseline gap-1.5 leading-none">
                <span className="text-[17px] font-bold tracking-tight text-white">IPOS</span>
                <span className="text-[17px] font-bold tracking-tight text-[#3B82F6]">4.0</span>
                {suffix ? (
                    <span className="ml-0.5 text-sm font-medium text-slate-300">· {suffix}</span>
                ) : null}
            </div>
        </div>
    );
}
