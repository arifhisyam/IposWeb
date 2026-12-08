import { Button } from '@/components/common/button';
import { formatCurrency } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Plus, Trash2 } from 'lucide-react';
import { type ReactNode } from 'react';

export interface TransactionLineItem {
    id: string;
    item_id?: number | string | null;
    item_name: string;
    unit_name: string;
    qty: string;
    unit_price: string;
    discount_expression: string;
    line_total: string | number;
    extra?: ReactNode;
}

export interface TransactionLinesProps<T extends TransactionLineItem> {
    lines: T[];
    onAddLine?: () => void;
    onUpdateLine: (index: number, patch: Partial<T>) => void;
    onRemoveLine: (index: number) => void;
    renderItemCell?: (line: T, index: number) => ReactNode;
    renderUnitCell?: (line: T, index: number) => ReactNode;
    priceLabel?: string;
    addButtonLabel?: string;
    readOnly?: boolean;
    showExtraColumn?: {
        header: string;
        render: (line: T, index: number) => ReactNode;
    };
}

export function TransactionLines<T extends TransactionLineItem>({
    lines,
    onAddLine,
    onUpdateLine,
    onRemoveLine,
    renderItemCell,
    renderUnitCell,
    priceLabel = 'Harga',
    addButtonLabel = '+ Tambah item',
    readOnly = false,
    showExtraColumn,
}: TransactionLinesProps<T>) {
    return (
        <div className="space-y-3">
            <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table className="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr className="border-b border-slate-200 bg-slate-50/70 text-xs font-semibold text-slate-500">
                            <th className="w-12 px-3 py-2.5 text-center">No</th>
                            <th className="min-w-[200px] px-3 py-2.5">Item</th>
                            <th className="w-28 px-3 py-2.5">Satuan</th>
                            <th className="w-24 px-3 py-2.5 text-right">Qty</th>
                            {showExtraColumn ? <th className="w-24 px-3 py-2.5 text-right">{showExtraColumn.header}</th> : null}
                            <th className="w-36 px-3 py-2.5 text-right">{priceLabel}</th>
                            <th className="w-28 px-3 py-2.5 text-center">Diskon</th>
                            <th className="w-36 px-3 py-2.5 text-right">Jumlah</th>
                            {!readOnly ? <th className="w-12 px-3 py-2.5 text-center" /> : null}
                        </tr>
                    </thead>

                    <tbody className="divide-y divide-slate-100">
                        {lines.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={7 + (showExtraColumn ? 1 : 0) + (readOnly ? 0 : 1)}
                                    className="px-4 py-8 text-center text-sm text-slate-400"
                                >
                                    Belum ada baris item. Klik &ldquo;{addButtonLabel}&rdquo; untuk menambahkan baris.
                                </td>
                            </tr>
                        ) : (
                            lines.map((line, index) => (
                                <tr key={line.id} className="hover:bg-slate-50/60">
                                    <td className="px-3 py-2.5 text-center text-xs font-medium text-slate-500 tabular-nums">
                                        {index + 1}
                                    </td>
                                    <td className="px-3 py-2">
                                        {renderItemCell ? (
                                            renderItemCell(line, index)
                                        ) : readOnly ? (
                                            <span className="font-medium text-slate-900">{line.item_name}</span>
                                        ) : (
                                            <input
                                                type="text"
                                                value={line.item_name}
                                                onChange={(e) => onUpdateLine(index, { item_name: e.target.value } as Partial<T>)}
                                                placeholder="Pilih atau cari item..."
                                                className="w-full rounded-md border border-slate-200 px-2.5 py-1.5 text-sm text-slate-900 focus:border-[#1D4ED8] focus:outline-none"
                                            />
                                        )}
                                    </td>
                                    <td className="px-3 py-2">
                                        {renderUnitCell ? (
                                            renderUnitCell(line, index)
                                        ) : readOnly ? (
                                            <span className="text-slate-700">{line.unit_name}</span>
                                        ) : (
                                            <input
                                                type="text"
                                                value={line.unit_name}
                                                onChange={(e) => onUpdateLine(index, { unit_name: e.target.value } as Partial<T>)}
                                                className="w-full rounded-md border border-slate-200 px-2.5 py-1.5 text-sm text-slate-700 focus:border-[#1D4ED8] focus:outline-none"
                                            />
                                        )}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {readOnly ? (
                                            line.qty
                                        ) : (
                                            <input
                                                type="text"
                                                inputMode="decimal"
                                                value={line.qty}
                                                onChange={(e) => onUpdateLine(index, { qty: e.target.value } as Partial<T>)}
                                                className="w-full rounded-md border border-slate-200 px-2 py-1.5 text-right text-sm text-slate-900 tabular-nums focus:border-[#1D4ED8] focus:outline-none"
                                            />
                                        )}
                                    </td>
                                    {showExtraColumn ? (
                                        <td className="px-3 py-2.5 text-right text-slate-600 tabular-nums">
                                            {showExtraColumn.render(line, index)}
                                        </td>
                                    ) : null}
                                    <td className="px-3 py-2 text-right tabular-nums">
                                        {readOnly ? (
                                            formatCurrency(line.unit_price)
                                        ) : (
                                            <input
                                                type="text"
                                                inputMode="decimal"
                                                value={line.unit_price}
                                                onChange={(e) => onUpdateLine(index, { unit_price: e.target.value } as Partial<T>)}
                                                className="w-full rounded-md border border-slate-200 px-2 py-1.5 text-right text-sm text-slate-900 tabular-nums focus:border-[#1D4ED8] focus:outline-none"
                                            />
                                        )}
                                    </td>
                                    <td className="px-3 py-2 text-center">
                                        {readOnly ? (
                                            <span className="text-slate-600">{line.discount_expression || '—'}</span>
                                        ) : (
                                            <input
                                                type="text"
                                                value={line.discount_expression}
                                                placeholder="10+5"
                                                onChange={(e) =>
                                                    onUpdateLine(index, { discount_expression: e.target.value } as Partial<T>)
                                                }
                                                className="w-full rounded-md border border-slate-200 px-2 py-1.5 text-center text-sm text-slate-700 focus:border-[#1D4ED8] focus:outline-none"
                                            />
                                        )}
                                    </td>
                                    <td className={cn('px-3 py-2.5 text-right font-medium text-slate-900 tabular-nums')}>
                                        {formatCurrency(line.line_total)}
                                    </td>
                                    {!readOnly ? (
                                        <td className="px-2 py-2 text-center">
                                            <button
                                                type="button"
                                                onClick={() => onRemoveLine(index)}
                                                aria-label="Hapus baris"
                                                className="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-600"
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </td>
                                    ) : null}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            {!readOnly && onAddLine ? (
                <div>
                    <Button variant="outline" size="sm" onClick={onAddLine}>
                        <Plus className="h-3.5 w-3.5" />
                        {addButtonLabel.replace(/^\+\s*/, '')}
                    </Button>
                </div>
            ) : null}
        </div>
    );
}
