import {
    Button,
    ConfirmDialog,
    DataTable,
    FormField,
    SegmentedControl,
    SelectInput,
    TextareaInput,
    TextInput,
    useNotification,
    type DataTableColumn,
    type SortDirection,
} from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { usePermission } from '@/lib/permissions';
import { cn } from '@/lib/utils';
import { type PaginatedMeta } from '@/types';
import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Power, Trash2, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

type TabKey = 'units' | 'categories' | 'banks' | 'warehouses';

interface ReferenceRow {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
    description?: string | null;
    type?: string;
    account_number?: string | null;
    account_holder?: string | null;
    account_id?: number | null;
    account_label?: string | null;
    card_fee_percent?: string;
    address?: string | null;
    phone?: string | null;
    pic_name?: string | null;
    is_default?: boolean;
}

interface AccountOption {
    id: number;
    code: string;
    name: string;
}

interface ReferencesPageProps {
    tab: TabKey;
    rows: ReferenceRow[];
    meta: PaginatedMeta;
    filters: {
        search: string;
        status: string;
        sort: string;
        direction: SortDirection;
    };
    accounts: AccountOption[];
}

type ReferenceForm = {
    code: string;
    name: string;
    description: string;
    type: string;
    account_number: string;
    account_holder: string;
    account_id: string;
    card_fee_percent: string;
    address: string;
    phone: string;
    pic_name: string;
    is_default: boolean;
};

const BASE_URL = '/master-data/references';

const TAB_LABELS: Record<TabKey, string> = {
    units: 'Satuan',
    categories: 'Jenis',
    banks: 'Bank',
    warehouses: 'Gudang',
};

const BANK_TYPE_LABELS: Record<string, string> = {
    cash: 'Kas',
    bank: 'Bank',
    edc: 'EDC / Kartu',
    ewallet: 'E-Wallet',
};

const emptyForm = (): ReferenceForm => ({
    code: '',
    name: '',
    description: '',
    type: 'bank',
    account_number: '',
    account_holder: '',
    account_id: '',
    card_fee_percent: '',
    address: '',
    phone: '',
    pic_name: '',
    is_default: false,
});

/** "1.5000" -> "1,5%" tanpa mengubah ke float. */
function formatPercent(value?: string): string {
    if (!value) {
        return '0%';
    }
    const [whole, fraction = ''] = value.split('.');
    const trimmed = fraction.replace(/0+$/, '');

    return `${whole}${trimmed ? `,${trimmed}` : ''}%`;
}

/** "1.5000" -> "1.5" untuk kolom isian (tetap memakai titik seperti yang diterima server). */
function feeToInput(value?: string): string {
    if (!value) {
        return '';
    }
    const [whole, fraction = ''] = value.split('.');
    const trimmed = fraction.replace(/0+$/, '');

    return trimmed ? `${whole}.${trimmed}` : whole;
}

function payloadFor(tab: TabKey, data: ReferenceForm, creating: boolean): Record<string, string | boolean> {
    const code: Record<string, string> = creating ? { code: data.code } : {};

    switch (tab) {
        case 'units':
        case 'categories':
            return { ...code, name: data.name, description: data.description };
        case 'banks':
            return {
                ...code,
                name: data.name,
                type: data.type,
                account_number: data.account_number,
                account_holder: data.account_holder,
                account_id: data.account_id,
                card_fee_percent: data.card_fee_percent,
            };
        case 'warehouses':
            return {
                ...code,
                name: data.name,
                address: data.address,
                phone: data.phone,
                pic_name: data.pic_name,
                is_default: data.is_default,
            };
    }
}

function firstError(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Terjadi kesalahan. Silakan coba lagi.';
}

