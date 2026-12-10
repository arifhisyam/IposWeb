import CustomerTabs from '@/components/Master/CustomerTabs';
import { AppLayout } from '@/layouts/app-layout';
import { rupiah } from '@/lib/format';
import { Link, router, usePage } from '@inertiajs/react';
import { useRef, useState, type ChangeEvent, type FormEvent } from 'react';

interface CustomerGroupOption {
    id: number;
    name: string;
    price_level: number;
    is_active: boolean;
}

interface CustomerRow {
    id: number;
    code: string;
    name: string;
    phone?: string | null;
    credit_limit: string | number;
    receivable_balance?: string | number | null;
    point_balance: string | number;
    is_general: boolean;
    is_active: boolean;
    group?: { name: string; price_level: number } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedCustomers {
    data: CustomerRow[];
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
}

interface CustomersIndexProps {
    customers: PaginatedCustomers;
    filters: {
        search?: string;
        group_id?: string | number;
        active?: string | number;
        has_receivable?: string | number;
        sort?: string;
        dir?: string;
    };
    groups: CustomerGroupOption[];
    total: number;
}

const pill = (on: unknown) =>
    `rounded-full border px-3 py-1 text-sm ${on ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-300 text-gray-600'}`;
const badge = [
    'bg-gray-100 text-gray-700',
    'bg-purple-100 text-purple-700',
    'bg-blue-100 text-blue-700',
    'bg-amber-100 text-amber-700',
    'bg-pink-100 text-pink-700',
];

export default function Index({ customers, filters, groups, total }: CustomersIndexProps) {
    const { errors, flash } = usePage<{ errors: Record<string, string>; flash?: { success?: string } }>().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [groupModal, setGroupModal] = useState(false);
    const [targetGroup, setTargetGroup] = useState('');
    const fileRef = useRef<HTMLInputElement>(null);
    const rows = customers.data;
    const selectable = rows.filter((r) => !r.is_general);

    const go = (extra: Record<string, unknown> = {}) => {
        setSelected([]);
        router.get(route('master-data.customers'), { ...filters, search, ...extra }, { preserveState: true, replace: true });
    };
    const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));
    const allChecked = selectable.length > 0 && selectable.every((r) => selected.includes(r.id));
    const sortBy = (col: string) => go({ sort: col, dir: filters.sort === col && filters.dir === 'asc' ? 'desc' : 'asc' });

    const bulkDeactivate = () =>
        confirm(`Nonaktifkan ${selected.length} pelanggan?`) &&
        router.post(route('master-data.customers.bulk-deactivate'), { ids: selected }, { onSuccess: () => setSelected([]) });

    const applyGroup = () =>
        router.post(
            route('master-data.customers.bulk-group'),
            { ids: selected, customer_group_id: targetGroup },
            {
                onSuccess: () => {
                    setSelected([]);
                    setGroupModal(false);
                },
            },
        );

    const destroy = (c: CustomerRow) => confirm(`Hapus ${c.name}?`) && router.delete(route('master-data.customers.destroy', c.id));
    const printList = () => window.open(route('master-data.customers.print', selected.length ? { ids: selected } : filters), '_blank');
    const importFile = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        router.post(route('master-data.customers.import'), { file }, { forceFormData: true, onFinish: () => (e.target.value = '') });
    };
    const label = (l: string) => l.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›');

    return (
        <AppLayout
            title="Pelanggan"
            pageTitle="Pelanggan & Grup"
            subtitle={`${total} pelanggan`}
            activeMenu="master-data"
            activeSubmenu="master-data.customers"
            actions={
                <div className="flex items-center gap-2">
                    <input ref={fileRef} type="file" accept=".xlsx,.xls,.csv" className="hidden" onChange={importFile} />
                    <a href={route('master-data.customers.import-template')} className="self-center text-xs text-blue-700 underline">
                        Unduh templat
                    </a>
                    <button onClick={() => fileRef.current?.click()} className="rounded-md border border-blue-700 px-4 py-2 text-sm text-blue-700">
                        Impor Excel
                    </button>
                    <Link href={route('master-data.customers.create')} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                        + Pelanggan baru
                    </Link>
                </div>
            }
        >
            <div className="space-y-4">
                <CustomerTabs active="customers" />

                {flash?.success && <div className="rounded bg-green-50 p-3 text-sm text-green-700">{flash.success}</div>}
                {errors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.base}</div>}
                {errors.import && <pre className="whitespace-pre-wrap rounded bg-red-50 p-3 text-sm text-red-700">{errors.import}</pre>}
                {errors.file && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.file}</div>}

                <div className="flex flex-wrap items-end gap-3 rounded-lg border bg-white p-4">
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
                    <div>
                        <span className="text-xs text-gray-500">Grup</span>
                        <select
                            value={filters.group_id ?? ''}
                            onChange={(e) => go({ group_id: e.target.value })}
                            className="mt-1 block rounded-md border border-gray-300 px-3 py-2 text-sm"
                        >
                            <option value="">Semua grup</option>
                            {groups.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {g.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <button onClick={() => go({ active: filters.active ? '' : 1 })} className={pill(filters.active)}>
                        Aktif
                    </button>
                    <button onClick={() => go({ has_receivable: filters.has_receivable ? '' : 1 })} className={pill(filters.has_receivable)}>
                        Ada piutang
                    </button>
                </div>

                {selected.length > 0 && (
                    <div className="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm">
                        <span className="font-medium text-blue-800">{selected.length} pelanggan dipilih</span>
                        <button onClick={() => setGroupModal(true)} className="rounded border border-blue-700 bg-white px-3 py-1 text-blue-700">
                            Ubah grup
                        </button>
                        <button onClick={bulkDeactivate} className="rounded border border-blue-700 bg-white px-3 py-1 text-blue-700">
                            Nonaktifkan
                        </button>
                        <button onClick={printList} className="rounded border border-blue-700 bg-white px-3 py-1 text-blue-700">
                            Cetak daftar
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
                                        onChange={() => setSelected(allChecked ? [] : selectable.map((r) => r.id))}
                                    />
                                </th>
                                <th className="cursor-pointer p-3" onClick={() => sortBy('code')}>
                                    Kode
                                </th>
                                <th className="cursor-pointer p-3" onClick={() => sortBy('name')}>
                                    Nama pelanggan
                                </th>
                                <th className="p-3">Grup</th>
                                <th className="p-3">Telepon</th>
                                <th className="cursor-pointer p-3 text-right" onClick={() => sortBy('credit_limit')}>
                                    Batas kredit
                                </th>
                                <th className="cursor-pointer p-3 text-right" onClick={() => sortBy('receivable_balance')}>
                                    Piutang
                                </th>
                                <th className="cursor-pointer p-3 text-right" onClick={() => sortBy('point_balance')}>
                                    Point
                                </th>
                                <th className="p-3">Status</th>
                                <th className="p-3" />
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((c) => (
                                <tr key={c.id} className={`border-t ${selected.includes(c.id) ? 'bg-blue-50' : ''}`}>
                                    <td className="p-3">
                                        <input
                                            type="checkbox"
                                            disabled={c.is_general}
                                            checked={selected.includes(c.id)}
                                            onChange={() => toggle(c.id)}
                                        />
                                    </td>
                                    <td className="p-3">{c.code}</td>
                                    <td className="p-3 font-medium">{c.name}</td>
                                    <td className="p-3">
                                        <span className={`rounded px-2 py-0.5 text-xs ${badge[(c.group?.price_level ?? 1) - 1] ?? badge[0]}`}>
                                            {c.group?.name}
                                        </span>
                                    </td>
                                    <td className="p-3">{c.phone ?? '—'}</td>
                                    <td className="p-3 text-right">{rupiah(c.credit_limit)}</td>
                                    <td className="p-3 text-right">{rupiah(c.receivable_balance)}</td>
                                    <td className="p-3 text-right">{c.is_general ? '—' : Number(c.point_balance).toLocaleString('id-ID')}</td>
                                    <td className="p-3">
                                        <span
                                            className={`rounded px-2 py-0.5 text-xs ${c.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'}`}
                                        >
                                            {c.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </td>
                                    <td className="p-3">
                                        {!c.is_general && (
                                            <Link href={route('master-data.customers.edit', c.id)} className="text-blue-700">
                                                Ubah
                                            </Link>
                                        )}
                                    </td>
                                    <td className="p-3">
                                        {!c.is_general && (
                                            <button onClick={() => destroy(c)} className="text-xs text-red-600">
                                                Hapus
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="flex items-center justify-between text-xs text-gray-500">
                    <span>
                        Menampilkan {customers.from ?? 0}-{customers.to ?? 0} dari {customers.total}
                    </span>
                    <div className="flex gap-1">
                        {customers.links.map((l, i) =>
                            l.url ? (
                                <Link
                                    key={i}
                                    href={l.url}
                                    preserveState
                                    className={`rounded border px-3 py-1 ${l.active ? 'bg-blue-700 text-white' : 'bg-white'}`}
                                >
                                    {label(l.label)}
                                </Link>
                            ) : (
                                <span key={i} className="rounded border px-3 py-1 opacity-40">
                                    {label(l.label)}
                                </span>
                            ),
                        )}
                    </div>
                </div>
            </div>

            {groupModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
                    <div className="w-full max-w-sm space-y-4 rounded-lg bg-white p-6">
                        <h2 className="text-lg font-semibold">Ubah grup {selected.length} pelanggan</h2>
                        <select
                            value={targetGroup}
                            onChange={(e) => setTargetGroup(e.target.value)}
                            className="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                        >
                            <option value="">Pilih grup tujuan</option>
                            {groups
                                .filter((g) => g.is_active)
                                .map((g) => (
                                    <option key={g.id} value={g.id}>
                                        {g.name}
                                    </option>
                                ))}
                        </select>
                        {errors.customer_group_id && <p className="text-xs text-red-600">{errors.customer_group_id}</p>}
                        <div className="flex justify-end gap-2">
                            <button onClick={() => setGroupModal(false)} className="rounded-md border px-4 py-2 text-sm">
                                Batal
                            </button>
                            <button
                                onClick={applyGroup}
                                disabled={!targetGroup}
                                className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white disabled:opacity-50"
                            >
                                Terapkan
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
