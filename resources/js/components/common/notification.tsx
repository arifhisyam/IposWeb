import { cn } from '@/lib/utils';
import { type FlashMessages, type SharedData } from '@/types';
import { router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Info, X, XCircle } from 'lucide-react';
import { createContext, useCallback, useContext, useEffect, useRef, useState, type ReactNode } from 'react';

export type NotificationType = 'success' | 'error' | 'warning' | 'info';

export interface NotificationItem {
    id: string;
    type: NotificationType;
    title?: string;
    message: string;
}

interface NotificationContextValue {
    notify: (type: NotificationType, message: string, title?: string) => void;
    dismiss: (id: string) => void;
}

const NotificationContext = createContext<NotificationContextValue | null>(null);

const typeStyles: Record<NotificationType, { wrapper: string; icon: typeof CheckCircle2; iconClass: string; defaultTitle: string }> = {
    success: {
        wrapper: 'border-emerald-200 bg-white text-slate-900',
        icon: CheckCircle2,
        iconClass: 'text-emerald-600',
        defaultTitle: 'Berhasil',
    },
    error: {
        wrapper: 'border-red-200 bg-white text-slate-900',
        icon: XCircle,
        iconClass: 'text-red-600',
        defaultTitle: 'Gagal',
    },
    warning: {
        wrapper: 'border-amber-200 bg-white text-slate-900',
        icon: AlertTriangle,
        iconClass: 'text-amber-600',
        defaultTitle: 'Peringatan',
    },
    info: {
        wrapper: 'border-blue-200 bg-white text-slate-900',
        icon: Info,
        iconClass: 'text-blue-600',
        defaultTitle: 'Informasi',
    },
};

export function NotificationProvider({
    children,
    initialFlash,
}: {
    children: ReactNode;
    initialFlash?: FlashMessages;
}) {
    const [items, setItems] = useState<NotificationItem[]>([]);
    const timersRef = useRef<Record<string, number>>({});
    const lastFlashRef = useRef<string>('');

    const dismiss = useCallback((id: string) => {
        if (timersRef.current[id]) {
            window.clearTimeout(timersRef.current[id]);
            delete timersRef.current[id];
        }
        setItems((prev) => prev.filter((item) => item.id !== id));
    }, []);

    const notify = useCallback(
        (type: NotificationType, message: string, title?: string) => {
            const id = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
            setItems((prev) => [...prev, { id, type, message, title }]);
            timersRef.current[id] = window.setTimeout(() => {
                dismiss(id);
            }, 4500);
        },
        [dismiss],
    );

    const pushFlash = useCallback(
        (flash?: FlashMessages | null) => {
            if (!flash) {
                return;
            }

            const entries: [NotificationType, string | null | undefined][] = [
                ['success', flash.success],
                ['error', flash.error],
                ['warning', flash.warning],
                ['info', flash.info],
            ];

            const hasAny = entries.some(([, msg]) => Boolean(msg));
            if (!hasAny) {
                lastFlashRef.current = '';
                return;
            }

            const serialized = JSON.stringify(flash);
            if (serialized === lastFlashRef.current) {
                return;
            }
            lastFlashRef.current = serialized;

            entries.forEach(([type, msg]) => {
                if (msg) {
                    notify(type, msg);
                }
            });
        },
        [notify],
    );

    useEffect(() => {
        pushFlash(initialFlash);
    }, [initialFlash, pushFlash]);

    useEffect(() => {
        const removeListener = router.on('navigate', (event) => {
            const pageProps = event.detail.page.props as unknown as Partial<SharedData>;
            pushFlash(pageProps.flash);
        });

        return () => {
            removeListener();
        };
    }, [pushFlash]);

    useEffect(() => {
        const timers = timersRef.current;
        return () => {
            Object.values(timers).forEach((timerId) => window.clearTimeout(timerId));
        };
    }, []);

    return (
        <NotificationContext.Provider value={{ notify, dismiss }}>
            {children}
            <div
                aria-live="polite"
                className="pointer-events-none fixed top-4 right-4 z-50 flex w-full max-w-sm flex-col gap-2.5 px-4 sm:px-0"
            >
                {items.map((item) => {
                    const style = typeStyles[item.type];
                    const Icon = style.icon;
                    return (
                        <div
                            key={item.id}
                            role="status"
                            className={cn(
                                'pointer-events-auto flex items-start gap-3 rounded-xl border p-3.5 shadow-lg transition-all',
                                style.wrapper,
                            )}
                        >
                            <Icon className={cn('mt-0.5 h-5 w-5 shrink-0', style.iconClass)} />
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-semibold text-slate-900">{item.title ?? style.defaultTitle}</p>
                                <p className="mt-0.5 text-sm text-slate-600">{item.message}</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => dismiss(item.id)}
                                aria-label="Tutup notifikasi"
                                className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                    );
                })}
            </div>
        </NotificationContext.Provider>
    );
}

export function useNotification(): NotificationContextValue {
    const context = useContext(NotificationContext);
    if (!context) {
        throw new Error('useNotification must be used within NotificationProvider');
    }
    return context;
}
