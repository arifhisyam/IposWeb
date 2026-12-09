import { BrandLogo } from '@/components/common/brand-logo';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { filterMenusForUser, MAIN_MENUS, type MainMenuItem } from '@/config/navigation';
import { applyAppearance } from '@/lib/theme';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, LogOut, Menu, User as UserIcon, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';

const EXPANDED_STORAGE_KEY = 'ipos.sidebar.expanded';
let persistedExpandedMenus: Record<string, boolean> | null = null;
let persistedSidebarScrollTop = 0;

function saveExpandedMenus(next: Record<string, boolean>): Record<string, boolean> {
    persistedExpandedMenus = next;
    if (typeof window !== 'undefined') {
        try {
            window.sessionStorage.setItem(EXPANDED_STORAGE_KEY, JSON.stringify(next));
        } catch {
            // ignore storage errors
        }
    }
    return next;
}

function readInitialExpanded(activeMenu: string): Record<string, boolean> {
    if (persistedExpandedMenus === null) {
        if (typeof window !== 'undefined') {
            try {
                const raw = window.sessionStorage.getItem(EXPANDED_STORAGE_KEY);
                persistedExpandedMenus = raw ? (JSON.parse(raw) as Record<string, boolean>) : {};
            } catch {
                persistedExpandedMenus = {};
            }
        } else {
            persistedExpandedMenus = {};
        }
    }

    if (activeMenu && !persistedExpandedMenus[activeMenu]) {
        return saveExpandedMenus({
            ...persistedExpandedMenus,
            [activeMenu]: true,
        });
    }

    return persistedExpandedMenus;
}

interface AppLayoutProps {
    title: string;
    pageTitle?: string;
    subtitle?: string;
    activeMenu: string;
    activeSubmenu?: string | null;
    actions?: ReactNode;
    children: ReactNode;
}

