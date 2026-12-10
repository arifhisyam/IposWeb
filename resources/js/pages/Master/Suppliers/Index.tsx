import { AppLayout } from '@/layouts/app-layout';
import { rupiah } from '@/lib/format';
import { Link, router, usePage } from '@inertiajs/react';
import { useRef, useState, type ChangeEvent, type FormEvent } from 'react';

interface SupplierRow {
    id: number;
    code: string;
    name: string;
    contact_person?: string | null;
    phone?: string | null;
    city?: string | null;
    term_days: number;
    payable_balance?: string | number | null;
    is_active: boolean;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedSuppliers {
    data: SupplierRow[];
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
}

interface SuppliersIndexProps {
    suppliers: PaginatedSuppliers;
    filters: {
        search?: string;
        city?: string;
        active?: string | number;
        has_debt?: string | number;
        sort?: string;
        dir?: string;
    };
    cities: string[];
    total: number;
}

const pill = (on: unknown) =>
    `rounded-full border px-3 py-1 text-sm ${on ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-300 text-gray-600'}`;

export default function Index({ suppliers, filters, cities, total }: SuppliersIndexProps) {
    const { errors, flash } = usePage<{ errors: Record<string, string>; flash?: { success?: string } }>().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const fileRef = useRef<HTMLInputElement>(null);
    const rows = suppliers.data;

    const go = (extra: Record<string, unknown> = {}) => {
        setSelected([]);
        router.get(route('master-data.suppliers'), { ...filters, search, ...extra }, { preserveState: true, replace: true });
    };
    const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));
    const allChecked = rows.length > 0 && rows.every((r) => selected.includes(r.id));
    const sortBy = (col: string) => go({ sort: col, dir: filters.sort === col && filters.dir === 'asc' ? 'desc' : 'asc' });

    const bulkDeactivate = () =>
        confirm(`Nonaktifkan ${selected.length} supplier?`) &&
        router.post(route('master-data.suppliers.bulk-deactivate'), { ids: selected }, { onSuccess: () => setSelected([]) });

    const destroy = (s: SupplierRow) => confirm(`Hapus ${s.name}?`) && router.delete(route('master-data.suppliers.destroy', s.id));

    const printList = () =>
        window.open(route('master-data.suppliers.print', selected.length ? { ids: selected } : filters), '_blank');

    const importFile = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        router.post(route('master-data.suppliers.import'), { file }, { forceFormData: true, onFinish: () => (e.target.value = '') });
    };

    const label = (l: string) => l.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›');

    return (
        <AppLayout
            title="Supplier"
            pageTitle="Supplier"
            subtitle={`${total} supplier`}
            activeMenu="master-data"
            activeSubmenu="master-data.suppliers"
            actions={
                <div className="flex items-center gap-2">
                    <input ref={fileRef} type="file" accept=".xlsx,.xls,.csv" className="hidden" onChange={importFile} />
                    <a href={route('master-data.suppliers.import-template')} className="self-center text-xs text-blue-700 underline">
                        Unduh templat
                    </a>
                    <button onClick={() => fileRef.current?.click()} className="rounded-md border border-blue-700 px-4 py-2 text-sm text-blue-700">
                        Impor Excel
                    </button>
                    <Link href={route('master-data.suppliers.create')} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                        + Supplier baru
                    </Link>
                </div>
            }
        >
            <div className="space-y-4">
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
                        <span className="text-xs text-gray-500">Kota</span>
                        <select
                            value={filters.city ?? ''}
                            onChange={(e) => go({ city: e.target.value })}
                            className="mt-1 block rounded-md border border-gray-300 px-3 py-2 text-sm"
                        >
                            <option value="">Semua kota</option>
                            {cities.map((c) => (
                                <option key={c} value={c}>
                                    {c}
                                </option>
                            ))}
                        </select>
                    </div>
                    <button onClick={() => go({ active: filters.active ? '' : 1 })} className={pill(filters.active)}>
                        Aktif
                    </button>
                    <button onClick={() => go({ has_debt: filters.has_debt ? '' : 1 })} className={pill(filters.has_debt)}>
                        Ada hutang
                    </button>
                </div>

                {selected.length > 0 && (
                    <div className="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm">
                        <span className="font-medium text-blue-800">{selected.length} supplier dipilih</span>
                        <button onClick={printList} className="rounded border border-blue-700 bg-white px-3 py-1 text-blue-700">
                            Cetak daftar
                        </button>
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
                                        onChange={() => setSelected(allChecked ? [] : rows.map((r) => r.id))}
                                    />
                                </th>
                                <th className="cursor-pointer p-3" onClick={() => sortBy('code')}>
                                    Kode
                                </th>
                                <th className="cursor-pointer p-3" onClick={() => sortBy('name')}>
                                    Nama supplier
                                </th>
                                <th className="p-3">Kontak</th>
                                <th className="p-3">Telepon</th>
                                <th className="cursor-pointer p-3" onClick={() => sortBy('city')}>
                                    Kota
                                </th>
                                <th className="p-3">Lama tempo</th>
                                <th className="cursor-pointer p-3 text-right" onClick={() => sortBy('payable_balance')}>
                                    Hutang berjalan
                                </th>
                                <th className="p-3">Status</th>
                                <th className="p-3" />
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((s) => (
                                <tr key={s.id} className={`border-t ${selected.includes(s.id) ? 'bg-blue-50' : ''}`}>
                                    <td className="p-3">
                                        <input type="checkbox" checked={selected.includes(s.id)} onChange={() => toggle(s.id)} />
                                    </td>
                                    <td className="p-3">{s.code}</td>
                                    <td className="p-3 font-medium">{s.name}</td>
                                    <td className="p-3">{s.contact_person}</td>
                                    <td className="p-3">{s.phone}</td>
                                    <td className="p-3">{s.city}</td>
                                    <td className="p-3">{s.term_days} hari</td>
                                    <td className="p-3 text-right">{rupiah(s.payable_balance)}</td>
                                    <td className="p-3">
                                        <span
                                            className={`rounded px-2 py-0.5 text-xs ${s.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'}`}
                                        >
                                            {s.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </td>
                                    <td className="p-3">
                                        <Link href={route('master-data.suppliers.edit', s.id)} className="text-blue-700">
                                            Ubah
                                        </Link>
                                    </td>
                                    <td className="p-3">
                                        <button onClick={() => destroy(s)} className="text-xs text-red-600">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {rows.length === 0 && (
                                <tr>
                                    <td colSpan={11} className="p-6 text-center text-gray-500">
                                        Belum ada supplier.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex items-center justify-between text-xs text-gray-500">
                    <span>
                        Menampilkan {suppliers.from ?? 0}-{suppliers.to ?? 0} dari {suppliers.total}
                    </span>
                    <div className="flex gap-1">
                        {suppliers.links.map((l, i) =>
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
        </AppLayout>
    );
}
