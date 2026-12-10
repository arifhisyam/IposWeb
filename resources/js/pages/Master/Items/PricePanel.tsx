import { inputClass } from '@/components/Master/Field';
import { formatCurrency, formatNumber } from '@/lib/format';
import { useState } from 'react';
import { emptyTier, levelKey, PRICE_MODES, tierMax, type PriceLevel, type PriceMode, type PriceRow, type PricingState, type TierRow } from './pricing';

export interface PriceUnit {
    unit_id: number;
    code: string;
    factor: string;
}

interface Props {
    mode: PriceMode;
    state: PricingState;
    units: PriceUnit[];
    levels: PriceLevel[];
    /** Baris yang akan dikirim, untuk menerjemahkan error prices.N.* menjadi teks yang jelas. */
    rows: PriceRow[];
    errors: Partial<Record<string, string>>;
    onModeChange: (mode: PriceMode) => void;
    onChange: (state: PricingState) => void;
}

const MAX_TIERS = 20;
const priceInput = `${inputClass} text-right`;

/** Hanya untuk tampilan; harga resmi dihitung PriceService di server. */
const times = (price: string, factor: string) => {
    const value = Number(price) * Number(factor);

    return Number.isFinite(value) && price.trim() !== '' ? formatCurrency(Math.round(value * 100) / 100) : '';
};

