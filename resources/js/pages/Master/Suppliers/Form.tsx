import Field, { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Supplier {
    id: number;
    code: string;
    name: string;
    contact_person?: string | null;
    phone?: string | null;
    email?: string | null;
    address?: string | null;
    city?: string | null;
    term_days: number;
    is_active: boolean;
}

type SupplierFormData = {
    code?: string;
    name: string;
    contact_person: string;
    phone: string;
    email: string;
    address: string;
    city: string;
    term_days: number | string;
    is_active: boolean;
};

export default function Form({ supplier }: { supplier: Supplier | null }) {
    const editing = !!supplier;
    const { data, setData, post, put, processing, errors } = useForm<SupplierFormData>({
        ...(editing ? {} : { code: '' }),
        name: supplier?.name ?? '',
        contact_person: supplier?.contact_person ?? '',
        phone: supplier?.phone ?? '',
        email: supplier?.email ?? '',
        address: supplier?.address ?? '',
        city: supplier?.city ?? '',
        term_days: supplier?.term_days ?? 30,
        is_active: supplier?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing && supplier) {
            put(route('master-data.suppliers.update', supplier.id));
        } else {
            post(route('master-data.suppliers.store'));
        }
    };

    return (
        <AppLayout
            title={editing ? 'Ubah supplier' : 'Supplier baru'}
            pageTitle={editing && supplier ? `Ubah ${supplier.code}` : 'Supplier baru'}
            activeMenu="master-data"
            activeSubmenu="master-data.suppliers"
        >
            <form onSubmit={submit} className="mx-auto max-w-2xl space-y-4 rounded-lg border bg-white p-6">
                {!editing && (
                    <Field label="Kode" error={errors.code} hint="Kosongkan untuk kode otomatis.">
                        <input className={inputClass} value={data.code ?? ''} onChange={(e) => setData('code', e.target.value)} />
                    </Field>
                )}
                <Field label="Nama supplier" error={errors.name}>
                    <input className={inputClass} value={data.name} onChange={(e) => setData('name', e.target.value)} />
                </Field>
                <div className="grid grid-cols-2 gap-4">
                    <Field label="Kontak" error={errors.contact_person}>
                        <input className={inputClass} value={data.contact_person} onChange={(e) => setData('contact_person', e.target.value)} />
                    </Field>
                    <Field label="Telepon" error={errors.phone}>
                        <input className={inputClass} value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                    </Field>
                </div>
                <Field label="Alamat" error={errors.address}>
                    <input className={inputClass} value={data.address} onChange={(e) => setData('address', e.target.value)} />
                </Field>
                <div className="grid grid-cols-2 gap-4">
                    <Field label="Kota" error={errors.city}>
                        <input className={inputClass} value={data.city} onChange={(e) => setData('city', e.target.value)} />
                    </Field>
                    <Field label="Lama tempo (hari)" error={errors.term_days}>
                        <input type="number" min="0" className={inputClass} value={data.term_days} onChange={(e) => setData('term_days', e.target.value)} />
                    </Field>
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                    Aktif
                </label>

                <div className="flex gap-2">
                    <button disabled={processing} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                        Simpan
                    </button>
                    <Link href={route('master-data.suppliers')} className="rounded-md border px-4 py-2 text-sm">
                        Batal
                    </Link>
                </div>
            </form>
        </AppLayout>
    );
}
