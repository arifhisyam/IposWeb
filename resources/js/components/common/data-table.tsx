import { cn } from '@/lib/utils';
import { type PaginatedMeta } from '@/types';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Search } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

export type SortDirection = 'asc' | 'desc';

export interface DataTableColumn<T> {
    key: string;
    label: string;
    sortable?: boolean;
    align?: 'left' | 'right' | 'center';
    headerClassName?: string;
    cellClassName?: string;
    render: (row: T, index: number) => ReactNode;
}

export interface DataTableProps<T> {
    columns: DataTableColumn<T>[];
    rows: T[];
    getRowKey: (row: T) => string | number;
    meta?: PaginatedMeta;
    search?: string;
    searchPlaceholder?: string;
    onSearchChange?: (value: string) => void;
    sortKey?: string;
    sortDirection?: SortDirection;
    onSortChange?: (key: string, direction: SortDirection) => void;
    onPageChange?: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
    perPageOptions?: number[];
    filters?: ReactNode;
    selectable?: boolean;
    selectedKeys?: Array<string | number>;
    onSelectionChange?: (keys: Array<string | number>) => void;
    bulkActions?: ReactNode;
    loading?: boolean;
    emptyText?: string;
}

export function DataTable<T>({
    columns,
    rows,
    getRowKey,
    meta,
    search = '',
    searchPlaceholder = 'Cari...',
    onSearchChange,
    sortKey,
    sortDirection = 'asc',
    onSortChange,
    onPageChange,
    onPerPageChange,
    perPageOptions = [10, 25, 50, 100],
    filters,
    selectable = false,
    selectedKeys = [],
    onSelectionChange,
    bulkActions,
    loading = false,
    emptyText = 'Belum ada data.',
}: DataTableProps<T>) {
    const [searchDraft, setSearchDraft] = useState(search);

    useEffect(() => {
        setSearchDraft(search);
    }, [search]);

    useEffect(() => {
        if (!onSearchChange || searchDraft === search) {
            return;
        }
        const timer = window.setTimeout(() => {
            onSearchChange(searchDraft);
        }, 300);

        return () => window.clearTimeout(timer);
    }, [searchDraft, search, onSearchChange]);

    const rowKeys = rows.map(getRowKey);
    const allSelected = selectable && rows.length > 0 && rowKeys.every((k) => selectedKeys.includes(k));

    const toggleAll = () => {
        if (!onSelectionChange) {
            return;
        }
        if (allSelected) {
            onSelectionChange(selectedKeys.filter((k) => !rowKeys.includes(k)));
        } else {
            const merged = new Set([...selectedKeys, ...rowKeys]);
            onSelectionChange(Array.from(merged));
        }
    };

    const toggleOne = (key: string | number) => {
        if (!onSelectionChange) {
            return;
        }
        if (selectedKeys.includes(key)) {
            onSelectionChange(selectedKeys.filter((k) => k !== key));
        } else {
            onSelectionChange([...selectedKeys, key]);
        }
    };

    const handleSort = (column: DataTableColumn<T>) => {
        if (!column.sortable || !onSortChange) {
            return;
        }
        const nextDirection: SortDirection = sortKey === column.key && sortDirection === 'asc' ? 'desc' : 'asc';
        onSortChange(column.key, nextDirection);
    };

    const pageNumbers = meta ? buildPageNumbers(meta.current_page, meta.last_page) : [];

    return (
        <div className="space-y-3">
            {(onSearchChange || filters) && (
                <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex flex-wrap items-end gap-3">
                        {onSearchChange ? (
                            <div className="min-w-[240px] flex-1 space-y-1.5">
                                <label className="block text-xs font-medium text-slate-600 dark:text-slate-300">Cari</label>
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        value={searchDraft}
                                        onChange={(e) => setSearchDraft(e.target.value)}
                                        placeholder={searchPlaceholder}
                                        className="w-full rounded-lg border border-slate-300 bg-white py-2 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent-600 focus:ring-2 focus:ring-accent-600/15 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                    />
                                </div>
                            </div>
                        ) : null}
                        {filters}
                    </div>
                </div>
            )}

            {selectable && selectedKeys.length > 0 ? (
                <div className="flex flex-wrap items-center gap-3 rounded-xl border border-accent-border bg-accent-soft px-4 py-2.5">
                    <span className="text-sm font-medium text-accent-600">{selectedKeys.length} item dipilih</span>
                    {bulkActions ? <div className="flex flex-wrap items-center gap-2">{bulkActions}</div> : null}
                </div>
            ) : null}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                <div className="relative overflow-x-auto">
                    {loading ? (
                        <div className="absolute inset-0 z-10 flex items-center justify-center bg-white/70 text-sm font-medium text-slate-600 dark:bg-slate-900/70 dark:text-slate-300">
                            Memuat data...
                        </div>
                    ) : null}

                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/70 text-xs font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                {selectable ? (
                                    <th className="w-11 px-4 py-3">
                                        <input
                                            type="checkbox"
                                            checked={allSelected}
                                            onChange={toggleAll}
                                            aria-label="Pilih semua baris"
                                            className="h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-600"
                                        />
                                    </th>
                                ) : null}

                                {columns.map((column) => {
                                    const isSorted = sortKey === column.key;
                                    return (
                                        <th
                                            key={column.key}
                                            className={cn(
                                                'px-4 py-3 whitespace-nowrap select-none',
                                                column.align === 'right' && 'text-right',
                                                column.align === 'center' && 'text-center',
                                                column.headerClassName,
                                            )}
                                        >
                                            {column.sortable && onSortChange ? (
                                                <button
                                                    type="button"
                                                    onClick={() => handleSort(column)}
                                                    className={cn(
                                                        'inline-flex cursor-pointer items-center gap-1 hover:text-slate-900 dark:hover:text-slate-100',
                                                        isSorted && 'text-accent-600',
                                                    )}
                                                >
                                                    <span>{column.label}</span>
                                                    {isSorted ? (
                                                        sortDirection === 'asc' ? (
                                                            <ArrowUp className="h-3.5 w-3.5" />
                                                        ) : (
                                                            <ArrowDown className="h-3.5 w-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="h-3.5 w-3.5 text-slate-400" />
                                                    )}
                                                </button>
                                            ) : (
                                                column.label
                                            )}
                                        </th>
                                    );
                                })}
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {rows.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={columns.length + (selectable ? 1 : 0)}
                                        className="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400"
                                    >
                                        {emptyText}
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row, index) => {
                                    const key = getRowKey(row);
                                    const checked = selectedKeys.includes(key);
                                    return (
                                        <tr
                                            key={key}
                                            className={cn('transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40', checked && 'bg-accent-soft/60')}
                                        >
                                            {selectable ? (
                                                <td className="px-4 py-3">
                                                    <input
                                                        type="checkbox"
                                                        checked={checked}
                                                        onChange={() => toggleOne(key)}
                                                        aria-label={`Pilih baris ${key}`}
                                                        className="h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-600"
                                                    />
                                                </td>
                                            ) : null}

                                            {columns.map((column) => (
                                                <td
                                                    key={column.key}
                                                    className={cn(
                                                        'px-4 py-3 text-slate-700 dark:text-slate-200',
                                                        column.align === 'right' && 'text-right tabular-nums',
                                                        column.align === 'center' && 'text-center',
                                                        column.cellClassName,
                                                    )}
                                                >
                                                    {column.render(row, index)}
                                                </td>
                                            ))}
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {meta ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-4 py-3 text-sm text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        <div className="tabular-nums">
                            {meta.total > 0 ? (
                                <>
                                    Menampilkan <span className="font-medium text-slate-900 dark:text-slate-100">{meta.from ?? 1}–{meta.to ?? rows.length}</span>{' '}
                                    dari <span className="font-medium text-slate-900 dark:text-slate-100">{meta.total}</span>
                                </>
                            ) : (
                                'Menampilkan 0 data'
                            )}
                        </div>

                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                disabled={meta.current_page <= 1 || !onPageChange}
                                onClick={() => onPageChange?.(meta.current_page - 1)}
                                aria-label="Halaman sebelumnya"
                                className="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                <ChevronLeft className="h-4 w-4" />
                            </button>

                            {pageNumbers.map((page, idx) =>
                                page === '...' ? (
                                    <span key={`ellipsis-${idx}`} className="px-2 text-slate-400">
                                        …
                                    </span>
                                ) : (
                                    <button
                                        key={page}
                                        type="button"
                                        onClick={() => onPageChange?.(page)}
                                        className={cn(
                                            'inline-flex h-8 min-w-8 cursor-pointer items-center justify-center rounded-lg px-2 text-xs font-medium tabular-nums transition-colors',
                                            page === meta.current_page
                                                ? 'bg-accent-600 text-white'
                                                : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800',
                                        )}
                                    >
                                        {page}
                                    </button>
                                ),
                            )}

                            <button
                                type="button"
                                disabled={meta.current_page >= meta.last_page || !onPageChange}
                                onClick={() => onPageChange?.(meta.current_page + 1)}
                                aria-label="Halaman berikutnya"
                                className="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>

                        {onPerPageChange ? (
                            <div className="flex items-center gap-2">
                                <span className="text-xs text-slate-500 dark:text-slate-400">Per halaman</span>
                                <select
                                    value={meta.per_page}
                                    onChange={(e) => onPerPageChange(Number(e.target.value))}
                                    className="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs font-medium text-slate-700 focus:border-accent-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                                >
                                    {perPageOptions.map((opt) => (
                                        <option key={opt} value={opt}>
                                            {opt}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        ) : null}
                    </div>
                ) : null}
            </div>
        </div>
    );
}

function buildPageNumbers(current: number, last: number): Array<number | '...'> {
    if (last <= 7) {
        return Array.from({ length: last }, (_, i) => i + 1);
    }

    const pages: Array<number | '...'> = [1];

    if (current > 3) {
        pages.push('...');
    }

    const start = Math.max(2, current - 1);
    const end = Math.min(last - 1, current + 1);

    for (let p = start; p <= end; p++) {
        pages.push(p);
    }

    if (current < last - 2) {
        pages.push('...');
    }

    pages.push(last);
    return pages;
}
