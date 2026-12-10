import Field, { inputClass } from '@/components/Master/Field';
import { AppLayout } from '@/layouts/app-layout';
import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface CustomerGroupOption {
    id: number;
    name: string;
}

interface Customer {
    id: number;
    code: string;
    customer_group_id: number | null;
    name: string;
    phone?: string | null;
    address?: string | null;
    credit_limit: string | number;
    term_days: number;
    point_balance: string | number;
    is_active: boolean;
}

type CustomerFormData = {
    code?: string;
    customer_group_id: number | string;
    name: string;
    phone: string;
    address: string;
    credit_limit: number | string;
    term_days: number | string;
    is_active: boolean;
    base?: string;
};

export default function Form({ customer, groups }: { customer: Customer | null; groups: CustomerGroupOption[] }) {
    const editing = !!customer;
    const { data, setData, post, put, processing, errors } = useForm<CustomerFormData>({
        ...(editing ? {} : { code: '' }),
        customer_group_id: customer?.customer_group_id ?? groups[0]?.id ?? '',
        name: customer?.name ?? '',
        phone: customer?.phone ?? '',
        address: customer?.address ?? '',
        credit_limit: customer?.credit_limit ?? 0,
        term_days: customer?.term_days ?? 0,
        is_active: customer?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing && customer) {
            put(route('master-data.customers.update', customer.id));
        } else {
            post(route('master-data.customers.store'));
        }
    };

    return (
        <AppLayout
            title={editing ? 'Ubah pelanggan' : 'Pelanggan baru'}
            pageTitle={editing && customer ? `Ubah ${customer.code}` : 'Pelanggan baru'}
            activeMenu="master-data"
            activeSubmenu="master-data.customers"
        >
            <form onSubmit={submit} className="mx-auto max-w-2xl space-y-4 rounded-lg border bg-white p-6">
                {errors.base && <div className="rounded bg-red-50 p-3 text-sm text-red-700">{errors.base}</div>}

                {!editing && (
                    <Field label="Kode" error={errors.code} hint="Kosongkan untuk kode otomatis.">
                        <input className={inputClass} value={data.code ?? ''} onChange={(e) => setData('code', e.target.value)} />
                    </Field>
                )}
                <Field label="Nama pelanggan" error={errors.name}>
                    <input className={inputClass} value={data.name} onChange={(e) => setData('name', e.target.value)} />
                </Field>
                <div className="grid grid-cols-2 gap-4">
                    <Field label="Grup" error={errors.customer_group_id}>
                        <select
                            className={inputClass}
                            value={data.customer_group_id}
                            onChange={(e) => setData('customer_group_id', e.target.value)}
                        >
                            {groups.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {g.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Telepon" error={errors.phone}>
                        <input className={inputClass} value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                    </Field>
                </div>
                <Field label="Alamat" error={errors.address}>
                    <input className={inputClass} value={data.address} onChange={(e) => setData('address', e.target.value)} />
                </Field>
                <div className="grid grid-cols-2 gap-4">
                    <Field label="Batas kredit (Rp)" error={errors.credit_limit}>
                        <input
                            type="number"
                            min="0"
                            step="0.01"
                            className={inputClass}
                            value={data.credit_limit}
                            onChange={(e) => setData('credit_limit', e.target.value)}
                        />
                    </Field>
                    <Field label="Lama tempo (hari)" error={errors.term_days}>
                        <input
                            type="number"
                            min="0"
                            className={inputClass}
                            value={data.term_days}
                            onChange={(e) => setData('term_days', e.target.value)}
                        />
                    </Field>
                </div>
                {editing && customer && (
                    <p className="text-sm text-gray-500">Saldo point: {Number(customer.point_balance).toLocaleString('id-ID')} (hanya baca)</p>
                )}
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                    Aktif
                </label>
                <div className="flex gap-2">
                    <button disabled={processing} className="rounded-md bg-blue-700 px-4 py-2 text-sm text-white">
                        Simpan
                    </button>
                    <Link href={route('master-data.customers')} className="rounded-md border px-4 py-2 text-sm">
                        Batal
                    </Link>
                </div>
            </form>
        </AppLayout>
    );
}