export default function ReferencesIndex({ tab, rows, meta, filters, accounts }: ReferencesPageProps) {
    const { can } = usePermission();
    const { notify } = useNotification();
    const canCreate = can('master-data.references.create');
    const canEdit = can('master-data.references.edit');
    const label = TAB_LABELS[tab];

    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<ReferenceRow | null>(null);
    const [statusTarget, setStatusTarget] = useState<ReferenceRow | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<ReferenceRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const form = useForm<ReferenceForm>(emptyForm());

    const visit = (patch: Record<string, string | number>) => {
        router.get(
            BASE_URL,
            {
                tab,
                search: filters.search,
                status: filters.status,
                sort: filters.sort,
                direction: filters.direction,
                per_page: meta.per_page,
                ...patch,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const changeTab = (next: TabKey) => {
        if (next === tab) {
            return;
        }
        setFormOpen(false);
        setStatusTarget(null);
        setDeleteTarget(null);
        router.get(BASE_URL, { tab: next }, { replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData(emptyForm());
        setFormOpen(true);
    };

    const openEdit = (row: ReferenceRow) => {
        setEditing(row);
        form.clearErrors();
        form.setData({
            code: row.code,
            name: row.name,
            description: row.description ?? '',
            type: row.type ?? 'bank',
            account_number: row.account_number ?? '',
            account_holder: row.account_holder ?? '',
            account_id: row.account_id ? String(row.account_id) : '',
            card_fee_percent: feeToInput(row.card_fee_percent),
            address: row.address ?? '',
            phone: row.phone ?? '',
            pic_name: row.pic_name ?? '',
            is_default: Boolean(row.is_default),
        });
        setFormOpen(true);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.transform((data) => payloadFor(tab, data, editing === null));

        if (editing) {
            form.put(`${BASE_URL}/${tab}/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        } else {
            form.post(`${BASE_URL}/${tab}`, {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        }
    };

    const handleToggleStatus = () => {
        if (!statusTarget) {
            return;
        }

        setProcessing(true);
        router.patch(
            `${BASE_URL}/${tab}/${statusTarget.id}/toggle-status`,
            { is_active: !statusTarget.is_active },
            {
                preserveScroll: true,
                onError: (errors) => notify('error', firstError(errors)),
                onFinish: () => {
                    setProcessing(false);
                    setStatusTarget(null);
                },
            },
        );
    };

    const handleDelete = () => {
        if (!deleteTarget) {
            return;
        }

        setProcessing(true);
        router.delete(`${BASE_URL}/${tab}/${deleteTarget.id}`, {
            preserveScroll: true,
            onError: (errors) => notify('error', firstError(errors)),
            onFinish: () => {
                setProcessing(false);
                setDeleteTarget(null);
            },
        });
    };

    const statusBadge = (row: ReferenceRow) => (
        <span
            className={cn(
                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                row.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600',
            )}
        >
            {row.is_active ? 'Aktif' : 'Nonaktif'}
        </span>
    );

    const actionsColumn: DataTableColumn<ReferenceRow> = {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        render: (row) => {
            if (!canEdit) {
                return <span className="text-xs text-slate-400">—</span>;
            }

            const protectedDefault = tab === 'warehouses' && row.is_default;

            return (
                <div className="inline-flex items-center gap-1.5">
                    <Button variant="outline" size="sm" onClick={() => openEdit(row)}>
                        <Pencil className="h-3.5 w-3.5" />
                        Ubah
                    </Button>
                    {!protectedDefault ? (
                        <>
                            <Button
                                variant={row.is_active ? 'outline' : 'success'}
                                size="sm"
                                onClick={() => setStatusTarget(row)}
                                className={row.is_active ? 'text-red-600 hover:bg-red-50 hover:text-red-700' : ''}
                            >
                                <Power className="h-3.5 w-3.5" />
                                {row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setDeleteTarget(row)}
                                className="text-red-600 hover:bg-red-50 hover:text-red-700"
                                title="Hapus (hanya jika belum dipakai)"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus
                            </Button>
                        </>
                    ) : null}
                </div>
            );
        },
    };

    const codeColumn: DataTableColumn<ReferenceRow> = {
        key: 'code',
        label: 'Kode',
        sortable: true,
        render: (row) => <span className="font-mono text-xs font-semibold text-slate-900">{row.code}</span>,
    };

    const nameColumn: DataTableColumn<ReferenceRow> = {
        key: 'name',
        label: 'Nama',
        sortable: true,
        render: (row) => (
            <div className="flex items-center gap-2">
                <span className="font-medium text-slate-900">{row.name}</span>
                {tab === 'warehouses' && row.is_default ? (
                    <span className="inline-flex rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-[#1D4ED8]">
                        Utama
                    </span>
                ) : null}
            </div>
        ),
    };

    const statusColumn: DataTableColumn<ReferenceRow> = {
        key: 'is_active',
        label: 'Status',
        sortable: true,
        render: statusBadge,
    };

    const columnsByTab: Record<TabKey, DataTableColumn<ReferenceRow>[]> = {
        units: [
            codeColumn,
            nameColumn,
            {
                key: 'description',
                label: 'Keterangan',
                render: (row) => row.description || <span className="text-xs text-slate-400">—</span>,
            },
            statusColumn,
            actionsColumn,
        ],
        categories: [
            codeColumn,
            nameColumn,
            {
                key: 'description',
                label: 'Keterangan',
                render: (row) => row.description || <span className="text-xs text-slate-400">—</span>,
            },
            statusColumn,
            actionsColumn,
        ],
        banks: [
            codeColumn,
            nameColumn,
            {
                key: 'type',
                label: 'Tipe',
                sortable: true,
                render: (row) => BANK_TYPE_LABELS[row.type ?? ''] ?? row.type,
            },
            {
                key: 'account_number',
                label: 'Rekening',
                render: (row) =>
                    row.account_number ? (
                        <div>
                            <p className="text-sm text-slate-800">{row.account_number}</p>
                            {row.account_holder ? <p className="text-xs text-slate-500">{row.account_holder}</p> : null}
                        </div>
                    ) : (
                        <span className="text-xs text-slate-400">—</span>
                    ),
            },
            {
                key: 'account_label',
                label: 'Akun Perkiraan',
                render: (row) => row.account_label ?? <span className="text-xs text-amber-600">Belum diatur</span>,
            },
            {
                key: 'card_fee_percent',
                label: 'Biaya Kartu',
                align: 'right',
                render: (row) => formatPercent(row.card_fee_percent),
            },
            statusColumn,
            actionsColumn,
        ],
        warehouses: [
            codeColumn,
            nameColumn,
            {
                key: 'phone',
                label: 'Telepon',
                render: (row) => row.phone || <span className="text-xs text-slate-400">—</span>,
            },
            {
                key: 'pic_name',
                label: 'Penanggung Jawab',
                render: (row) => row.pic_name || <span className="text-xs text-slate-400">—</span>,
            },
            statusColumn,
            actionsColumn,
        ],
    };

    const renderFields = () => {
        const err = form.errors;

        const nameField = (
            <FormField label="Nama" htmlFor="ref-name" required error={err.name}>
                <TextInput
                    id="ref-name"
                    value={form.data.name}
                    hasError={Boolean(err.name)}
                    onChange={(e) => form.setData('name', e.target.value)}
                />
            </FormField>
        );

        const descriptionField = (
            <FormField label="Keterangan" htmlFor="ref-description" error={err.description}>
                <TextInput
                    id="ref-description"
                    value={form.data.description}
                    hasError={Boolean(err.description)}
                    onChange={(e) => form.setData('description', e.target.value)}
                />
            </FormField>
        );

        if (tab === 'units' || tab === 'categories') {
            return (
                <>
                    {nameField}
                    {descriptionField}
                </>
            );
        }

        if (tab === 'banks') {
            return (
                <>
                    {nameField}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField label="Tipe" htmlFor="ref-type" required error={err.type}>
                            <SelectInput
                                id="ref-type"
                                value={form.data.type}
                                hasError={Boolean(err.type)}
                                onChange={(e) => form.setData('type', e.target.value)}
                                options={Object.entries(BANK_TYPE_LABELS).map(([value, text]) => ({ value, label: text }))}
                            />
                        </FormField>
                        <FormField
                            label="Biaya Kartu (%)"
                            htmlFor="ref-fee"
                            error={err.card_fee_percent}
                            hint="Persen dari nilai transaksi kartu, maksimal 4 angka di belakang titik."
                        >
                            <TextInput
                                id="ref-fee"
                                inputMode="decimal"
                                value={form.data.card_fee_percent}
                                hasError={Boolean(err.card_fee_percent)}
                                onChange={(e) => form.setData('card_fee_percent', e.target.value)}
                                placeholder="contoh: 1.5"
                            />
                        </FormField>
                    </div>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField label="Nomor Rekening" htmlFor="ref-account-number" error={err.account_number}>
                            <TextInput
                                id="ref-account-number"
                                value={form.data.account_number}
                                hasError={Boolean(err.account_number)}
                                onChange={(e) => form.setData('account_number', e.target.value)}
                            />
                        </FormField>
                        <FormField label="Atas Nama" htmlFor="ref-account-holder" error={err.account_holder}>
                            <TextInput
                                id="ref-account-holder"
                                value={form.data.account_holder}
                                hasError={Boolean(err.account_holder)}
                                onChange={(e) => form.setData('account_holder', e.target.value)}
                            />
                        </FormField>
                    </div>
                    <FormField
                        label="Akun Perkiraan"
                        htmlFor="ref-account-id"
                        error={err.account_id}
                        hint="Hanya akun kas atau bank. Dipakai untuk jurnal otomatis."
                    >
                        <SelectInput
                            id="ref-account-id"
                            value={form.data.account_id}
                            hasError={Boolean(err.account_id)}
                            onChange={(e) => form.setData('account_id', e.target.value)}
                            placeholder="— Belum diatur —"
                            options={accounts.map((account) => ({
                                value: String(account.id),
                                label: `${account.code} - ${account.name}`,
                            }))}
                        />
                    </FormField>
                </>
            );
        }

        const lockedDefault = Boolean(editing?.is_default);

        return (
            <>
                {nameField}
                <FormField label="Alamat" htmlFor="ref-address" error={err.address}>
                    <TextareaInput
                        id="ref-address"
                        value={form.data.address}
                        hasError={Boolean(err.address)}
                        onChange={(e) => form.setData('address', e.target.value)}
                    />
                </FormField>
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormField label="Telepon" htmlFor="ref-phone" error={err.phone}>
                        <TextInput
                            id="ref-phone"
                            value={form.data.phone}
                            hasError={Boolean(err.phone)}
                            onChange={(e) => form.setData('phone', e.target.value)}
                        />
                    </FormField>
                    <FormField label="Penanggung Jawab" htmlFor="ref-pic" error={err.pic_name}>
                        <TextInput
                            id="ref-pic"
                            value={form.data.pic_name}
                            hasError={Boolean(err.pic_name)}
                            onChange={(e) => form.setData('pic_name', e.target.value)}
                        />
                    </FormField>
                </div>
                <FormField
                    label="Gudang Utama"
                    htmlFor="ref-default"
                    error={err.is_default}
                    hint={
                        lockedDefault
                            ? 'Ini gudang utama. Untuk menggantinya, jadikan gudang lain sebagai utama.'
                            : 'Hanya satu gudang yang jadi utama. Memilih Ya akan melepas gudang utama sebelumnya.'
                    }
                >
                    <SelectInput
                        id="ref-default"
                        disabled={lockedDefault}
                        value={form.data.is_default ? '1' : '0'}
                        onChange={(e) => form.setData('is_default', e.target.value === '1')}
                        options={[
                            { value: '0', label: 'Tidak' },
                            { value: '1', label: 'Ya' },
                        ]}
                    />
                </FormField>
            </>
        );
    };

    return (
        <AppLayout
            title="Satuan, Jenis, Bank, Gudang"
            pageTitle="Satuan, Jenis, Bank, Gudang"
            subtitle="Pengelolaan satuan dasar, jenis item, bank pembayaran, dan gudang."
            activeMenu="master-data"
            activeSubmenu="master-data.references"
            actions={
                canCreate ? (
                    <Button variant="primary" onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        Tambah {label}
                    </Button>
                ) : null
            }
        >
            <div className="mb-3">
                <SegmentedControl<TabKey>
                    options={(Object.keys(TAB_LABELS) as TabKey[]).map((value) => ({ value, label: TAB_LABELS[value] }))}
                    value={tab}
                    onChange={changeTab}
                />
            </div>

            <DataTable
                columns={columnsByTab[tab]}
                rows={rows}
                getRowKey={(row) => row.id}
                meta={meta}
                search={filters.search}
                searchPlaceholder="Cari kode atau nama..."
                onSearchChange={(value) => visit({ search: value, page: 1 })}
                sortKey={filters.sort}
                sortDirection={filters.direction}
                onSortChange={(key, direction) => visit({ sort: key, direction, page: 1 })}
                onPageChange={(page) => visit({ page })}
                onPerPageChange={(perPage) => visit({ per_page: perPage, page: 1 })}
                emptyText={`Belum ada data ${label.toLowerCase()}.`}
                filters={
                    <div className="w-40 space-y-1.5">
                        <label className="block text-xs font-medium text-slate-600 dark:text-slate-300">Status</label>
                        <SelectInput
                            value={filters.status}
                            onChange={(e) => visit({ status: e.target.value, page: 1 })}
                            options={[
                                { value: 'all', label: 'Semua Status' },
                                { value: 'active', label: 'Aktif' },
                                { value: 'inactive', label: 'Nonaktif' },
                            ]}
                        />
                    </div>
                }
            />

            {formOpen ? (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
                            <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-100">
                                {editing ? `Ubah ${label}: ${editing.code}` : `Tambah ${label} Baru`}
                            </h2>
                            <button
                                type="button"
                                onClick={() => setFormOpen(false)}
                                aria-label="Tutup"
                                className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="mt-5 space-y-4">
                            <FormField
                                label="Kode"
                                htmlFor="ref-code"
                                error={form.errors.code}
                                hint={editing ? 'Kode tidak bisa diubah.' : 'Kosongkan agar dibuat otomatis.'}
                            >
                                <TextInput
                                    id="ref-code"
                                    value={form.data.code}
                                    disabled={editing !== null}
                                    hasError={Boolean(form.errors.code)}
                                    onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                                    placeholder="otomatis"
                                />
                            </FormField>

                            {renderFields()}

                            <div className="flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <Button variant="outline" onClick={() => setFormOpen(false)} disabled={form.processing}>
                                    Batal
                                </Button>
                                <Button type="submit" variant="primary" loading={form.processing}>
                                    {editing ? 'Simpan Perubahan' : `Simpan ${label}`}
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            ) : null}

            <ConfirmDialog
                open={Boolean(statusTarget)}
                title={statusTarget?.is_active ? `Nonaktifkan ${statusTarget.name}?` : `Aktifkan ${statusTarget?.name}?`}
                description={
                    statusTarget?.is_active
                        ? `${label} nonaktif tidak bisa dipilih untuk transaksi baru, tetapi data lama tetap utuh.`
                        : `${label} akan diaktifkan kembali dan bisa dipilih untuk transaksi.`
                }
                confirmLabel={statusTarget?.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                variant={statusTarget?.is_active ? 'danger' : 'primary'}
                processing={processing}
                onConfirm={handleToggleStatus}
                onCancel={() => setStatusTarget(null)}
            />

            <ConfirmDialog
                open={Boolean(deleteTarget)}
                title={`Hapus ${deleteTarget?.name}?`}
                description={`${label} yang sudah dipakai tidak bisa dihapus dan akan ditolak. Untuk data yang sudah dipakai, gunakan Nonaktifkan.`}
                confirmLabel="Hapus"
                variant="danger"
                processing={processing}
                onConfirm={handleDelete}
                onCancel={() => setDeleteTarget(null)}
            />
        </AppLayout>
    );
}