export default function PricePanel({ mode, state, units, levels, rows, errors, onModeChange, onChange }: Props) {
    const [showAllLevels, setShowAllLevels] = useState(false);
    const base = units[0];
    const unitCode = (unitId: number | string) => units.find((u) => u.unit_id === Number(unitId))?.code ?? '?';

    const usedLevels = new Set<number>([1]);
    Object.entries(state.levels).forEach(([key, value]) => value.trim() !== '' && usedLevels.add(Number(key.split(':')[1])));
    state.tiers.forEach((tier) => Object.entries(tier.prices).forEach(([level, value]) => value.trim() !== '' && usedLevels.add(Number(level))));
    const shownLevels = levels.filter((l) => showAllLevels || l.has_group || usedLevels.has(l.level));

    const setTier = (index: number, patch: Partial<TierRow>) => onChange({ ...state, tiers: state.tiers.map((t, i) => (i === index ? { ...t, ...patch } : t)) });

    const rowErrors = Object.entries(errors)
        .filter(([key]) => key.startsWith('prices.'))
        .map(([key, message]) => {
            const row = rows[Number(key.split('.')[1])];
            const where = row
                ? [unitCode(row.unit_id), row.price_level ? (levels.find((l) => l.level === row.price_level)?.label ?? `Level ${row.price_level}`) : null, mode === 'qty_tier' ? `qty min ${row.min_qty}` : null]
                      .filter(Boolean)
                      .join(' · ')
                : key;

            return `${where}: ${message}`;
        });

    const levelHeader = shownLevels.map((l) => (
        <th key={l.level} className="p-1 text-right">
            {l.label}
        </th>
    ));

    return (
        <section className="space-y-3 rounded-lg border bg-white p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="font-semibold">Harga jual</h2>
                {(mode === 'qty_tier' || mode === 'customer_level') && (
                    <label className="flex items-center gap-2 text-xs text-gray-600">
                        <input type="checkbox" checked={showAllLevels} onChange={(e) => setShowAllLevels(e.target.checked)} />
                        Tampilkan semua level (1-5)
                    </label>
                )}
            </div>

            <div role="tablist" aria-label="Mode harga" className="flex flex-wrap gap-1">
                {PRICE_MODES.map((m) => (
                    <button
                        key={m.value}
                        type="button"
                        role="tab"
                        aria-selected={mode === m.value}
                        onClick={() => onModeChange(m.value)}
                        className={`rounded-md border px-3 py-1.5 text-sm ${mode === m.value ? 'border-blue-300 bg-blue-50 font-semibold text-blue-700' : 'text-gray-700'}`}
                    >
                        {m.label}
                    </button>
                ))}
            </div>
            <p className="text-xs text-gray-500">{PRICE_MODES.find((m) => m.value === mode)?.hint}</p>

            {errors.price_mode && <p className="text-sm text-red-600">{errors.price_mode}</p>}
            {errors.prices && <p className="text-sm text-red-600">{errors.prices}</p>}
            {rowErrors.length > 0 && (
                <ul className="list-disc rounded bg-red-50 p-3 pl-6 text-xs text-red-700">
                    {rowErrors.map((message) => (
                        <li key={message}>{message}</li>
                    ))}
                </ul>
            )}

            {!base ? (
                <p className="text-sm text-gray-500">Pilih satuan dasar dulu.</p>
            ) : (
                <div className="overflow-x-auto">
                    {mode === 'single' && (
                        <table className="w-full min-w-[420px] text-sm">
                            <thead className="text-left text-xs text-gray-600">
                                <tr>
                                    <th className="p-1">Satuan</th>
                                    <th className="p-1">Isi</th>
                                    <th className="p-1 text-right">Harga jual</th>
                                </tr>
                            </thead>
                            <tbody>
                                {units.map((u, i) => (
                                    <tr key={u.unit_id} className="border-t">
                                        <td className="p-1">{u.code}</td>
                                        <td className="p-1">{i === 0 ? '—' : `${formatNumber(u.factor)} ${base.code}`}</td>
                                        <td className="p-1 text-right">
                                            {i === 0 ? (
                                                <input
                                                    aria-label={`Harga jual ${u.code}`}
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    className={priceInput}
                                                    value={state.single}
                                                    onChange={(e) => onChange({ ...state, single: e.target.value })}
                                                />
                                            ) : (
                                                <span className="text-gray-600">{times(state.single, u.factor)}</span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}

                    {mode === 'unit' && (
                        <table className="w-full min-w-[420px] text-sm">
                            <thead className="text-left text-xs text-gray-600">
                                <tr>
                                    <th className="p-1">Satuan</th>
                                    <th className="p-1">Isi</th>
                                    <th className="p-1 text-right">Harga jual</th>
                                </tr>
                            </thead>
                            <tbody>
                                {units.map((u, i) => (
                                    <tr key={u.unit_id} className="border-t">
                                        <td className="p-1">{u.code}</td>
                                        <td className="p-1">{i === 0 ? '—' : `${formatNumber(u.factor)} ${base.code}`}</td>
                                        <td className="p-1">
                                            <input
                                                aria-label={`Harga jual ${u.code}`}
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                className={priceInput}
                                                // Kosong: server memakai harga dasar x isi.
                                                placeholder={i === 0 ? '' : times(state.units[String(base.unit_id)] ?? '', u.factor)}
                                                value={state.units[String(u.unit_id)] ?? ''}
                                                onChange={(e) => onChange({ ...state, units: { ...state.units, [String(u.unit_id)]: e.target.value } })}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}

                    {mode === 'customer_level' && (
                        <table className="w-full min-w-[560px] text-sm">
                            <thead className="text-left text-xs text-gray-600">
                                <tr>
                                    <th className="p-1">Satuan</th>
                                    {levelHeader}
                                </tr>
                            </thead>
                            <tbody>
                                {units.map((u) => (
                                    <tr key={u.unit_id} className="border-t">
                                        <td className="p-1">{u.code}</td>
                                        {shownLevels.map((l) => (
                                            <td key={l.level} className="p-1">
                                                <input
                                                    aria-label={`Harga ${u.code} ${l.label}`}
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    className={priceInput}
                                                    value={state.levels[levelKey(u.unit_id, l.level)] ?? ''}
                                                    onChange={(e) =>
                                                        onChange({ ...state, levels: { ...state.levels, [levelKey(u.unit_id, l.level)]: e.target.value } })
                                                    }
                                                />
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}

                    {mode === 'qty_tier' && (
                        <table className="w-full min-w-[720px] text-sm">
                            <thead className="text-left text-xs text-gray-600">
                                <tr>
                                    <th className="p-1">Satuan</th>
                                    <th className="p-1 text-right">Qty min</th>
                                    <th className="p-1 text-right">Qty maks</th>
                                    {levelHeader}
                                    <th className="p-1" />
                                </tr>
                            </thead>
                            <tbody>
                                {state.tiers.map((tier, i) => (
                                    <tr key={i} className="border-t">
                                        <td className="p-1">
                                            <select
                                                aria-label="Satuan rentang"
                                                className={inputClass}
                                                value={tier.unit_id}
                                                onChange={(e) => setTier(i, { unit_id: e.target.value })}
                                            >
                                                <option value="">Pilih</option>
                                                {units.map((u) => (
                                                    <option key={u.unit_id} value={u.unit_id}>
                                                        {u.code}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="p-1">
                                            <input
                                                aria-label="Qty min"
                                                type="number"
                                                min="0.0001"
                                                step="0.0001"
                                                className={priceInput}
                                                value={tier.min_qty}
                                                onChange={(e) => setTier(i, { min_qty: e.target.value })}
                                            />
                                        </td>
                                        <td className="p-1 text-right text-gray-600">{tierMax(state.tiers, i)}</td>
                                        {shownLevels.map((l) => (
                                            <td key={l.level} className="p-1">
                                                <input
                                                    aria-label={`Harga ${l.label}`}
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    className={priceInput}
                                                    value={tier.prices[l.level] ?? ''}
                                                    onChange={(e) => setTier(i, { prices: { ...tier.prices, [l.level]: e.target.value } })}
                                                />
                                            </td>
                                        ))}
                                        <td className="p-1">
                                            <button
                                                type="button"
                                                onClick={() => onChange({ ...state, tiers: state.tiers.filter((_, x) => x !== i) })}
                                                className="text-xs text-red-600"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            )}

            {mode === 'qty_tier' && base && state.tiers.length < MAX_TIERS && (
                <button
                    type="button"
                    onClick={() => onChange({ ...state, tiers: [...state.tiers, emptyTier(state.tiers.at(-1)?.unit_id ?? base.unit_id)] })}
                    className="text-sm text-blue-700"
                >
                    + Tambah rentang
                </button>
            )}
            {mode === 'qty_tier' && (
                <p className="text-xs text-gray-500">
                    Satuan tanpa rentang memakai rentang {base?.code ?? 'satuan dasar'} (qty x isi). Level yang kosong memakai harga level 1.
                </p>
            )}
        </section>
    );
}
