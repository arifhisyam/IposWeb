import { rupiah } from '@/lib/format';
import { Head } from '@inertiajs/react';

interface SupplierRow {
    id: number;
    code: string;
    name: string;
    contact_person?: string | null;
    phone?: string | null;
    city?: string | null;
    term_days: number;
    payable_balance?: string | number | null;
    is_active: boolean;
}

export default function Print({ suppliers, printedAt }: { suppliers: SupplierRow[]; printedAt: string }) {
    return (
        <div className="p-6">
            <Head title="Cetak daftar supplier" />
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

            <h1 className="text-lg font-semibold">Daftar Supplier</h1>
            <p className="mb-3 text-xs text-gray-600">
                Dicetak {printedAt} · {suppliers.length} supplier
            </p>

            <table className="print-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama supplier</th>
                        <th>Kontak</th>
                        <th>Telepon</th>
                        <th>Kota</th>
                        <th>Lama tempo</th>
                        <th style={{ textAlign: 'right' }}>Hutang berjalan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    {suppliers.map((s) => (
                        <tr key={s.id}>
                            <td>{s.code}</td>
                            <td>{s.name}</td>
                            <td>{s.contact_person}</td>
                            <td>{s.phone}</td>
                            <td>{s.city}</td>
                            <td>{s.term_days} hari</td>
                            <td style={{ textAlign: 'right' }}>{rupiah(s.payable_balance)}</td>
                            <td>{s.is_active ? 'Aktif' : 'Nonaktif'}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
