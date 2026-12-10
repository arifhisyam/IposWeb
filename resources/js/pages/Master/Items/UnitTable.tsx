import { inputClass } from '@/components/Master/Field';

export type UnitRow = {
    unit_id: number | string;
    conversion_factor: number | string;
    barcode: string;
    sku: string;
    is_default_purchase: boolean;
    is_default_sale: boolean;
};

interface Props {
    rows: UnitRow[];
    units: { id: number; code: string; name: string }[];
    errors: Partial<Record<string, string>>;
    stockable: boolean;
    baseLocked: boolean;
    conversionLocked: boolean;
    savedUnitIds: number[];
    onChange: (rows: UnitRow[]) => void;
}

export const emptyUnitRow = (): UnitRow => ({
    unit_id: '',
    conversion_factor: '',
    barcode: '',
    sku: '',
    is_default_purchase: false,
    is_default_sale: false,
});

/** Baris pertama selalu satuan dasar (faktor 1). */
export default function UnitTable({ rows, units, errors, stockable, baseLocked, conversionLocked, savedUnitIds, onChange }: Props) {
    const visible = stockable ? rows : rows.slice(0, 1);
    const baseCode = units.find((u) => u.id === Number(rows[0]?.unit_id))?.code ?? 'satuan dasar';

    const update = (index: number, patch: Partial<UnitRow>) => onChange(rows.map((r, i) => (i === index ? { ...r, ...patch } : r)));
    // Default beli/jual hanya boleh satu baris.
    const setDefault = (index: number, key: 'is_default_purchase' | 'is_default_sale') =>
        onChange(rows.map((r, i) => ({ ...r, [key]: i === index })));
    const error = (index: number, key: string) => {
        const message = errors[`units.${index}.${key}`];

        return message ? <p className="mt-1 text-xs text-red-600">{message}</p> : null;
    };

    return (
        <section className="space-y-3 rounded-lg border bg-white p-4">
            <h2 className="font-semibold">Satuan & konversi</h2>
            {errors.units && <p className="text-sm text-red-600">{errors.units}</p>}
            {errors.base_unit_id && <p className="text-sm text-red-600">{errors.base_unit_id}</p>}
            {conversionLocked && <p className="text-xs text-amber-700">Item sudah punya mutasi: konversi yang tersimpan terkunci.</p>}

            <div className="overflow-x-auto">
                <table className="w-full min-w-[640px] text-sm">
                    <thead className="text-left text-xs text-gray-600">
                        <tr>
                            <th className="p-1">Satuan</th>
                            <th className="p-1">Isi ({baseCode})</th>
                            <th className="p-1">Barcode</th>
                            <th className="p-1">SKU</th>
                            <th className="p-1 text-center">Default beli</th>
                            <th className="p-1 text-center">Default jual</th>
                            <th className="p-1" />
                        </tr>
                    </thead>
                    <tbody>
                        {visible.map((row, i) => {
                            const isBase = i === 0;
                            const locked = !isBase && conversionLocked && savedUnitIds.includes(Number(row.unit_id));

                            return (
                                <tr key={i} className="align-top">
                                    <td className="p-1">
                                        <select
                                            aria-label={isBase ? 'Satuan dasar' : 'Satuan'}
                                            style={{ minWidth: 130 }}
                                            className={inputClass}
                                            value={row.unit_id}
                                            disabled={isBase ? baseLocked : locked}
                                            onChange={(e) => update(i, { unit_id: e.target.value })}
                                        >
                                            <option value="">Pilih</option>
                                            {units.map((u) => (
                                                <option key={u.id} value={u.id}>
                                                    {u.name}
                                                </option>
                                            ))}
                                        </select>
                                        {isBase && <p className="mt-1 text-xs text-gray-500">Satuan dasar</p>}
                                        {error(i, 'unit_id')}
                                    </td>
                                    <td className="p-1">
                                        <input
                                            aria-label="Faktor konversi"
                                            type="number"
                                            min="0.0001"
                                            step="0.0001"
                                            className={inputClass}
                                            value={isBase ? 1 : row.conversion_factor}
                                            disabled={isBase || locked}
                                            onChange={(e) => update(i, { conversion_factor: e.target.value })}
                                        />
                                        {error(i, 'conversion_factor')}
                                    </td>
                                    <td className="p-1">
                                        <input
                                            aria-label="Barcode"
                                            className={inputClass}
                                            value={row.barcode}
                                            onChange={(e) => update(i, { barcode: e.target.value })}
                                            // Pemindai barcode mengirim Enter; jangan sampai form tersimpan.
                                            onKeyDown={(e) => e.key === 'Enter' && e.preventDefault()}
                                        />
                                        {error(i, 'barcode')}
                                    </td>
                                    <td className="p-1">
                                        <input
                                            aria-label="SKU"
                                            className={inputClass}
                                            value={row.sku}
                                            onChange={(e) => update(i, { sku: e.target.value })}
                                        />
                                        {error(i, 'sku')}
                                    </td>
                                    <td className="p-1 pt-3 text-center">
                                        <input
                                            type="radio"
                                            aria-label="Default beli"
                                            checked={visible.length === 1 || row.is_default_purchase}
                                            onChange={() => setDefault(i, 'is_default_purchase')}
                                        />
                                    </td>
                                    <td className="p-1 pt-3 text-center">
                                        <input
                                            type="radio"
                                            aria-label="Default jual"
                                            checked={visible.length === 1 || row.is_default_sale}
                                            onChange={() => setDefault(i, 'is_default_sale')}
                                        />
                                    </td>
                                    <td className="p-1 pt-3">
                                        {!isBase && !locked && (
                                            <button
                                                type="button"
                                                onClick={() => onChange(rows.filter((_, x) => x !== i))}
                                                className="text-xs text-red-600"
                                            >
                                                Hapus
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {stockable ? (
                rows.length < 10 && (
                    <button type="button" onClick={() => onChange([...rows, emptyUnitRow()])} className="text-sm text-blue-700">
                        + Tambah satuan
                    </button>
                )
            ) : (
                <p className="text-xs text-gray-500">Jasa dan non inventory hanya memakai satuan dasar.</p>
            )}
        </section>
    );
}
