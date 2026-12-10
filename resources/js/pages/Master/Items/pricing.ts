export type PriceMode = 'single' | 'qty_tier' | 'customer_level' | 'unit';

export const PRICE_MODES: { value: PriceMode; label: string; hint: string }[] = [
    { value: 'single', label: '1 harga', hint: 'Satu harga untuk satuan dasar. Satuan lain = harga dasar x isi.' },
    { value: 'qty_tier', label: 'Berdasar Qty', hint: 'Harga per rentang jumlah. Qty maks = qty min rentang berikutnya dikurangi 1.' },
    { value: 'customer_level', label: 'Berdasar Level', hint: 'Harga per level grup pelanggan. Level kosong memakai level 1.' },
    { value: 'unit', label: 'Berdasar Satuan', hint: 'Harga khusus per satuan. Satuan kosong memakai harga dasar x isi.' },
];

export interface PriceLevel {
    level: number;
    label: string;
    has_group: boolean;
}

/** Baris harga seperti yang dikirim ke server (ItemPriceService). */
export interface PriceRow {
    unit_id: number;
    price_level: number | null;
    min_qty: string;
    sale_price: string;
}

// Memakai type (bukan interface) supaya cocok dengan tipe data useForm Inertia.
export type TierRow = {
    unit_id: number | string;
    min_qty: string;
    /** Harga per level, kunci = level. */
    prices: Record<string, string>;
};

/** State editor harga. Tiap mode punya isian sendiri supaya pindah tab tidak menghapus isian. */
export type PricingState = {
    single: string;
    units: Record<string, string>;
    levels: Record<string, string>;
    tiers: TierRow[];
};

export const levelKey = (unitId: number | string, level: number) => `${unitId}:${level}`;

export const emptyTier = (unitId: number | string = ''): TierRow => ({ unit_id: unitId, min_qty: '', prices: {} });

const plain = (value: string | number) => {
    const text = String(value);

    return text.includes('.') ? text.replace(/\.?0+$/, '') : text;
};

/** Ubah baris dari server menjadi state editor untuk mode yang tersimpan. */
export function toPricingState(mode: PriceMode, rows: PriceRow[]): PricingState {
    const state: PricingState = { single: '', units: {}, levels: {}, tiers: [] };

    for (const row of rows) {
        const price = plain(row.sale_price);

        if (mode === 'single') {
            state.single = price;
        } else if (mode === 'unit') {
            state.units[String(row.unit_id)] = price;
        } else if (mode === 'customer_level') {
            state.levels[levelKey(row.unit_id, row.price_level ?? 1)] = price;
        } else {
            const minQty = plain(row.min_qty);
            let tier = state.tiers.find((t) => Number(t.unit_id) === row.unit_id && t.min_qty === minQty);

            if (!tier) {
                tier = { unit_id: row.unit_id, min_qty: minQty, prices: {} };
                state.tiers.push(tier);
            }

            tier.prices[row.price_level ?? 1] = price;
        }
    }

    return state;
}

const filled = (value: string | undefined): value is string => value !== undefined && value.trim() !== '';

/**
 * Ratakan state editor menjadi baris untuk server. Urutan baris menentukan indeks error (prices.N.*),
 * jadi describeRow() memakai urutan yang sama.
 */
export function flattenPricing(mode: PriceMode, state: PricingState, unitIds: number[], levels: number[]): PriceRow[] {
    const baseUnitId = unitIds[0];

    if (mode === 'single') {
        return baseUnitId && filled(state.single) ? [{ unit_id: baseUnitId, price_level: null, min_qty: '1', sale_price: state.single.trim() }] : [];
    }

    if (mode === 'unit') {
        return unitIds
            .filter((id) => filled(state.units[String(id)]))
            .map((id) => ({ unit_id: id, price_level: null, min_qty: '1', sale_price: state.units[String(id)].trim() }));
    }

    if (mode === 'customer_level') {
        return unitIds.flatMap((id) =>
            levels
                .filter((level) => filled(state.levels[levelKey(id, level)]))
                .map((level) => ({ unit_id: id, price_level: level, min_qty: '1', sale_price: state.levels[levelKey(id, level)].trim() })),
        );
    }

    return state.tiers
        .filter((tier) => unitIds.includes(Number(tier.unit_id)))
        .flatMap((tier) =>
            levels
                .filter((level) => filled(tier.prices[level]))
                .map((level) => ({
                    unit_id: Number(tier.unit_id),
                    price_level: level,
                    min_qty: tier.min_qty.trim(),
                    sale_price: tier.prices[level].trim(),
                })),
        );
}

