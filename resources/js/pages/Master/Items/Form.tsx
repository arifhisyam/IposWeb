import Field, { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import DiscountPanel from './DiscountPanel';
import ImagePanel, { type ItemImageData } from './ImagePanel';
import PricePanel, { type PriceUnit } from './PricePanel';
import { flattenPricing, toPricingState, type PriceLevel, type PriceMode, type PriceRow } from './pricing';
import { ITEM_TYPES, type ItemType } from './types';
import UnitTable, { emptyUnitRow, type UnitRow } from './UnitTable';

interface Item {
    id: number;
    code: string;
    name: string;
    item_type: ItemType;
    assembly_mode: 'stock' | 'on_sale' | null;
    category_id: number | null;
    default_supplier_id: number | null;
    brand: string | null;
    rack_location: string | null;
    min_stock: string;
    max_stock: string;
    uses_serial: boolean;
    allow_negative_stock: boolean;
    is_for_sale: boolean;
    is_for_purchase: boolean;
    notes: string | null;
    is_active: boolean;
    price_mode: PriceMode;
    prices: PriceRow[];
    discount_chain: string | null;
    units: (Omit<UnitRow, 'barcode' | 'sku'> & { unit_id: number; barcode: string | null; sku: string | null })[];
    images: ItemImageData[];
}

interface Props {
    item: Item | null;
    locks: { used: boolean; conversion: boolean };
    units: { id: number; code: string; name: string }[];
    categories: { id: number; name: string }[];
    suppliers: { id: number; name: string }[];
    maxImages: number;
    priceLevels: PriceLevel[];
}

export default function Form({ item, locks, units, categories, suppliers, maxImages, priceLevels }: Props) {
    const editing = item !== null;
    const { data, setData, post, put, transform, processing, errors } = useForm({
        code: '',
        name: item?.name ?? '',
        item_type: (item?.item_type ?? 'goods') as ItemType,
        assembly_mode: item?.assembly_mode ?? 'stock',
        category_id: String(item?.category_id ?? ''),
        default_supplier_id: String(item?.default_supplier_id ?? ''),
        brand: item?.brand ?? '',
        rack_location: item?.rack_location ?? '',
        min_stock: String(Number(item?.min_stock ?? 0)),
        max_stock: String(Number(item?.max_stock ?? 0)),
        uses_serial: item?.uses_serial ?? false,
        allow_negative_stock: item?.allow_negative_stock ?? false,
        is_for_sale: item?.is_for_sale ?? true,
        is_for_purchase: item?.is_for_purchase ?? true,
        notes: item?.notes ?? '',
        is_active: item?.is_active ?? true,
        price_mode: (item?.price_mode ?? 'single') as PriceMode,
        pricing: toPricingState(item?.price_mode ?? 'single', item?.prices ?? []),
        discount_chain: item?.discount_chain ?? '',
        units: item
            ? item.units.map(
                  (u): UnitRow => ({
                      ...u,
                      conversion_factor: String(Number(u.conversion_factor)),
                      barcode: u.barcode ?? '',
                      sku: u.sku ?? '',
                  }),
              )
            : [{ ...emptyUnitRow(), conversion_factor: 1, is_default_purchase: true, is_default_sale: true }],
    });
    // Kunci error bisa bertingkat (units.0.barcode) atau milik server (base).
    const allErrors = errors as Partial<Record<string, string>>;
    const stockable = data.item_type === 'goods' || data.item_type === 'assembly';

    // Satuan yang bisa diberi harga: baris satuan yang sudah dipilih, satuan dasar di urutan pertama.
    const priceUnits: PriceUnit[] = [];
    (stockable ? data.units : data.units.slice(0, 1)).forEach((u, i) => {
        const id = Number(u.unit_id);
        if (id > 0 && !priceUnits.some((p) => p.unit_id === id)) {
            priceUnits.push({
                unit_id: id,
                code: units.find((x) => x.id === id)?.code ?? '?',
                factor: i === 0 ? '1' : String(u.conversion_factor || 0),
            });
        }
    });
    const allLevels = priceLevels.map((l) => l.level);
    const priceUnitIds = priceUnits.map((u) => u.unit_id);
    const priceRows = flattenPricing(data.price_mode, data.pricing, priceUnitIds, allLevels);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        transform(({ code, pricing, ...rest }) => ({
            ...rest,
            ...(editing ? {} : { code }),
            // Hanya baris milik mode aktif yang dikirim; server mengganti semua harga item.
            prices: flattenPricing(rest.price_mode, pricing, priceUnitIds, allLevels),
            discount_chain: rest.discount_chain.trim() === '' ? null : rest.discount_chain.trim(),
            assembly_mode: rest.item_type === 'assembly' ? rest.assembly_mode : null,
            uses_serial: rest.item_type === 'goods' && rest.uses_serial,
            base_unit_id: rest.units[0]?.unit_id,
            units: (stockable ? rest.units : rest.units.slice(0, 1)).map((u, i) => ({
                ...u,
                conversion_factor: i === 0 ? 1 : u.conversion_factor,
                // Bila hanya satu baris, dia otomatis jadi default.
                ...(stockable ? {} : { is_default_purchase: true, is_default_sale: true }),
            })),
        }));

        if (item) {
            put(route('master-data.items.update', item.id), { preserveScroll: true });
        } else {
            post(route('master-data.items.store'), { preserveScroll: true });
        }
    };

    const check = (key: 'is_for_sale' | 'is_for_purchase' | 'allow_negative_stock' | 'is_active', label: string) => (
        <label className="flex items-center gap-2 text-sm">
            <input type="checkbox" checked={data[key]} onChange={(e) => setData(key, e.target.checked)} />
            {label}
        </label>
    );
    const text = (key: 'name' | 'brand' | 'rack_location', label: string, max: number) => (
        <Field label={label} error={errors[key]}>
            <input className={inputClass} maxLength={max} value={data[key]} onChange={(e) => setData(key, e.target.value)} />
        </Field>
    );

    return (
        <AppLayout
            title={editing ? 'Ubah item' : 'Item baru'}
            pageTitle={item ? `Ubah ${item.code}` : 'Item baru'}
            activeMenu="master-data"
            activeSubmenu="master-data.items"
        >
            <div className="space-y-4">
                {allErrors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{allErrors.base}</div>}

                <div role="tablist" aria-label="Tipe item" className="flex flex-wrap gap-1 border-b">
                    {(Object.keys(ITEM_TYPES) as ItemType[]).map((type) => (
                        <button
                            key={type}
                            type="button"
                            role="tab"
                            aria-selected={data.item_type === type}
                            disabled={locks.used && data.item_type !== type}
                            onClick={() => setData('item_type', type)}
                            className={`border-b-2 px-4 py-2 text-sm disabled:opacity-40 ${data.item_type === type ? 'border-blue-700 font-semibold text-blue-700' : 'border-transparent text-gray-600'}`}
                        >
                            {ITEM_TYPES[type].label}
                        </button>
                    ))}
                </div>
                {errors.item_type && <p className="text-sm text-red-600">{errors.item_type}</p>}

                <div className="grid items-start gap-4 lg:grid-cols-[1fr_320px]">
                    <form id="item-form" onSubmit={submit} className="min-w-0 space-y-4">
                        <section className="space-y-4 rounded-lg border bg-white p-4">
                            <h2 className="font-semibold">Informasi</h2>
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field label="Kode" error={errors.code} hint={editing ? 'Kode tidak bisa diubah.' : 'Kosongkan untuk kode otomatis.'}>
                                    <input
                                        className={inputClass}
                                        maxLength={50}
                                        disabled={editing}
                                        value={item ? item.code : data.code}
                                        onChange={(e) => setData('code', e.target.value)}
                                    />
                                </Field>
                                {text('name', 'Nama item', 200)}
                                <Field label="Jenis" error={errors.category_id}>
                                    <select className={inputClass} value={data.category_id} onChange={(e) => setData('category_id', e.target.value)}>
                                        <option value="">Tanpa jenis</option>
                                        {categories.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                {text('brand', 'Merek', 100)}
                                <Field label="Supplier utama" error={errors.default_supplier_id}>
                                    <select
                                        className={inputClass}
                                        value={data.default_supplier_id}
                                        onChange={(e) => setData('default_supplier_id', e.target.value)}
                                    >
                                        <option value="">Tidak ada</option>
                                        {suppliers.map((s) => (
                                            <option key={s.id} value={s.id}>
                                                {s.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                {text('rack_location', 'Lokasi rak', 60)}
                                {stockable &&
                                    (['min_stock', 'max_stock'] as const).map((key) => (
                                        <Field key={key} label={key === 'min_stock' ? 'Stok minimum' : 'Stok maksimum'} error={errors[key]}>
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.0001"
                                                className={inputClass}
                                                value={data[key]}
                                                onChange={(e) => setData(key, e.target.value)}
                                            />
                                        </Field>
                                    ))}
                                {data.item_type === 'assembly' && (
                                    <Field label="Mode rakitan" error={errors.assembly_mode}>
                                        <select
                                            className={inputClass}
                                            value={data.assembly_mode}
                                            onChange={(e) => setData('assembly_mode', e.target.value as 'stock' | 'on_sale')}
                                        >
                                            <option value="stock">Dirakit menjadi stok</option>
                                            <option value="on_sale">Dirakit saat dijual</option>
                                        </select>
                                    </Field>
                                )}
                            </div>
                            <Field label="Catatan" error={errors.notes}>
                                <textarea
                                    className={inputClass}
                                    rows={3}
                                    maxLength={2000}
                                    value={data.notes}
                                    onChange={(e) => setData('notes', e.target.value)}
                                />
                            </Field>
                            <div className="flex flex-wrap gap-4">
                                {check('is_for_sale', 'Dijual')}
                                {check('is_for_purchase', 'Dibeli')}
                                {stockable && check('allow_negative_stock', 'Boleh stok minus')}
                                {check('is_active', 'Aktif')}
                            </div>
                        </section>

                        <UnitTable
                            rows={data.units}
                            units={units}
                            errors={allErrors}
                            stockable={stockable}
                            baseLocked={editing && (locks.used || item.units.length > 1)}
                            conversionLocked={locks.conversion}
                            savedUnitIds={item?.units.map((u) => u.unit_id) ?? []}
                            onChange={(rows) => setData('units', rows)}
                        />

                        <DiscountPanel value={data.discount_chain} error={errors.discount_chain} onChange={(value) => setData('discount_chain', value)} />

                        <PricePanel
                            mode={data.price_mode}
                            state={data.pricing}
                            units={priceUnits}
                            levels={priceLevels}
                            rows={priceRows}
                            errors={allErrors}
                            onModeChange={(mode) => setData('price_mode', mode)}
                            onChange={(pricing) => setData('pricing', pricing)}
                        />

                        {data.item_type === 'goods' && (
                            <section className="rounded-lg border bg-white p-4">
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-1"
                                        checked={data.uses_serial}
                                        disabled={locks.used}
                                        onChange={(e) => setData('uses_serial', e.target.checked)}
                                    />
                                    <span>
                                        <span className="font-medium">Pakai nomor serial</span>
                                        <span className="block text-xs text-gray-500">
                                            Nomor serial dicatat per unit saat transaksi.
                                            {locks.used && ' Terkunci karena item sudah dipakai.'}
                                        </span>
                                    </span>
                                </label>
                                {errors.uses_serial && <p className="mt-1 text-xs text-red-600">{errors.uses_serial}</p>}
                            </section>
                        )}
                    </form>

                    <ImagePanel itemId={item?.id ?? null} images={item?.images ?? []} max={maxImages} />
                </div>

                <div className="flex gap-2">
                    <button
                        form="item-form"
                        disabled={processing}
                        className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white disabled:opacity-50"
                    >
                        Simpan
                    </button>
                    <Link href={route('master-data.items')} className="rounded-md border px-4 py-2 text-sm">
                        Batal
                    </Link>
                </div>
            </div>
        </AppLayout>
    );
}