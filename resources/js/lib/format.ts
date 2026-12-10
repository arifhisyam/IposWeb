/**
 * Format numeric/decimal string as Indonesian Rupiah (e.g., Rp1.250.000).
 */
export function formatCurrency(amount: string | number | null | undefined, withDecimals = false): string {
    if (amount === null || amount === undefined || amount === '') {
        return 'Rp0';
    }

    const raw = typeof amount === 'number' ? amount.toString() : amount.trim();
    const isNegative = raw.startsWith('-');
    const clean = raw.replace(/^[+-]/, '');
    const numeric = Number(clean);

    if (Number.isNaN(numeric)) {
        return 'Rp0';
    }

    const absValue = Math.abs(numeric);
    const formatted = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: withDecimals ? 2 : 0,
        maximumFractionDigits: withDecimals ? 2 : 0,
    }).format(absValue);

    return `${isNegative ? '– ' : ''}Rp${formatted}`;
}

/**
 * Format plain number with Indonesian thousands/decimal separators.
 */
export function formatNumber(value: string | number | null | undefined, maxDecimals = 4): string {
    if (value === null || value === undefined || value === '') {
        return '0';
    }

    const numeric = typeof value === 'number' ? value : Number(value);
    if (Number.isNaN(numeric)) {
        return '0';
    }

    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: maxDecimals,
    }).format(numeric);
}

/**
 * Format ISO date string or Date object into dd/mm/yyyy in Asia/Jakarta timezone.
 */
export function formatDate(value: string | Date | null | undefined): string {
    if (!value) {
        return '—';
    }

    const date = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).formatToParts(date);

    const day = parts.find((p) => p.type === 'day')?.value ?? '';
    const month = parts.find((p) => p.type === 'month')?.value ?? '';
    const year = parts.find((p) => p.type === 'year')?.value ?? '';

    return `${day}/${month}/${year}`;
}

/**
 * Format ISO date string or Date object into dd/mm/yyyy HH:mm in Asia/Jakarta timezone.
 */
export function formatDateTime(value: string | Date | null | undefined): string {
    if (!value) {
        return '—';
    }

    const date = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const dateStr = formatDate(date);
    const timeStr = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);

    return `${dateStr} ${timeStr}`;
}

export const rupiah = formatCurrency;