/**
 * Teks qty maksimum rentang: qty min rentang berikutnya (satuan sama) dikurangi 1, atau "—" bila terakhir.
 */
export function tierMax(tiers: TierRow[], index: number): string {
    const current = tiers[index];
    const min = Number(current.min_qty);

    if (current.min_qty.trim() === '' || Number.isNaN(min)) {
        return '';
    }

    const next = tiers
        .filter((t, i) => i !== index && Number(t.unit_id) === Number(current.unit_id) && t.min_qty.trim() !== '')
        .map((t) => Number(t.min_qty))
        .filter((value) => !Number.isNaN(value) && value > min)
        .sort((a, b) => a - b)[0];

    if (next === undefined) {
        return '—';
    }

    return Number.isInteger(next) && Number.isInteger(min) ? String(next - 1) : `< ${next}`;
}

/* ---------- Diskon bertingkat (pratinjau saja; hitungan resmi di server) ---------- */

export const DISCOUNT_MAX_TIERS = 5;

/**
 * Pecah "10+5+2" menjadi persen dalam perseratus (1000, 500, 200) supaya hitungan pakai BigInt, tanpa float.
 * Mengembalikan pesan error bila format salah, sama dengan aturan DiscountChain di server.
 */
export function parseDiscount(chain: string): { hundredths: bigint[] } | { error: string } {
    const clean = chain.replace(/\s/g, '').replace(/,/g, '.');

    if (clean === '') {
        return { hundredths: [] };
    }

    const parts = clean.split('+');

    if (parts.length > DISCOUNT_MAX_TIERS) {
        return { error: `Diskon paling banyak ${DISCOUNT_MAX_TIERS} tingkat.` };
    }

    const hundredths: bigint[] = [];

    for (const part of parts) {
        const match = /^(\d{1,3})(?:\.(\d{1,2}))?$/.exec(part);

        if (!match) {
            return { error: 'Format diskon salah. Contoh yang benar: 10+5+2.' };
        }

        const value = BigInt(match[1]) * 100n + BigInt((match[2] ?? '').padEnd(2, '0'));

        if (value <= 0n || value > 10000n) {
            return { error: 'Tiap tingkat diskon harus lebih dari 0 dan paling besar 100.' };
        }

        hundredths.push(value);
    }

    return { hundredths };
}

/** Bagi lalu bulatkan setengah ke atas (untuk bilangan positif). */
const divRound = (numerator: bigint, denominator: bigint) => (numerator * 2n + denominator) / (denominator * 2n);

/** Harga bersih dalam rupiah bulat, mis. 100000 dengan 10+5+2 menjadi 83790. */
export function applyDiscount(price: bigint, hundredths: bigint[]): bigint {
    const numerator = hundredths.reduce((acc, d) => acc * (10000n - d), price);
    const denominator = hundredths.reduce((acc) => acc * 10000n, 1n);

    return divRound(numerator, denominator);
}

/** Persen efektif dengan 2 desimal, mis. "16,21". */
export function effectiveDiscount(hundredths: bigint[]): string {
    if (hundredths.length === 0) {
        return '0';
    }

    const remaining = hundredths.reduce((acc, d) => acc * (10000n - d), 1n);
    const denominator = hundredths.reduce((acc) => acc * 10000n, 1n);
    // Persen x 100 (dua desimal) = (1 - sisa) x 10000.
    const percentHundredths = divRound((denominator - remaining) * 10000n, denominator);
    const whole = percentHundredths / 100n;
    const fraction = (percentHundredths % 100n).toString().padStart(2, '0').replace(/0+$/, '');

    return fraction === '' ? whole.toString() : `${whole},${fraction}`;
}
