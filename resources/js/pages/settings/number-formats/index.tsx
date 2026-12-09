import { Button, DataTable, FormField, SegmentedControl, TextInput, type DataTableColumn } from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { usePermission } from '@/lib/permissions';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { FileDigit, Pencil, X } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';

type ResetPeriod = 'daily' | 'monthly' | 'yearly' | 'none';

interface NumberFormatRow {
    id: number;
    doc_type: string;
    name: string;
    prefix: string;
    pattern: string;
    seq_padding: number;
    reset_period: ResetPeriod;
    is_active: boolean;
    period_key: string;
    last_number: number;
    next_number: number;
    preview: string;
}

interface SampleDate {
    display: string;
    yyyy: string;
    yy: string;
    mm: string;
    dd: string;
}

interface NumberFormatsPageProps {
    formats: NumberFormatRow[];
    sampleDate: SampleDate;
}

const RESET_PERIOD_LABELS: Record<ResetPeriod, string> = {
    daily: 'Harian',
    monthly: 'Bulanan',
    yearly: 'Tahunan',
    none: 'Tidak Reset',
};

const DATE_PRESETS = [
    { label: 'Tahun+Bulan (202612)', pattern: '{PREFIX}/{YYYY}{MM}/{SEQ}' },
    { label: 'Tanggal Penuh (20261209)', pattern: '{PREFIX}/{YYYY}{MM}{DD}/{SEQ}' },
    { label: 'Tahun 2 Digit (2612)', pattern: '{PREFIX}/{YY}{MM}/{SEQ}' },
    { label: 'Tahunan (2026)', pattern: '{PREFIX}/{YYYY}/{SEQ}' },
    { label: 'Tanpa Tanggal', pattern: '{PREFIX}-{SEQ}' },
];

const PATTERN_TOKENS = ['{PREFIX}', '{YYYY}', '{YY}', '{MM}', '{DD}', '{SEQ}'];

function buildLivePreview(
    prefix: string,
    pattern: string,
    seqPadding: number,
    nextNumber: number,
    sampleDate: SampleDate,
): string {
    const padding = Math.max(1, Math.min(10, Number(seqPadding) || 1));
    const safePrefix = prefix.trim().toUpperCase() || 'DOC';

    let output = (pattern || '{PREFIX}/{YYYY}{MM}/{SEQ}')
        .replaceAll('{PREFIX}', safePrefix)
        .replaceAll('{YYYY}', sampleDate.yyyy)
        .replaceAll('{YY}', sampleDate.yy)
        .replaceAll('{MM}', sampleDate.mm)
        .replaceAll('{DD}', sampleDate.dd);

    output = output.replace(/\{SEQ(?::(\d+))?\}/g, (_match, explicitPadding: string | undefined) => {
        const width = explicitPadding ? Math.max(1, Number(explicitPadding)) : padding;
        return String(Math.max(1, nextNumber)).padStart(width, '0');
    });

    return output;
}

