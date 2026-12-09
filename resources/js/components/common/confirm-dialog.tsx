import { Button } from '@/components/common/button';
import { AlertTriangle, X } from 'lucide-react';
import { useEffect } from 'react';

export interface ConfirmDialogProps {
    open: boolean;
    title: string;
    description: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: 'primary' | 'danger';
    processing?: boolean;
    onConfirm: () => void;
    onCancel: () => void;
}

export function ConfirmDialog({
    open,
    title,
    description,
    confirmLabel = 'Konfirmasi',
    cancelLabel = 'Batal',
    variant = 'primary',
    processing = false,
    onConfirm,
    onCancel,
}: ConfirmDialogProps) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !processing) {
                onCancel();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [open, processing, onCancel]);

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-dialog-title"
        >
            <div className="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div className="flex items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                        <div
                            className={
                                variant === 'danger'
                                    ? 'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-950/60 dark:text-red-400'
                                    : 'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-accent-600'
                            }
                        >
                            <AlertTriangle className="h-5 w-5" />
                        </div>
                        <div>
                            <h3 id="confirm-dialog-title" className="text-base font-semibold text-slate-900 dark:text-slate-100">
                                {title}
                            </h3>
                            <p className="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{description}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        disabled={processing}
                        onClick={onCancel}
                        aria-label="Tutup dialog"
                        className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 disabled:opacity-50 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                <div className="mt-6 flex items-center justify-end gap-2.5">
                    <Button variant="outline" onClick={onCancel} disabled={processing}>
                        {cancelLabel}
                    </Button>
                    <Button variant={variant === 'danger' ? 'danger' : 'primary'} onClick={onConfirm} loading={processing}>
                        {confirmLabel}
                    </Button>
                </div>
            </div>
        </div>
    );
}
