import { ConfirmDialog } from '@/components/common/confirm-dialog';
import Field, { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { formatNumber, rupiah } from '@/lib/format';
import { Link, router, usePage } from '@inertiajs/react';
import { Fragment, useState } from 'react';

type Operation = 'percent_up' | 'percent_down' | 'amount_up' | 'amount_down' | 'set';

interface FormState {
    category_id: string;
    supplier_id: string;
    price_mode: string;
    status: string;
    level: string;
    operation: Operation;
    value: string;
    rounding: string;
}

type Params = Partial<Record<keyof FormState, string | number | null>>;

interface PreviewRow {
    id: number;
    unit: string;
    level: number | null;
    min_qty: string;
    old: string;
    new: string;
    zeroed: boolean;
}

interface PreviewItem {
    id: number;
    code: string;
    name: string;
    price_mode: string;
    rows: PreviewRow[];
}

interface Preview {
    summary: {
        items_matched: number;
        items_without_price: number;
        items_changed: number;
        rows_changed: number;
        rows_unchanged: number;
        rows_zeroed: number;
    };
    items: PreviewItem[];
    truncated: boolean;
    signature: string;
}

interface Props {
    params: Params | null;
    preview: Preview | null;
    categories: { id: number; name: string }[];
    suppliers: { id: number; name: string }[];
    priceModes: { value: string; label: string }[];
    roundings: number[];
    limits: { max_items: number; preview_items: number };
}

const OPERATIONS: Record<Operation, { label: string; unit: string; hint: string }> = {
    percent_up: { label: 'Naik persen', unit: '%', hint: 'Contoh: 5 atau 7,5. Maksimal 1.000.' },
    percent_down: { label: 'Turun persen', unit: '%', hint: 'Contoh: 5 atau 7,5. Maksimal 100.' },
    amount_up: {
        label: 'Naik nominal',
        unit: 'Rp',
        hint: 'Nominal per satuan dasar. Satuan lain dikali isi konversi (1 Pak isi 10 = 10x).',
    },
    amount_down: {
        label: 'Turun nominal',
        unit: 'Rp',
        hint: 'Nominal per satuan dasar. Satuan lain dikali isi konversi. Hasil di bawah 0 menjadi 0.',
    },
    set: {
        label: 'Set harga',
        unit: 'Rp',
        hint: 'Harga satuan dasar. Satuan lain dikali isi konversi. Semua rentang qty dan level disamakan.',
    },
};

const STATUSES = [
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
    { value: 'all', label: 'Semua' },
];

const text = (value: string | number | null | undefined, fallback = ''): string =>
    value === null || value === undefined || value === '' ? fallback : String(value);

const initialForm = (p: Params | null): FormState => ({
    category_id: text(p?.category_id),
    supplier_id: text(p?.supplier_id),
    price_mode: text(p?.price_mode),
    status: text(p?.status, 'active'),
    level: text(p?.level),
    operation: text(p?.operation, 'percent_up') as Operation,
    value: text(p?.value),
    rounding: text(p?.rounding, '1'),
});

const toQuery = (form: FormState): Record<string, string> =>
    Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '')) as Record<string, string>;

const toCents = (value: string): bigint => {
    const [whole, fraction = ''] = value.split('.');

    return BigInt(whole) * 100n + BigInt((fraction + '00').slice(0, 2));
};

const price = (value: string): string => rupiah(value, !value.endsWith('.00'));

function difference(oldValue: string, newValue: string): string {
    const diff = toCents(newValue) - toCents(oldValue);
    const abs = diff < 0n ? -diff : diff;
    const amount = `${abs / 100n}.${(abs % 100n).toString().padStart(2, '0')}`;
    const percent =
        toCents(oldValue) === 0n
            ? ''
            : ` (${diff > 0n ? '+' : '−'}${((Math.abs(Number(diff)) / Number(toCents(oldValue))) * 100).toFixed(2).replace('.', ',')}%)`;

    return `${diff > 0n ? '+' : '−'}${price(amount)}${percent}`;
}

