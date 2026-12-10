import { inputClass } from '@/components/Master/Field';
import { formatCurrency } from '@/lib/format';
import { applyDiscount, effectiveDiscount, parseDiscount } from './pricing';

interface Props {
    value: string;
    error?: string;
    onChange: (value: string) => void;
}

const SAMPLE_PRICE = 100000n;

/** Diskon bertingkat per item. Pratinjau di sini; hitungan resmi tetap di server. */
export default function DiscountPanel({ value, error, onChange }: Props) {
    const parsed = parseDiscount(value);
    const hundredths = 'hundredths' in parsed ? parsed.hundredths : null;
    const parseError = 'error' in parsed ? parsed.error : null;

    return (
        <section className="space-y-3 rounded-lg border bg-white p-4">
            <h2 className="font-semibold">Diskon bertingkat</h2>
            <div className="grid gap-4 sm:grid-cols-2">
                <label className="block">
                    <span className="mb-1 block text-sm font-medium text-gray-700">Diskon (%)</span>
                    <input
                        className={inputClass}
                        maxLength={50}
                        placeholder="Contoh: 10+5+2"
                        value={value}
                        onChange={(e) => onChange(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && e.preventDefault()}
                    />
                </label>
                <label className="block">
                    <span className="mb-1 block text-sm font-medium text-gray-700">Efektif</span>
                    <input className={`${inputClass} bg-gray-50`} readOnly value={hundredths ? `${effectiveDiscount(hundredths)}%` : '—'} />
                </label>
            </div>
            {parseError && <p className="text-xs text-red-600">{parseError}</p>}
            {error && <p className="text-xs text-red-600">{error}</p>}
            <p className="text-xs text-gray-500">
                Dihitung berurutan, harga bersih dibulatkan ke rupiah di akhir.
                {hundredths &&
                    hundredths.length > 0 &&
                    ` Contoh: ${formatCurrency(SAMPLE_PRICE.toString())} menjadi ${formatCurrency(applyDiscount(SAMPLE_PRICE, hundredths).toString())}.`}
                {hundredths && hundredths.length === 0 && ' Kosongkan bila item tidak didiskon.'}
            </p>
        </section>
    );
}
