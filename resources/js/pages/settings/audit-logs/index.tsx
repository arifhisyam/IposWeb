import { Button, DataTable, SelectInput, TextInput, type DataTableColumn } from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { usePermission } from '@/lib/permissions';
import { type PaginatedMeta } from '@/types';
import { router } from '@inertiajs/react';
import { Download, Eye, X } from 'lucide-react';
import { useState } from 'react';

interface AuditLogRow {
    id: number;
    action: string;
    auditable_type: string;
    auditable_id: number | null;
    summary: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string | null;
    user: {
        id: number;
        username: string;
        name: string;
    } | null;
}

interface UserOption {
    id: number;
    username: string;
    name: string;
}

interface AuditLogsPageProps {
    logs: AuditLogRow[];
    meta: PaginatedMeta;
    filters: {
        search: string;
        action: string;
        user_id: string;
        date_from: string;
        date_to: string;
    };
    users: UserOption[];
    actions: string[];
}

export default function AuditLogsIndex({ logs, meta, filters, users, actions }: AuditLogsPageProps) {
    const { can } = usePermission();
    const canExport = can('settings.audit-logs.export');
    const [detailLog, setDetailLog] = useState<AuditLogRow | null>(null);

    const visitWithFilters = (patch: Record<string, string | number>) => {
        const nextQuery = {
            ...filters,
            per_page: meta.per_page,
            ...patch,
        };

        router.get('/settings/audit-logs', nextQuery, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const exportHref = (() => {
        const params = new URLSearchParams();
        if (filters.search) params.set('search', filters.search);
        if (filters.action) params.set('action', filters.action);
        if (filters.user_id) params.set('user_id', filters.user_id);
        if (filters.date_from) params.set('date_from', filters.date_from);
        if (filters.date_to) params.set('date_to', filters.date_to);
        const query = params.toString();
        return query ? `/settings/audit-logs/export?${query}` : '/settings/audit-logs/export';
    })();

    const columns: DataTableColumn<AuditLogRow>[] = [
        {
            key: 'created_at',
            label: 'Waktu (WIB)',
            render: (row) => <span className="whitespace-nowrap text-xs text-slate-600 tabular-nums">{formatDateTime(row.created_at)}</span>,
        },
        {
            key: 'user',
            label: 'Pengguna',
            render: (row) =>
                row.user ? (
                    <div>
                        <p className="font-medium text-slate-900">{row.user.username}</p>
                        <p className="text-xs text-slate-500">{row.user.name}</p>
                    </div>
                ) : (
                    <span className="text-xs text-slate-400">Sistem</span>
                ),
        },
        {
            key: 'action',
            label: 'Aksi',
            render: (row) => (
                <span className="inline-flex rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-xs text-slate-700">
                    {row.action}
                </span>
            ),
        },
        {
            key: 'summary',
            label: 'Ringkasan',
            render: (row) => (
                <div>
                    <p className="text-slate-800">{row.summary}</p>
                    <p className="text-[11px] text-slate-400">
                        {row.auditable_type}
                        {row.auditable_id ? ` #${row.auditable_id}` : ''}
                        {row.ip_address ? ` · IP ${row.ip_address}` : ''}
                    </p>
                </div>
            ),
        },
        {
            key: 'detail',
            label: 'Detail',
            align: 'right',
            render: (row) =>
                row.old_values || row.new_values ? (
                    <Button variant="outline" size="sm" onClick={() => setDetailLog(row)}>
                        <Eye className="h-3.5 w-3.5" />
                        Lihat
                    </Button>
                ) : (
                    <span className="text-xs text-slate-400">—</span>
                ),
        },
    ];

    return (
        <AppLayout
            title="Log Aktivitas"
            pageTitle="Log Aktivitas (Audit Log)"
            subtitle="Riwayat perubahan data pengguna, grup akses, autentikasi, dan aktivitas sistem."
            activeMenu="settings"
            activeSubmenu="settings.audit-logs"
            actions={
                canExport ? (
                    <a
                        href={exportHref}
                        className="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 shadow-2xs transition-colors hover:bg-slate-50"
                    >
                        <Download className="h-4 w-4" />
                        Ekspor CSV
                    </a>
                ) : null
            }
        >
            <DataTable
                columns={columns}
                rows={logs}
                getRowKey={(row) => row.id}
                meta={meta}
                search={filters.search}
                searchPlaceholder="Cari ringkasan, aksi, atau objek..."
                onSearchChange={(value) => visitWithFilters({ search: value, page: 1 })}
                onPageChange={(page) => visitWithFilters({ page })}
                onPerPageChange={(perPage) => visitWithFilters({ per_page: perPage, page: 1 })}
                emptyText="Belum ada catatan aktivitas."
                filters={
                    <>
                        <div className="w-44 space-y-1.5">
                            <label className="block text-xs font-medium text-slate-600">Pengguna</label>
                            <SelectInput
                                value={filters.user_id}
                                onChange={(e) => visitWithFilters({ user_id: e.target.value, page: 1 })}
                                options={[
                                    { value: '', label: 'Semua Pengguna' },
                                    ...users.map((u) => ({ value: String(u.id), label: `${u.username} — ${u.name}` })),
                                ]}
                            />
                        </div>
                        <div className="w-40 space-y-1.5">
                            <label className="block text-xs font-medium text-slate-600">Aksi</label>
                            <SelectInput
                                value={filters.action}
                                onChange={(e) => visitWithFilters({ action: e.target.value, page: 1 })}
                                options={[
                                    { value: '', label: 'Semua Aksi' },
                                    ...actions.map((act) => ({ value: act, label: act })),
                                ]}
                            />
                        </div>
                        <div className="w-38 space-y-1.5">
                            <label className="block text-xs font-medium text-slate-600">Dari Tanggal</label>
                            <TextInput
                                type="date"
                                value={filters.date_from}
                                onChange={(e) => visitWithFilters({ date_from: e.target.value, page: 1 })}
                            />
                        </div>
                        <div className="w-38 space-y-1.5">
                            <label className="block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                            <TextInput
                                type="date"
                                value={filters.date_to}
                                onChange={(e) => visitWithFilters({ date_to: e.target.value, page: 1 })}
                            />
                        </div>
                    </>
                }
            />

            {detailLog ? (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">{detailLog.summary}</h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {formatDateTime(detailLog.created_at)} · {detailLog.action}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setDetailLog(null)}
                                className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <p className="text-xs font-semibold text-slate-500 uppercase">Data Sebelumnya</p>
                                <pre className="max-h-80 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                                    {detailLog.old_values ? JSON.stringify(detailLog.old_values, null, 2) : '—'}
                                </pre>
                            </div>
                            <div className="space-y-1.5">
                                <p className="text-xs font-semibold text-slate-500 uppercase">Data Baru</p>
                                <pre className="max-h-80 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                                    {detailLog.new_values ? JSON.stringify(detailLog.new_values, null, 2) : '—'}
                                </pre>
                            </div>
                        </div>

                        <div className="mt-5 flex justify-end">
                            <Button variant="outline" onClick={() => setDetailLog(null)}>
                                Tutup
                            </Button>
                        </div>
                    </div>
                </div>
            ) : null}
        </AppLayout>
    );
}