export default function NumberFormatsIndex({ formats, sampleDate }: NumberFormatsPageProps) {
    const { can } = usePermission();
    const canEdit = can('settings.number-formats.edit');

    const [search, setSearch] = useState('');
    const [editingRow, setEditingRow] = useState<NumberFormatRow | null>(null);

    const form = useForm<{
        name: string;
        prefix: string;
        pattern: string;
        seq_padding: number;
        reset_period: ResetPeriod;
        is_active: boolean;
    }>({
        name: '',
        prefix: '',
        pattern: '{PREFIX}/{YYYY}{MM}/{SEQ}',
        seq_padding: 4,
        reset_period: 'monthly',
        is_active: true,
    });

    const filteredRows = useMemo(() => {
        const keyword = search.trim().toLowerCase();
        if (!keyword) {
            return formats;
        }

        return formats.filter(
            (row) =>
                row.name.toLowerCase().includes(keyword) ||
                row.doc_type.toLowerCase().includes(keyword) ||
                row.prefix.toLowerCase().includes(keyword) ||
                row.preview.toLowerCase().includes(keyword),
        );
    }, [formats, search]);

    const openEditor = (row: NumberFormatRow) => {
        setEditingRow(row);
        form.clearErrors();
        form.setData({
            name: row.name,
            prefix: row.prefix,
            pattern: row.pattern,
            seq_padding: row.seq_padding,
            reset_period: row.reset_period,
            is_active: row.is_active,
        });
    };

    const closeEditor = () => {
        if (form.processing) {
            return;
        }
        setEditingRow(null);
        form.clearErrors();
    };

    const appendToken = (token: string) => {
        const current = form.data.pattern;
        const separator = current !== '' && !current.endsWith('/') && !current.endsWith('-') ? '/' : '';
        form.setData('pattern', `${current}${separator}${token}`);
    };

    const livePreview = useMemo(() => {
        if (!editingRow) {
            return '';
        }

        return buildLivePreview(
            form.data.prefix,
            form.data.pattern,
            form.data.seq_padding,
            editingRow.next_number,
            sampleDate,
        );
    }, [editingRow, form.data.prefix, form.data.pattern, form.data.seq_padding, sampleDate]);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!editingRow) {
            return;
        }

        form.put(`/settings/number-formats/${editingRow.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditingRow(null);
            },
        });
    };

    const columns: DataTableColumn<NumberFormatRow>[] = [
        {
            key: 'name',
            label: 'Jenis Transaksi',
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-900 dark:text-slate-100">{row.name}</p>
                    <p className="font-mono text-xs text-slate-500 dark:text-slate-400">{row.doc_type}</p>
                </div>
            ),
        },
        {
            key: 'prefix',
            label: 'Awalan',
            render: (row) => (
                <span className="inline-flex rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                    {row.prefix}
                </span>
            ),
        },
        {
            key: 'pattern',
            label: 'Pola & Panjang',
            render: (row) => (
                <div>
                    <p className="font-mono text-xs text-slate-700 dark:text-slate-200">{row.pattern}</p>
                    <p className="text-[11px] text-slate-500 dark:text-slate-400">Urutan {row.seq_padding} digit</p>
                </div>
            ),
        },
        {
            key: 'reset_period',
            label: 'Reset',
            render: (row) => (
                <span className="inline-flex rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-medium text-accent-600">
                    {RESET_PERIOD_LABELS[row.reset_period]}
                </span>
            ),
        },
        {
            key: 'preview',
            label: 'Pratinjau Berikutnya',
            render: (row) => (
                <div>
                    <p className="font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">{row.preview}</p>
                    <p className="text-[11px] text-slate-500 dark:text-slate-400">
                        Periode: {row.period_key} · Terakhir #{row.last_number}
                    </p>
                </div>
            ),
        },
        {
            key: 'is_active',
            label: 'Status',
            render: (row) => (
                <span
                    className={cn(
                        'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                        row.is_active
                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                    )}
                >
                    {row.is_active ? 'Aktif' : 'Nonaktif'}
                </span>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            render: (row) =>
                canEdit ? (
                    <Button type="button" variant="outline" size="sm" onClick={() => openEditor(row)}>
                        <Pencil className="h-3.5 w-3.5" />
                        <span>Ubah</span>
                    </Button>
                ) : (
                    <span className="text-xs text-slate-400">Lihat saja</span>
                ),
        },
    ];

    return (
        <AppLayout
            title="Format Nomor Transaksi"
            pageTitle="Format Nomor Transaksi"
            subtitle={`Sesuaikan awalan, format tanggal, panjang urutan, dan reset harian/bulanan/tahunan. Tanggal referensi: ${sampleDate.display} (Asia/Jakarta).`}
            activeMenu="settings"
            activeSubmenu="settings.number-formats"
        >
            <div className="space-y-4">
                <DataTable<NumberFormatRow>
                    columns={columns}
                    rows={filteredRows}
                    getRowKey={(row) => row.id}
                    search={search}
                    onSearchChange={setSearch}
                    searchPlaceholder="Cari jenis transaksi, awalan, atau pratinjau..."
                    emptyText="Format nomor transaksi tidak ditemukan."
                />
            </div>

            {editingRow ? (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="edit-number-format-title"
                >
                    <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                            <div className="flex items-center gap-3">
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-accent-soft text-accent-600">
                                    <FileDigit className="h-5 w-5" />
                                </div>
                                <div>
                                    <h2 id="edit-number-format-title" className="text-base font-semibold text-slate-900 dark:text-slate-100">
                                        Ubah Format Nomor
                                    </h2>
                                    <p className="font-mono text-xs text-slate-500 dark:text-slate-400">{editingRow.doc_type}</p>
                                </div>
                            </div>

                            <button
                                type="button"
                                onClick={closeEditor}
                                aria-label="Tutup modal"
                                className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="mt-5 space-y-4">
                            {/* Pratinjau Box */}
                            <div className="rounded-xl border border-accent-border bg-accent-soft p-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p className="text-xs font-medium text-accent-600">Pratinjau Nomor</p>
                                        <p className="mt-0.5 font-mono text-lg font-bold tracking-wide text-slate-900 dark:text-white">
                                            {livePreview}
                                        </p>
                                    </div>
                                    <div className="text-right text-xs text-slate-600 dark:text-slate-300">
                                        <p>Urutan berikutnya: #{editingRow.next_number}</p>
                                        <p>Tanggal: {sampleDate.display}</p>
                                    </div>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <FormField label="Nama Jenis Transaksi" htmlFor="nf_name" required error={form.errors.name}>
                                    <TextInput
                                        id="nf_name"
                                        value={form.data.name}
                                        hasError={Boolean(form.errors.name)}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                    />
                                </FormField>

                                <FormField label="Awalan (Prefix)" htmlFor="nf_prefix" required error={form.errors.prefix}>
                                    <TextInput
                                        id="nf_prefix"
                                        value={form.data.prefix}
                                        hasError={Boolean(form.errors.prefix)}
                                        onChange={(e) => form.setData('prefix', e.target.value.toUpperCase())}
                                    />
                                </FormField>
                            </div>

                            <div className="space-y-2">
                                <p className="text-xs font-medium text-slate-600 dark:text-slate-300">Pilihan Cepat Format Tanggal</p>
                                <div className="flex flex-wrap gap-1.5">
                                    {DATE_PRESETS.map((preset) => (
                                        <button
                                            key={preset.pattern}
                                            type="button"
                                            onClick={() => form.setData('pattern', preset.pattern)}
                                            className={cn(
                                                'cursor-pointer rounded-md border px-2.5 py-1 text-xs transition-colors',
                                                form.data.pattern === preset.pattern
                                                    ? 'border-accent-600 bg-accent-soft font-medium text-accent-600'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800',
                                            )}
                                        >
                                            {preset.label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <FormField
                                label="Pola Format Nomor"
                                htmlFor="nf_pattern"
                                required
                                error={form.errors.pattern}
                                hint="Wajib memuat {SEQ}. Token tersedia: {PREFIX}, {YYYY}, {YY}, {MM}, {DD}, {SEQ}."
                            >
                                <TextInput
                                    id="nf_pattern"
                                    value={form.data.pattern}
                                    hasError={Boolean(form.errors.pattern)}
                                    className="font-mono"
                                    onChange={(e) => form.setData('pattern', e.target.value)}
                                />
                            </FormField>

                            <div className="flex flex-wrap items-center gap-1.5">
                                <span className="text-xs text-slate-500 dark:text-slate-400">Sisipkan token:</span>
                                {PATTERN_TOKENS.map((token) => (
                                    <button
                                        key={token}
                                        type="button"
                                        onClick={() => appendToken(token)}
                                        className="cursor-pointer rounded border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-xs text-slate-700 hover:border-accent-600 hover:text-accent-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                    >
                                        {token}
                                    </button>
                                ))}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <FormField
                                    label="Panjang Urutan (Digit)"
                                    htmlFor="nf_seq_padding"
                                    required
                                    error={form.errors.seq_padding}
                                >
                                    <TextInput
                                        id="nf_seq_padding"
                                        type="number"
                                        min={1}
                                        max={10}
                                        value={form.data.seq_padding}
                                        hasError={Boolean(form.errors.seq_padding)}
                                        onChange={(e) => form.setData('seq_padding', Math.max(1, Math.min(10, Number(e.target.value) || 1)))}
                                    />
                                </FormField>

                                <FormField label="Periode Reset Urutan" error={form.errors.reset_period}>
                                    <SegmentedControl<ResetPeriod>
                                        value={form.data.reset_period}
                                        onChange={(value) => form.setData('reset_period', value)}
                                        options={[
                                            { value: 'daily', label: 'Harian' },
                                            { value: 'monthly', label: 'Bulanan' },
                                            { value: 'yearly', label: 'Tahunan' },
                                            { value: 'none', label: 'Tidak Reset' },
                                        ]}
                                    />
                                </FormField>
                            </div>

                            <label className="flex cursor-pointer items-center gap-2.5 pt-1">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_active}
                                    onChange={(e) => form.setData('is_active', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-600"
                                />
                                <span className="text-sm text-slate-700 dark:text-slate-200">Format aktif digunakan pada transaksi</span>
                            </label>

                            <div className="flex justify-end gap-2.5 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <Button type="button" variant="outline" onClick={closeEditor} disabled={form.processing}>
                                    Batal
                                </Button>
                                <Button type="submit" loading={form.processing}>
                                    Simpan Format
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            ) : null}
        </AppLayout>
    );
}
