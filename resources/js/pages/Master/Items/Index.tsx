import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { formatNumber, rupiah } from '@/lib/format';
import { usePermission } from '@/lib/permissions';
import { Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { ITEM_TYPES, type ItemType } from './types';

interface ItemRow {
    id: number;
    code: string;
    name: string;
    item_type: ItemType;
    category: string | null;
    unit: string | null;
    barcode: string | null;
    stock_qty: string | null;
    min_stock: string;
    avg_cost?: string;
    is_active: boolean;
    thumbnail_url: string | null;
}

interface Props {
    items: {
        data: ItemRow[];
        from: number | null;
        to: number | null;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: Partial<Record<'search' | 'type' | 'category_id' | 'status' | 'low_stock' | 'sort' | 'dir', string>>;
    categories: { id: number; name: string }[];
    total: number;
}

type Pending = { kind: 'bulk' } | { kind: 'delete'; item: ItemRow } | null;

export default function Index({ items, filters, categories, total }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const { can, canViewCost } = usePermission();
    const canEdit = can('master-data.items.edit');
    const showCost = canViewCost();
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [pending, setPending] = useState<Pending>(null);
    const rows = items.data;
    const allChecked = rows.length > 0 && rows.every((r) => selected.includes(r.id));

    const go = (extra: Record<string, string> = {}) => {
        setSelected([]);
        router.get(route('master-data.items'), { ...filters, search, ...extra }, { preserveState: true, replace: true });
    };
    const reset = () => {
        setSearch('');
        setSelected([]);
        router.get(route('master-data.items'));
    };
    const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));
    const sortBy = (col: string) => go({ sort: col, dir: (filters.sort ?? 'code') === col && filters.dir !== 'desc' ? 'desc' : 'asc' });
    const arrow = (col: string) => ((filters.sort ?? 'code') === col ? (filters.dir === 'desc' ? ' ↓' : ' ↑') : '');

    const confirmPending = () => {
        if (pending?.kind === 'bulk') {
            router.post(route('master-data.items.bulk-deactivate'), { ids: selected }, { onSuccess: () => setSelected([]) });
        } else if (pending?.kind === 'delete') {
            router.delete(route('master-data.items.destroy', pending.item.id));
        }
        setPending(null);
    };

    return (
        <AppLayout
            title="Item"
            pageTitle="Item"
            subtitle={`${total} item`}
            activeMenu="master-data"
            activeSubmenu="master-data.items"
            actions={
                can('master-data.items.create') || can('master-data.items.bulk-price') ? (
                    <div className="flex gap-2">
                        {can('master-data.items.bulk-price') && (
                            <Link
                                href={route('master-data.items.bulk-price')}
                                className="rounded-md border border-blue-700 bg-white px-4 py-2 text-sm text-blue-700"
                            >
                                Ubah harga massal
                            </Link>
                        )}
                        {can('master-data.items.create') && (
                            <Link href={route('master-data.items.create')} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                                + Item baru
                            </Link>
                        )}
                    </div>
                ) : undefined
            }
        >
            <div className="space-y-4">
                {errors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.base}</div>}
                {errors.ids && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.ids}</div>}

                <div className="flex flex-wrap items-end gap-3 rounded-lg border bg-white p-4">
                    <form
                        className="min-w-56 flex-1"
                        onSubmit={(e: FormEvent) => {
                            e.preventDefault();
                            go();
                        }}
                    >
                        <span className="text-xs text-gray-500">Cari</span>
                        <input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Kode, nama, atau barcode (Enter)"
                            className={inputClass}
                        />
                    </form>
                    <label>
                        <span className="block text-xs text-gray-500">Tipe</span>
                        <select value={filters.type ?? ''} onChange={(e) => go({ type: e.target.value })} className={inputClass}>
                            <option value="">Semua tipe</option>
                            {Object.entries(ITEM_TYPES).map(([value, t]) => (
                                <option key={value} value={value}>
                                    {t.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        <span className="block text-xs text-gray-500">Jenis</span>
                        <select value={filters.category_id ?? ''} onChange={(e) => go({ category_id: e.target.value })} className={inputClass}>
                            <option value="">Semua jenis</option>
                            {categories.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        <span className="block text-xs text-gray-500">Status</span>
                        <select value={filters.status ?? ''} onChange={(e) => go({ status: e.target.value })} className={inputClass}>
                            <option value="">Semua</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </label>
                    <label className="flex items-center gap-2 py-2 text-sm">
                        <input type="checkbox" checked={!!filters.low_stock} onChange={(e) => go({ low_stock: e.target.checked ? '1' : '' })} />
                        Stok di bawah minimum
                    </label>
                    <button type="button" onClick={reset} className="py-2 text-sm text-blue-700 underline">
                        Reset
                    </button>
                </div>

                {canEdit && selected.length > 0 && (
                    <div className="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm">
                        <span className="font-medium text-blue-800">{selected.length} item dipilih</span>
                        <button
                            onClick={() => setPending({ kind: 'bulk' })}
                            className="rounded border border-blue-700 bg-white px-3 py-1 text-blue-700"
                        >
                            Nonaktifkan
                        </button>
                    </div>
                )}

                <div className="overflow-x-auto rounded-lg border bg-white">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-xs text-gray-600">
                            <tr>
                                {canEdit && (
                                    <th className="p-3">
                                        <input
                                            type="checkbox"
                                            aria-label="Pilih semua"
                                            checked={allChecked}
                                            onChange={() => setSelected(allChecked ? [] : rows.map((r) => r.id))}
                                        />
                                    </th>
                                )}
                                <th className="cursor-pointer p-3" onClick={() => sortBy('code')}>
                                    Kode{arrow('code')}
                                </th>
                                <th className="cursor-pointer p-3" onClick={() => sortBy('name')}>
                                    Nama item{arrow('name')}
                                </th>
                                <th className="p-3">Tipe</th>
                                <th className="p-3">Jenis</th>
                                <th className="p-3">Satuan</th>
                                <th className="p-3">Barcode</th>
                                <th className="p-3 text-right">Stok</th>
                                {showCost && <th className="p-3 text-right">HPP rata-rata</th>}
                                <th className="p-3">Status</th>
                                {canEdit && <th className="p-3">Aksi</th>}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((r) => (
                                <tr key={r.id} className={`border-t ${selected.includes(r.id) ? 'bg-blue-50' : ''}`}>
                                    {canEdit && (
                                        <td className="p-3">
                                            <input
                                                type="checkbox"
                                                aria-label={`Pilih ${r.code}`}
                                                checked={selected.includes(r.id)}
                                                onChange={() => toggle(r.id)}
                                            />
                                        </td>
                                    )}
                                    <td className="p-3 whitespace-nowrap">{r.code}</td>
                                    <td className="p-3">
                                        <div className="flex items-center gap-2">
                                            {r.thumbnail_url ? (
                                                <img src={r.thumbnail_url} alt="" className="h-9 w-9 rounded object-cover" />
                                            ) : (
                                                <span className="h-9 w-9 shrink-0 rounded bg-gray-100" />
                                            )}
                                            <span className="font-medium">{r.name}</span>
                                        </div>
                                    </td>
                                    <td className="p-3">
                                        <span className={`rounded px-2 py-0.5 text-xs whitespace-nowrap ${ITEM_TYPES[r.item_type].badge}`}>
                                            {ITEM_TYPES[r.item_type].label}
                                        </span>
                                    </td>
                                    <td className="p-3">{r.category ?? '—'}</td>
                                    <td className="p-3">{r.unit}</td>
                                    <td className="p-3">{r.barcode ?? '—'}</td>
                                    <td
                                        className={`p-3 text-right ${r.stock_qty !== null && Number(r.min_stock) > 0 && Number(r.stock_qty) < Number(r.min_stock) ? 'font-semibold text-red-600' : ''}`}
                                    >
                                        {r.stock_qty === null ? '—' : formatNumber(r.stock_qty)}
                                    </td>
                                    {showCost && <td className="p-3 text-right">{rupiah(r.avg_cost, true)}</td>}
                                    <td className="p-3">
                                        <span
                                            className={`rounded px-2 py-0.5 text-xs ${r.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'}`}
                                        >
                                            {r.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </td>
                                    {canEdit && (
                                        <td className="p-3 whitespace-nowrap">
                                            <Link href={route('master-data.items.edit', r.id)} className="mr-3 text-blue-700">
                                                Ubah
                                            </Link>
                                            <button onClick={() => setPending({ kind: 'delete', item: r })} className="text-xs text-red-600">
                                                Hapus
                                            </button>
                                        </td>
                                    )}
                                </tr>
                            ))}
                            {rows.length === 0 && (
                                <tr>
                                    <td colSpan={11} className="p-6 text-center text-gray-500">
                                        Tidak ada item.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                    <span>
                        Menampilkan {items.from ?? 0}-{items.to ?? 0} dari {items.total}
                    </span>
                    <div className="flex flex-wrap gap-1">
                        {items.links.map((l, i) => {
                            const label = l.label.includes('Previous') ? '‹' : l.label.includes('Next') ? '›' : l.label;

                            return l.url ? (
                                <Link
                                    key={i}
                                    href={l.url}
                                    preserveState
                                    onClick={() => setSelected([])}
                                    className={`rounded border px-3 py-1 ${l.active ? 'bg-blue-700 text-white' : 'bg-white'}`}
                                >
                                    {label}
                                </Link>
                            ) : (
                                <span key={i} className="rounded border px-3 py-1 opacity-40">
                                    {label}
                                </span>
                            );
                        })}
                    </div>
                </div>
            </div>

            <ConfirmDialog
                open={pending !== null}
                title={pending?.kind === 'delete' ? 'Hapus item' : 'Nonaktifkan item'}
                description={
                    pending?.kind === 'delete'
                        ? `Hapus ${pending.item.name}? Item yang sudah dipakai tidak bisa dihapus.`
                        : `Nonaktifkan ${selected.length} item?`
                }
                confirmLabel={pending?.kind === 'delete' ? 'Hapus' : 'Nonaktifkan'}
                variant="danger"
                onConfirm={confirmPending}
                onCancel={() => setPending(null)}
            />
        </AppLayout>
    );
}
