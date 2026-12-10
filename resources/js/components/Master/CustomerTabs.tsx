import { Link } from '@inertiajs/react';

interface CustomerTabsProps {
    active: 'customers' | 'groups';
}

export default function CustomerTabs({ active }: CustomerTabsProps) {
    const tab = (key: 'customers' | 'groups', label: string, href: string) => (
        <Link
            href={href}
            className={`rounded-md border px-3 py-1 text-sm ${active === key ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-300 text-gray-600'}`}
        >
            {label}
        </Link>
    );

    return (
        <div className="flex gap-2">
            {tab('customers', 'Pelanggan', route('master-data.customers'))}
            {tab('groups', 'Grup pelanggan', route('master-data.customer-groups.index'))}
        </div>
    );
}