export function AppLayout({
    title,
    pageTitle,
    subtitle,
    activeMenu,
    activeSubmenu = null,
    actions,
    children,
}: AppLayoutProps) {
    const { auth, appearance } = usePage<SharedData>().props;
    const user = auth.user;
    const visibleMenus = useMemo(() => filterMenusForUser(MAIN_MENUS, user), [user]);

    useEffect(() => {
        applyAppearance(appearance);
    }, [appearance]);

    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [logoutConfirmOpen, setLogoutConfirmOpen] = useState(false);
    const [loggingOut, setLoggingOut] = useState(false);
    const navRef = useRef<HTMLElement | null>(null);

    const [expandedMenus, setExpandedMenus] = useState<Record<string, boolean>>(() =>
        readInitialExpanded(activeMenu),
    );

    useEffect(() => {
        if (!activeMenu) {
            return;
        }
        setExpandedMenus((prev) => {
            if (prev[activeMenu]) {
                return prev;
            }
            return saveExpandedMenus({ ...prev, [activeMenu]: true });
        });
    }, [activeMenu]);

    useEffect(() => {
        if (navRef.current) {
            navRef.current.scrollTop = persistedSidebarScrollTop;
        }
    }, []);

    const toggleExpand = (menuKey: string) => {
        setExpandedMenus((prev) =>
            saveExpandedMenus({
                ...prev,
                [menuKey]: !prev[menuKey],
            }),
        );
    };

    const handleLogout = () => {
        setLoggingOut(true);
        router.post('/logout', {}, {
            onFinish: () => {
                setLoggingOut(false);
                setLogoutConfirmOpen(false);
            },
        });
    };

    const renderMenuItem = (menu: MainMenuItem) => {
        const Icon = menu.icon;
        const hasChildren = Boolean(menu.children && menu.children.length > 0);
        const isParentActive = activeMenu === menu.key;
        const isExpanded = Boolean(expandedMenus[menu.key]);

        return (
            <div key={menu.key} className="space-y-0.5">
                {hasChildren ? (
                    <button
                        type="button"
                        onClick={() => toggleExpand(menu.key)}
                        className={cn(
                            'flex w-full cursor-pointer items-center justify-between rounded-lg px-3 py-2 text-[13.5px] font-medium transition-colors',
                            isParentActive && !activeSubmenu
                                ? 'bg-accent-600 text-white'
                                : isParentActive
                                  ? 'bg-[#131D33] text-white'
                                  : 'text-slate-400 hover:bg-[#131D33] hover:text-slate-100',
                        )}
                    >
                        <span className="flex items-center gap-3">
                            <Icon className="h-[17px] w-[17px] shrink-0" />
                            <span>{menu.label}</span>
                        </span>
                        {isExpanded ? (
                            <ChevronDown className="h-3.5 w-3.5 text-slate-400" />
                        ) : (
                            <ChevronRight className="h-3.5 w-3.5 text-slate-500" />
                        )}
                    </button>
                ) : (
                    <Link
                        href={menu.href}
                        onClick={() => setMobileMenuOpen(false)}
                        className={cn(
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-[13.5px] font-medium transition-colors',
                            isParentActive
                                ? 'bg-accent-600 text-white'
                                : 'text-slate-400 hover:bg-[#131D33] hover:text-slate-100',
                        )}
                    >
                        <Icon className="h-[17px] w-[17px] shrink-0" />
                        <span>{menu.label}</span>
                    </Link>
                )}

                {hasChildren && isExpanded ? (
                    <div className="space-y-0.5 pl-4">
                        {menu.children?.map((sub) => {
                            const isSubActive = activeSubmenu === sub.key;
                            return (
                                <Link
                                    key={sub.key}
                                    href={sub.href}
                                    onClick={() => setMobileMenuOpen(false)}
                                    className={cn(
                                        'flex items-center rounded-lg px-3 py-1.5 text-[13px] transition-colors',
                                        isSubActive
                                            ? 'bg-sidebar-sub font-medium text-white'
                                            : 'text-slate-400 hover:bg-[#131D33] hover:text-slate-200',
                                    )}
                                >
                                    <span className="leading-snug">{sub.label}</span>
                                </Link>
                            );
                        })}
                    </div>
                ) : null}
            </div>
        );
    };

    const sidebarContent = (
        <div className="flex h-full flex-col bg-[#0B1324] text-slate-200">
            <div className="flex h-16 shrink-0 items-center justify-between px-5">
                <Link href="/dashboard" className="focus:outline-none">
                    <BrandLogo />
                </Link>
                <button
                    type="button"
                    onClick={() => setMobileMenuOpen(false)}
                    aria-label="Tutup menu"
                    className="rounded-lg p-1.5 text-slate-400 hover:bg-[#131D33] hover:text-white lg:hidden"
                >
                    <X className="h-5 w-5" />
                </button>
            </div>

            <nav
                ref={navRef}
                onScroll={(e) => {
                    persistedSidebarScrollTop = e.currentTarget.scrollTop;
                }}
                aria-label="Menu utama"
                className="sidebar-scroll flex-1 space-y-1 overflow-y-auto px-3 py-2"
            >
                {visibleMenus.map(renderMenuItem)}
            </nav>

            <div className="shrink-0 border-t border-slate-800/80 p-3.5">
                <div className="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5">
                    <div className="flex min-w-0 items-center gap-2.5">
                        <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-800 text-slate-300">
                            <UserIcon className="h-3.5 w-3.5" />
                        </div>
                        <div className="min-w-0">
                            <p className="truncate text-xs font-medium text-slate-200">{user?.name ?? 'Pengguna'}</p>
                            <p className="truncate text-[11px] text-slate-400">
                                {user?.role_label ?? 'Admin'} · {user?.warehouse_label ?? 'Gudang Utama'}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => setLogoutConfirmOpen(true)}
                        title="Keluar"
                        aria-label="Keluar dari aplikasi"
                        className="shrink-0 cursor-pointer rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-800 hover:text-white"
                    >
                        <LogOut className="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    );

    return (
        <>
            <Head title={title} />

            <div className="flex min-h-screen bg-[#EEF2F6] dark:bg-[#090F1D]">
                {/* Desktop Sidebar */}
                <aside className="hidden w-[232px] shrink-0 lg:sticky lg:top-0 lg:block lg:h-screen">
                    {sidebarContent}
                </aside>

                {/* Mobile Sidebar Drawer */}
                {mobileMenuOpen ? (
                    <div className="fixed inset-0 z-40 flex lg:hidden">
                        <div
                            className="fixed inset-0 bg-slate-900/60"
                            onClick={() => setMobileMenuOpen(false)}
                            aria-hidden="true"
                        />
                        <aside className="relative z-10 h-full w-[250px] shrink-0 shadow-xl">{sidebarContent}</aside>
                    </div>
                ) : null}

                {/* Main Content */}
                <div
                    className="relative flex min-w-0 flex-1 flex-col bg-cover bg-fixed bg-center"
                    style={
                        appearance?.background_url
                            ? { backgroundImage: `url("${appearance.background_url}")` }
                            : undefined
                    }
                >
                    {appearance?.background_url ? (
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 bg-[#EEF2F6]/80 backdrop-blur-[1px] dark:bg-[#090F1D]/85"
                        />
                    ) : null}

                    <header className="relative z-10 flex min-h-16 flex-wrap items-center justify-between gap-3 px-6 pt-5 pb-3">
                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setMobileMenuOpen(true)}
                                aria-label="Buka menu"
                                className="rounded-lg border border-slate-200 bg-white p-2 text-slate-700 hover:bg-slate-50 lg:hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <Menu className="h-5 w-5" />
                            </button>
                            <div>
                                <h1 className="text-[22px] font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                    {pageTitle ?? title}
                                </h1>
                                {subtitle ? <p className="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{subtitle}</p> : null}
                            </div>
                        </div>

                        {actions ? <div className="flex flex-wrap items-center gap-2.5">{actions}</div> : null}
                    </header>

                    <main className="relative z-10 flex-1 px-6 pt-2 pb-8">{children}</main>
                </div>
            </div>

            <ConfirmDialog
                open={logoutConfirmOpen}
                title="Keluar dari IPOS 4.0?"
                description="Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk mengakses aplikasi."
                confirmLabel="Keluar"
                cancelLabel="Batal"
                processing={loggingOut}
                onConfirm={handleLogout}
                onCancel={() => setLogoutConfirmOpen(false)}
            />
        </>
    );
}
