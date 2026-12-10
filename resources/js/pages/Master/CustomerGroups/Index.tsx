import CustomerTabs from '@/components/Master/CustomerTabs';
import Field, { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { router, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

interface CustomerGroupRow {
    id: number;
    code: string;
    name: string;
    price_level: number;
    discount_percent: string | number;
    description?: string | null;
    customers_count: number;
    is_system: boolean;
    is_active: boolean;
}

type GroupFormData = {
    code?: string;
    name: string;
    price_level: number | string;
    discount_percent: number | string;
    description: string;
    is_active: boolean;
};

export default function Index({ groups }: { groups: CustomerGroupRow[] }) {
    const { errors: pageErrors, flash } = usePage<{ errors: Record<string, string>; flash?: { success?: string } }>().props;
    const [editing, setEditing] = useState<null | 'new' | CustomerGroupRow>(null);
    const form = useForm<GroupFormData>({ code: '', name: '', price_level: 1, discount_percent: 0, description: '', is_active: true });

    const open = (g: 'new' | CustomerGroupRow) => {
        form.clearErrors();
        form.setData(
            g === 'new'
                ? { code: '', name: '', price_level: 1, discount_percent: 0, description: '', is_active: true }
                : { name: g.name, price_level: g.price_level, discount_percent: g.discount_percent, description: g.description ?? '', is_active: g.is_active },
        );
        setEditing(g);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => setEditing(null) };
        if (editing === 'new') {
            form.post(route('master-data.customer-groups.store'), opts);
        } else if (editing) {
            form.put(route('master-data.customer-groups.update', editing.id), opts);
        }
    };

    const destroy = (g: CustomerGroupRow) => confirm(`Hapus grup ${g.name}?`) && router.delete(route('master-data.customer-groups.destroy', g.id));

    return (
        <AppLayout
            title="Grup pelanggan"
            pageTitle="Pelanggan & Grup"
            subtitle={`${groups.length} grup`}
            activeMenu="master-data"
            activeSubmenu="master-data.customers"
            actions={
                <button onClick={() => open('new')} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                    + Grup baru
                </button>
            }
        >
            <div className="space-y-4">
                <CustomerTabs active="groups" />

                {flash?.success && <div className="rounded bg-green-50 p-3 text-sm text-green-700">{flash.success}</div>}
                {pageErrors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{pageErrors.base}</div>}

                <div className="overflow-x-auto rounded-lg border bg-white">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-xs text-gray-600">
                            <tr>
                                <th className="p-3">Kode</th>
                                <th className="p-3">Nama grup</th>
                                <th className="p-3">Level harga</th>
                                <th className="p-3 text-right">Diskon default</th>
                                <th className="p-3 text-right">Pelanggan</th>
                                <th className="p-3">Status</th>
                                <th className="p-3" />
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {groups.map((g) => (
                                <tr key={g.id} className="border-t">
                                    <td className="p-3">{g.code}</td>
                                    <td className="p-3 font-medium">{g.name}</td>
                                    <td className="p-3">Level {g.price_level}</td>
                                    <td className="p-3 text-right">{Number(g.discount_percent).toLocaleString('id-ID')}%</td>
                                    <td className="p-3 text-right">{g.customers_count}</td>
                                    <td className="p-3">
                                        <span
                                            className={`rounded px-2 py-0.5 text-xs ${g.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'}`}
                                        >
                                            {g.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </td>
                                    <td className="p-3">
                                        <button onClick={() => open(g)} className="text-blue-700">
                                            Ubah
                                        </button>
                                    </td>
                                    <td className="p-3">
                                        {!g.is_system && (
                                            <button onClick={() => destroy(g)} className="text-xs text-red-600">
                                                Hapus
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {editing && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
                    <form onSubmit={submit} className="w-full max-w-md space-y-4 rounded-lg bg-white p-6">
                        <h2 className="text-lg font-semibold">{editing === 'new' ? 'Grup baru' : `Ubah ${editing.name}`}</h2>
                        {editing === 'new' && (
                            <Field label="Kode" error={form.errors.code} hint="Kosongkan untuk kode otomatis.">
                                <input className={inputClass} value={form.data.code ?? ''} onChange={(e) => form.setData('code', e.target.value)} />
                            </Field>
                        )}
                        <Field label="Nama grup" error={form.errors.name}>
                            <input className={inputClass} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </Field>
                        <div className="grid grid-cols-2 gap-4">
                            <Field label="Level harga" error={form.errors.price_level}>
                                <input
                                    type="number"
                                    min="1"
                                    max="5"
                                    className={inputClass}
                                    value={form.data.price_level}
                                    onChange={(e) => form.setData('price_level', e.target.value)}
                                />
                            </Field>
                            <Field label="Diskon default (%)" error={form.errors.discount_percent}>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    className={inputClass}
                                    value={form.data.discount_percent}
                                    onChange={(e) => form.setData('discount_percent', e.target.value)}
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