export default function BulkPrice({ params, preview, categories, suppliers, priceModes, roundings, limits }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [form, setForm] = useState<FormState>(() => initialForm(params));
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);

    const set = <K extends keyof FormState>(key: K, value: FormState[K]) => setForm((f) => ({ ...f, [key]: value }));
    const operation = OPERATIONS[form.operation];
    const previewed = params === null ? null : toQuery(initialForm(params));
    const dirty = preview !== null && JSON.stringify(toQuery(form)) !== JSON.stringify(previewed);
    const summary = preview?.summary ?? null;
    const canApply = preview !== null && summary !== null && summary.items_changed > 0 && !dirty && !busy;

    const runPreview = () => {
        setBusy(true);
        router.get(route('master-data.items.bulk-price.preview'), toQuery(form), {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setBusy(false),
        });
    };

    const reset = () => {
        setForm(initialForm(null));
        router.get(route('master-data.items.bulk-price'));
    };

    const apply = () => {
        if (!preview || !previewed) {
            return;
        }

        setConfirming(false);
        setBusy(true);
        router.post(
            route('master-data.items.bulk-price.apply'),
            { ...previewed, signature: preview.signature },
            { preserveScroll: true, onFinish: () => setBusy(false) },
        );
    };

    const cards: { label: string; value: number; tone?: string }[] = summary
        ? [
              { label: 'Item sesuai filter', value: summary.items_matched },
              { label: 'Item berubah', value: summary.items_changed, tone: 'text-blue-700' },
              { label: 'Baris harga berubah', value: summary.rows_changed, tone: 'text-blue-700' },
              { label: 'Baris tidak berubah', value: summary.rows_unchanged },
              { label: 'Item tanpa harga (dilewati)', value: summary.items_without_price },
              { label: 'Harga menjadi 0', value: summary.rows_zeroed, tone: summary.rows_zeroed > 0 ? 'text-red-600' : '' },
          ]
        : [];

    return (
        <AppLayout
            title="Ubah Harga Massal"
            pageTitle="Ubah Harga Massal"
            subtitle="Lihat pratinjau dulu, baru terapkan"
            activeMenu="master-data"
            activeSubmenu="master-data.items.bulk-price"
            actions={
                <Link href={route('master-data.items')} className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm">
                    Kembali ke item
                </Link>
            }
        >
            <div className="space-y-4">
                {errors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.base}</div>}
                {errors.signature && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.signature}</div>}

                <div className="space-y-4 rounded-lg border bg-white p-4">
                    <h2 className="text-xs font-semibold tracking-wide text-gray-500 uppercase">Item yang diubah</h2>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <Field label="Jenis" error={errors.category_id}>
                            <select value={form.category_id} onChange={(e) => set('category_id', e.target.value)} className={inputClass}>
                                <option value="">Semua jenis</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Supplier" error={errors.supplier_id}>
                            <select value={form.supplier_id} onChange={(e) => set('supplier_id', e.target.value)} className={inputClass}>
                                <option value="">Semua supplier</option>
                                {suppliers.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Mode harga" error={errors.price_mode}>
                            <select value={form.price_mode} onChange={(e) => set('price_mode', e.target.value)} className={inputClass}>
                                <option value="">Semua mode</option>
                                {priceModes.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Status item" error={errors.status}>
                            <select value={form.status} onChange={(e) => set('status', e.target.value)} className={inputClass}>
                                {STATUSES.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>

                    <h2 className="pt-2 text-xs font-semibold tracking-wide text-gray-500 uppercase">Perubahan harga</h2>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <Field label="Operasi" error={errors.operation}>
                            <select value={form.operation} onChange={(e) => set('operation', e.target.value as Operation)} className={inputClass}>
                                {Object.entries(OPERATIONS).map(([value, o]) => (
                                    <option key={value} value={value}>
                                        {o.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label={`Nilai (${operation.unit})`} error={errors.value} hint={operation.hint}>
                            <input
                                value={form.value}
                                onChange={(e) => set('value', e.target.value)}
                                inputMode="decimal"
                                placeholder="0"
                                className={`${inputClass} text-right`}
                            />
                        </Field>
                        <Field label="Pembulatan hasil" error={errors.rounding} hint="Setengah ke atas ke kelipatan ini.">
                            <select value={form.rounding} onChange={(e) => set('rounding', e.target.value)} className={inputClass}>
                                {roundings.map((r) => (
                                    <option key={r} value={r}>
                                        {r === 1 ? 'Rp1 (tanpa pembulatan)' : `Kelipatan ${formatNumber(r)}`}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Level harga" error={errors.level} hint="Batasi ke satu level (mode qty dan level).">
                            <select value={form.level} onChange={(e) => set('level', e.target.value)} className={inputClass}>
                                <option value="">Semua level</option>
                                {[1, 2, 3, 4, 5].map((l) => (
                                    <option key={l} value={l}>
                                        Level {l}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>

                    <div className="flex flex-wrap items-center gap-3 pt-1">
                        <button
                            type="button"
                            onClick={runPreview}
                            disabled={busy || form.value.trim() === ''}
                            className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white disabled:opacity-50"
                        >
                            Lihat pratinjau
                        </button>
                        <button type="button" onClick={reset} className="text-sm text-blue-700 underline">
                            Reset
                        </button>
                        <span className="text-xs text-gray-500">
                            Pratinjau tidak mengubah data. Maksimal {formatNumber(limits.max_items)} item sekali proses.
                        </span>
                    </div>
                </div>

                {preview && summary && (
                    <>
                        {dirty && (
                            <div className="rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">
                                Pilihan di atas sudah berubah. Klik &quot;Lihat pratinjau&quot; lagi sebelum menerapkan.
                            </div>
                        )}

                        <div className="grid grid-cols-2 gap-3 lg:grid-cols-6">
                            {cards.map((c) => (
                                <div key={c.label} className="rounded-lg border bg-white p-3">
                                    <p className="text-xs text-gray-500">{c.label}</p>
                                    <p className={`text-xl font-semibold ${c.tone ?? ''}`}>{formatNumber(c.value)}</p>
                                </div>
                            ))}
                        </div>

                        <div className="overflow-x-auto rounded-lg border bg-white">
                            <table className="w-full text-sm">
                                <thead className="bg-gray-50 text-left text-xs text-gray-600">
                                    <tr>
                                        <th className="p-3">Item</th>
                                        <th className="p-3">Satuan</th>
                                        <th className="p-3">Level</th>
                                        <th className="p-3 text-right">Qty min</th>
                                        <th className="p-3 text-right">Harga lama</th>
                                        <th className="p-3 text-right">Harga baru</th>
                                        <th className="p-3 text-right">Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {preview.items.map((item) => (
                                        <Fragment key={item.id}>
                                            {item.rows.map((row, index) => (
                                                <tr key={row.id} className={index === 0 ? 'border-t' : ''}>
                                                    <td className="p-3">
                                                        {index === 0 && (
                                                            <>
                                                                <span className="font-medium">{item.name}</span>
                                                                <span className="ml-2 text-xs text-gray-500">{item.code}</span>
                                                            </>
                                                        )}
                                                    </td>
                                                    <td className="p-3">{row.unit}</td>
                                                    <td className="p-3">{row.level ? `L${row.level}` : '—'}</td>
                                                    <td className="p-3 text-right">
                                                        {item.price_mode === 'qty_tier' ? formatNumber(row.min_qty) : '—'}
                                                    </td>
                                                    <td className="p-3 text-right text-gray-500">{price(row.old)}</td>
                                                    <td className={`p-3 text-right font-medium ${row.zeroed ? 'text-red-600' : ''}`}>
                                                        {price(row.new)}
                                                        {row.zeroed && <span className="ml-1 text-xs">(jadi 0)</span>}
                                                    </td>
                                                    <td className="p-3 text-right text-xs whitespace-nowrap text-gray-600">
                                                        {difference(row.old, row.new)}
                                                    </td>
                                                </tr>
                                            ))}
                                        </Fragment>
                                    ))}
                                    {preview.items.length === 0 && (
                                        <tr>
                                            <td colSpan={7} className="p-6 text-center text-gray-500">
                                                Tidak ada harga yang berubah dengan pilihan ini.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {preview.truncated && (
                            <p className="text-xs text-gray-500">
                                Pratinjau menampilkan {formatNumber(limits.preview_items)} dari {formatNumber(summary.items_changed)} item yang
                                berubah. Semua item yang berubah tetap diterapkan.
                            </p>
                        )}

                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setConfirming(true)}
                                disabled={!canApply}
                                className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white disabled:opacity-50"
                            >
                                Terapkan perubahan
                            </button>
                            <span className="text-xs text-gray-500">Harga lama tercatat di Log Aktivitas. Tidak ada tombol batal.</span>
                        </div>
                    </>
                )}
            </div>

            <ConfirmDialog
                open={confirming}
                title="Terapkan perubahan harga"
                description={`Ubah ${formatNumber(summary?.rows_changed ?? 0)} baris harga pada ${formatNumber(summary?.items_changed ?? 0)} item sesuai pratinjau?`}
                confirmLabel="Terapkan"
                variant="danger"
                onConfirm={apply}
                onCancel={() => setConfirming(false)}
            />
        </AppLayout>
    );
}
