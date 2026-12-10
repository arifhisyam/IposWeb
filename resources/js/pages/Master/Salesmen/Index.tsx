import Field, { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { rupiah } from '@/lib/format';
import { router, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

interface SalesmanRow {
    id: number;
    code: string;
    name: string;
    phone?: string | null;
    email?: string | null;
    address?: string | null;
    commission_type: 'none' | 'percent_sale' | 'percent_profit' | 'fixed';
    commission_rate: string | number;
    commission_amount: string | number;
    is_active: boolean;
}

type SalesmanFormData = {
    code?: string;
    name: string;
    phone: string;
    email: string;
    address: string;
    commission_type: 'none' | 'percent_sale' | 'percent_profit' | 'fixed';
    commission_rate: number | string;
    commission_amount: number | string;
    is_active: boolean;
};

const empty: SalesmanFormData = {
    code: '',
    name: '',
    phone: '',
    email: '',
    address: '',
    commission_type: 'percent_sale',
    commission_rate: 0,
    commission_amount: 0,
    is_active: true,
};

const pill = (on: unknown) =>
    `rounded-full border px-3 py-1 text-sm ${on ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-300 text-gray-600'}`;

export default function Index({
    salesmen,
    filters,
}: {
    salesmen: SalesmanRow[];
    filters: { search?: string; active?: string | number };
}) {
    const { errors, flash } = usePage<{ errors: Record<string, string>; flash?: { success?: string } }>().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [editing, setEditing] = useState<null | 'new' | SalesmanRow>(null);
    const form = useForm<SalesmanFormData>(empty);

    const go = (extra: Record<string, unknown> = {}) => {
        setSelected([]);
        router.get(route('master-data.salesmen'), { ...filters, search, ...extra }, { preserveState: true, replace: true });
    };
    const open = (row: 'new' | SalesmanRow) => {
        form.clearErrors();
        form.setData(
            row === 'new'
                ? empty
                : {
                      name: row.name,
                      phone: row.phone ?? '',
                      email: row.email ?? '',
                      address: row.address ?? '',
                      commission_type: row.commission_type,
                      commission_rate: row.commission_rate,
                      commission_amount: row.commission_amount,
                      is_active: row.is_active,
                  },
        );
        setEditing(row);
    };
    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => setEditing(null) };
        if (editing === 'new') {
            form.post(route('master-data.salesmen.store'), opts);
        } else if (editing) {
            form.put(route('master-data.salesmen.update', editing.id), opts);
        }
    };
    const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));
    const allChecked = salesmen.length > 0 && salesmen.every((r) => selected.includes(r.id));
    const bulkDeactivate = () =>
        confirm(`Nonaktifkan ${selected.length} sales?`) &&
        router.post(route('master-data.salesmen.bulk-deactivate'), { ids: selected }, { onSuccess: () => setSelected([]) });
    const destroy = (s: SalesmanRow) => confirm(`Hapus ${s.name}?`) && router.delete(route('master-data.salesmen.destroy', s.id));
    const komisi = (s: SalesmanRow) => {
        if (s.commission_type === 'none') return 'Tanpa komisi';
        if (s.commission_type === 'fixed') return `${rupiah(s.commission_amount)} tetap`;
        return `${Number(s.commission_rate).toLocaleString('id-ID')}% dari ${s.commission_type === 'percent_profit' ? 'laba' : 'penjualan'}`;
    };

    return (
        <AppLayout
            title="Sales"
            pageTitle="Sales"
            subtitle={`${salesmen.length} sales`}
            activeMenu="master-data"
            activeSubmenu="master-data.salesmen"
            actions={
                <button onClick={() => open('new')} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                    + Sales baru
                </button>
            }
        >
            <div className="space-y-4">
                {flash?.success && <div className="rounded bg-green-50 p-3 text-sm text-green-700">{flash.success}</div>}
                {errors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.base}</div>}

                <div className="flex items-end gap-3 rounded-lg border bg-white p-4">
                    <form
                        className="flex-1"
                        onSubmit={(e: FormEvent) => {
                            e.preventDefault();
                            go();
                        }}
                    >
                        <span className="text-xs text-gray-500">Cari</span>
                        <input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Kode, nama, atau telepon"
                            className="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                        />
                    </form>
                    <button onClick={() => go({ active: filters.active ? '' : 1 })} className={pill(filters.active)}>
                        Aktif
                    </button>
                </div>

                {selected.length > 0 && (
                    <div className="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm">
                        <span className="font-medium text-blue-800">{selected.length} sales dipilih</span>
                        <button onClick={bulkDeactivate} className="rounded border border-blue-700 bg-white px-3 py-1 text-blue-700">
                            Nonaktifkan
                        </button>
                    </div>
                )}

                <div className="overflow-x-auto rounded-lg border bg-white">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-xs text-gray-600">
                            <tr>
                                <th className="p-3">
                                    <input
                                        type="checkbox"
                                        checked={allChecked}
                                        onChange={() => setSelected(allChecked ? [] : salesmen.map((r) => r.id))}
                                    />
                                </th>
                                <th className="p-3">Kode</th>
                                <th className="p-3">Nama sales</th>
                                <th className="p-3">Telepon</th>
                                <th className="p-3">Email</th>
                                <th className="p-3">Komisi</th>
                                <th className="p-3">Status</th>
                                <th className="p-3" />
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {salesmen.map((s) => (
                                <tr key={s.id} className={`border-t ${selected.includes(s.id) ? 'bg-blue-50' : ''}`}>
                                    <td className="p-3">
                                        <input type="checkbox" checked={selected.includes(s.id)} onChange={() => toggle(s.id)} />
                                    </td>
                                    <td className="p-3">{s.code}</td>
                                    <td className="p-3 font-medium">{s.name}</td>
                                    <td className="p-3">{s.phone}</td>
                                    <td className="p-3">{s.email}</td>
                                    <td className="p-3">{komisi(s)}</td>
                                    <td className="p-3">
                                        <span
                                            className={`rounded px-2 py-0.5 text-xs ${s.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'}`}
                                        >
                                            {s.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </td>
                                    <td className="p-3">
                                        <button onClick={() => open(s)} className="text-blue-700">
                                            Ubah
                                        </button>
                                    </td>
                                    <td className="p-3">
                                        <button onClick={() => destroy(s)} className="text-xs text-red-600">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {salesmen.length === 0 && (
                                <tr>
                                    <td colSpan={9} className="p-6 text-center text-gray-500">
                                        Belum ada sales.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {editing && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
                    <form onSubmit={submit} className="w-full max-w-lg space-y-4 rounded-lg bg-white p-6">
                        <h2 className="text-lg font-semibold">{editing === 'new' ? 'Sales baru' : `Ubah ${editing.code}`}</h2>
                        {editing === 'new' && (
                            <Field label="Kode" error={form.errors.code} hint="Kosongkan untuk kode otomatis.">
                                <input className={inputClass} value={form.data.code ?? ''} onChange={(e) => form.setData('code', e.target.value)} />
                            </Field>
                        )}
                        <Field label="Nama sales" error={form.errors.name}>
                            <input className={inputClass} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </Field>
                        <div className="grid grid-cols-2 gap-4">
                            <Field label="Telepon" error={form.errors.phone}>
                                <input className={inputClass} value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                            </Field>
                            <Field label="Email" error={form.errors.email}>
                                <input className={inputClass} value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                            </Field>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <Field label="Dasar komisi" error={form.errors.commission_type}>
                                <select
                                    className={inputClass}
                                    value={form.data.commission_type}
                                    onChange={(e) =>
                                        form.setData(
                                            'commission_type',
                                            e.target.value as 'none' | 'percent_sale' | 'percent_profit' | 'fixed',
                                        )
                                    }
                                >
                                    <option value="none">Tanpa komisi</option>
                                    <option value="percent_sale">Persen dari penjualan</option>
                                    <option value="percent_profit">Persen dari laba</option>
                                    <option value="fixed">Nominal tetap</option>
                                </select>
                            </Field>
                            <Field label="Persen komisi (%)" error={form.errors.commission_rate}>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    className={inputClass}
                                    value={form.data.commission_rate}
                                    onChange={(e) => form.setData('commission_rate', e.target.value)}
                                />
                            </Field>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                            Aktif
                        </label>
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setEditing(null)} className="rounded-md border px-4 py-2 text-sm">
                                Batal
                            </button>
                            <button disabled={form.processing} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AppLayout>
    );
}
