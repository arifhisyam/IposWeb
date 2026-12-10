import { rupiah } from '@/lib/format';
import { Head } from '@inertiajs/react';

interface CustomerRow {
    id: number;
    code: string;
    name: string;
    phone?: string | null;
    credit_limit: string | number;
    receivable_balance?: string | number | null;
    point_balance: string | number;
    is_general: boolean;
    is_active: boolean;
    group?: { name: string } | null;
}

export default function Print({ customers, printedAt }: { customers: CustomerRow[]; printedAt: string }) {
    return (
        <div className="p-6">
            <Head title="Cetak daftar pelanggan" />
            <style>{`
                @page { size: A4 landscape; margin: 12mm; }
                @media print { .no-print { display: none !important; } body { background: #fff; } }
                .print-table { width: 100%; border-collapse: collapse; font-size: 11px; }
                .print-table th, .print-table td { border: 1px solid #999; padding: 4px 6px; }
                .print-table th { background: #eee; text-align: left; }
                .print-table tr { page-break-inside: avoid; }
                .print-table thead { display: table-header-group; }
            `}</style>

            <div className="no-print mb-4 flex gap-2">
                <button onClick={() => window.print()} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                    Cetak
                </button>
                <button onClick={() => window.close()} className="rounded-md border px-4 py-2 text-sm">
                    Tutup
                </button>
            </div>

            <h1 className="text-lg font-semibold">Daftar Pelanggan</h1>
            <p className="mb-3 text-xs text-gray-600">
                Dicetak {printedAt} · {customers.length} pelanggan
            </p>

            <table className="print-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama pelanggan</th>
                        <th>Grup</th>
                        <th>Telepon</th>
                        <th style={{ textAlign: 'right' }}>Batas kredit</th>
                        <th style={{ textAlign: 'right' }}>Piutang</th>
                        <th style={{ textAlign: 'right' }}>Point</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    {customers.map((c) => (
                        <tr key={c.id}>
                            <td>{c.code}</td>
                            <td>{c.name}</td>
                            <td>{c.group?.name}</td>
                            <td>{c.phone ?? '—'}</td>
                            <td style={{ textAlign: 'right' }}>{rupiah(c.credit_limit)}</td>
                            <td style={{ textAlign: 'right' }}>{rupiah(c.receivable_balance)}</td>
                            <td style={{ textAlign: 'right' }}>{c.is_general ? '—' : Number(c.point_balance).toLocaleString('id-ID')}</td>
                            <td>{c.is_active ? 'Aktif' : 'Nonaktif'}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
