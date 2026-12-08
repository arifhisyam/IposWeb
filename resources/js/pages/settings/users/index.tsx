import {
    Button,
    ConfirmDialog,
    DataTable,
    FormField,
    PasswordInput,
    SelectInput,
    TextInput,
    type DataTableColumn,
    type SortDirection,
} from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { usePermission } from '@/lib/permissions';
import { cn } from '@/lib/utils';
import { type PaginatedMeta } from '@/types';
import { router, useForm } from '@inertiajs/react';
import { KeyRound, Pencil, Plus, Power, Shield, Warehouse as WarehouseIcon, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';

interface UserRoleItem {
    id: number;
    code: string;
    name: string;
}

interface UserWarehouseItem {
    id: number;
    code: string;
    name: string;
    is_default: boolean;
}

interface UserRow {
    id: number;
    username: string;
    name: string;
    email: string | null;
    is_active: boolean;
    is_super_admin: boolean;
    created_at: string | null;
    roles: UserRoleItem[];
    warehouses: UserWarehouseItem[];
    default_warehouse_id: number | null;
    can_manage: boolean;
    is_self: boolean;
}

interface RoleOption {
    id: number;
    code: string;
    name: string;
    max_discount_percent: string;
    is_system: boolean;
    can_assign: boolean;
}

interface WarehouseOption {
    id: number;
    code: string;
    name: string;
}

interface UsersPageProps {
    users: UserRow[];
    meta: PaginatedMeta;
    filters: {
        search: string;
        status: string;
        role_id: string;
        sort: string;
        direction: SortDirection;
    };
    roles: RoleOption[];
    warehouses: WarehouseOption[];
}

export default function UsersIndex({ users, meta, filters, roles, warehouses }: UsersPageProps) {
    const { can, isSuperAdmin } = usePermission();
    const canCreate = can('settings.users.create');
    const canEdit = can('settings.users.edit');

    const [formOpen, setFormOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<UserRow | null>(null);
    const [resetTarget, setResetTarget] = useState<UserRow | null>(null);
    const [statusTarget, setStatusTarget] = useState<UserRow | null>(null);
    const [togglingStatus, setTogglingStatus] = useState(false);

    const userForm = useForm({
        username: '',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        is_active: true as boolean,
        is_super_admin: false as boolean,
        role_ids: [] as number[],
        warehouse_ids: [] as number[],
        default_warehouse_id: null as number | null,
    });

    const resetForm = useForm({
        password: '',
        password_confirmation: '',
    });

    const visitWithFilters = (patch: Record<string, string | number>) => {
        const nextQuery = {
            search: filters.search,
            status: filters.status,
            role_id: filters.role_id,
            sort: filters.sort,
            direction: filters.direction,
            per_page: meta.per_page,
            ...patch,
        };

        router.get('/settings/users', nextQuery, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const openCreateModal = () => {
        setEditingUser(null);
        userForm.clearErrors();
        const defaultWh = warehouses[0]?.id ?? null;
        userForm.setData({
            username: '',
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            is_active: true,
            is_super_admin: false,
            role_ids: [],
            warehouse_ids: defaultWh ? [defaultWh] : [],
            default_warehouse_id: defaultWh,
        });
        setFormOpen(true);
    };

    const openEditModal = (row: UserRow) => {
        setEditingUser(row);
        userForm.clearErrors();
        userForm.setData({
            username: row.username,
            name: row.name,
            email: row.email ?? '',
            password: '',
            password_confirmation: '',
            is_active: row.is_active,
            is_super_admin: row.is_super_admin,
            role_ids: row.roles.map((r) => r.id),
            warehouse_ids: row.warehouses.map((w) => w.id),
            default_warehouse_id: row.default_warehouse_id,
        });
        setFormOpen(true);
    };

    const handleUserSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (editingUser) {
            userForm.put(`/settings/users/${editingUser.id}`, {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        } else {
            userForm.post('/settings/users', {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        }
    };

    const toggleRoleId = (roleId: number) => {
        const current = userForm.data.role_ids;
        const next = current.includes(roleId) ? current.filter((id) => id !== roleId) : [...current, roleId];
        userForm.setData('role_ids', next);
    };

    const toggleWarehouseId = (warehouseId: number) => {
        const current = userForm.data.warehouse_ids;
        const exists = current.includes(warehouseId);
        const next = exists ? current.filter((id) => id !== warehouseId) : [...current, warehouseId];

        let nextDefault = userForm.data.default_warehouse_id;
        if (!exists && nextDefault === null) {
            nextDefault = warehouseId;
        } else if (exists && nextDefault === warehouseId) {
            nextDefault = next[0] ?? null;
        }

        userForm.setData((prev) => ({
            ...prev,
            warehouse_ids: next,
            default_warehouse_id: nextDefault,
        }));
    };

    const openResetModal = (row: UserRow) => {
        setResetTarget(row);
        resetForm.clearErrors();
        resetForm.setData({
            password: '',
            password_confirmation: '',
        });
    };

    const handleResetPassword = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!resetTarget) {
            return;
        }

        resetForm.patch(`/settings/users/${resetTarget.id}/reset-password`, {
            preserveScroll: true,
            onSuccess: () => setResetTarget(null),
        });
    };

    const handleToggleStatus = () => {
        if (!statusTarget) {
            return;
        }

        setTogglingStatus(true);
        router.patch(
            `/settings/users/${statusTarget.id}/toggle-status`,
            { is_active: !statusTarget.is_active },
            {
                preserveScroll: true,
                onFinish: () => {
                    setTogglingStatus(false);
                    setStatusTarget(null);
                },
            },
        );
    };

    const columns: DataTableColumn<UserRow>[] = [
        {
            key: 'username',
            label: 'Pengguna',
            sortable: true,
            render: (row) => (
                <div>
                    <div className="flex items-center gap-2">
                        <span className="font-semibold text-slate-900">{row.username}</span>
                        {row.is_super_admin ? (
                            <span className="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                <Shield className="h-3 w-3" />
                                Super Admin
                            </span>
                        ) : null}
                    </div>
                    <p className="text-xs text-slate-600">{row.name}</p>
                    {row.email ? <p className="text-[11px] text-slate-400">{row.email}</p> : null}
                </div>
            ),
        },
        {
            key: 'roles',
            label: 'Grup Akses',
            render: (row) =>
                row.roles.length > 0 ? (
                    <div className="flex flex-wrap gap-1.5">
                        {row.roles.map((role) => (
                            <span
                                key={role.id}
                                className="inline-flex rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700"
                            >
                                {role.name}
                            </span>
                        ))}
                    </div>
                ) : (
                    <span className="text-xs text-slate-400">Belum ada grup</span>
                ),
        },
        {
            key: 'warehouses',
            label: 'Akses Gudang',
            render: (row) =>
                row.is_super_admin ? (
                    <span className="inline-flex items-center gap-1 text-xs font-medium text-slate-600">
                        <WarehouseIcon className="h-3.5 w-3.5 text-slate-400" />
                        Semua Gudang
                    </span>
                ) : row.warehouses.length > 0 ? (
                    <div className="flex flex-wrap gap-1.5">
                        {row.warehouses.map((wh) => (
                            <span
                                key={wh.id}
                                className={cn(
                                    'inline-flex rounded-md px-2 py-0.5 text-xs',
                                    wh.is_default
                                        ? 'border border-blue-200 bg-blue-50 font-medium text-[#1D4ED8]'
                                        : 'border border-slate-200 bg-white text-slate-600',
                                )}
                            >
                                {wh.name}
                                {wh.is_default ? ' (Default)' : ''}
                            </span>
                        ))}
                    </div>
                ) : (
                    <span className="text-xs text-amber-600">Belum ada gudang</span>
                ),
        },
        {
            key: 'is_active',
            label: 'Status',
            sortable: true,
            render: (row) => (
                <span
                    className={cn(
                        'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                        row.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700',
                    )}
                >
                    {row.is_active ? 'Aktif' : 'Nonaktif'}
                </span>
            ),
        },
        {
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            render: (row) =>
                canEdit && row.can_manage ? (
                    <div className="inline-flex items-center gap-1.5">
                        <Button variant="outline" size="sm" onClick={() => openEditModal(row)} title="Ubah pengguna">
                            <Pencil className="h-3.5 w-3.5" />
                            Ubah
                        </Button>
                        <Button variant="outline" size="sm" onClick={() => openResetModal(row)} title="Reset password">
                            <KeyRound className="h-3.5 w-3.5" />
                            Reset
                        </Button>
                        {!row.is_self ? (
                            <Button
                                variant={row.is_active ? 'outline' : 'success'}
                                size="sm"
                                onClick={() => setStatusTarget(row)}
                                className={row.is_active ? 'text-red-600 hover:bg-red-50 hover:text-red-700' : ''}
                            >
                                <Power className="h-3.5 w-3.5" />
                                {row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                            </Button>
                        ) : null}
                    </div>
                ) : (
                    <span className="text-xs text-slate-400">—</span>
                ),
        },
    ];

    return (
        <AppLayout
            title="Pengguna"
            pageTitle="Manajemen Pengguna"
            subtitle="Kelola akun login, grup akses, reset password, status aktif, dan akses gudang."
            activeMenu="settings"
            activeSubmenu="settings.users"
            actions={
                canCreate ? (
                    <Button variant="primary" onClick={openCreateModal}>
                        <Plus className="h-4 w-4" />
                        Tambah Pengguna
                    </Button>
                ) : null
            }
        >
            <DataTable
                columns={columns}
                rows={users}
                getRowKey={(row) => row.id}
                meta={meta}
                search={filters.search}
                searchPlaceholder="Cari username, nama, atau email..."
                onSearchChange={(value) => visitWithFilters({ search: value, page: 1 })}
                sortKey={filters.sort}
                sortDirection={filters.direction}
                onSortChange={(key, direction) => visitWithFilters({ sort: key, direction, page: 1 })}
                onPageChange={(page) => visitWithFilters({ page })}
                onPerPageChange={(perPage) => visitWithFilters({ per_page: perPage, page: 1 })}
                emptyText="Belum ada data pengguna."
                filters={
                    <>
                        <div className="w-40 space-y-1.5">
                            <label className="block text-xs font-medium text-slate-600">Status</label>
                            <SelectInput
                                value={filters.status}
                                onChange={(e) => visitWithFilters({ status: e.target.value, page: 1 })}
                                options={[
                                    { value: 'all', label: 'Semua Status' },
                                    { value: 'active', label: 'Aktif' },
                                    { value: 'inactive', label: 'Nonaktif' },
                                ]}
                            />
                        </div>
                        <div className="w-48 space-y-1.5">
                            <label className="block text-xs font-medium text-slate-600">Grup Akses</label>
                            <SelectInput
                                value={filters.role_id}
                                onChange={(e) => visitWithFilters({ role_id: e.target.value, page: 1 })}
                                options={[
                                    { value: '', label: 'Semua Grup' },
                                    ...roles.map((r) => ({ value: String(r.id), label: r.name })),
                                ]}
                            />
                        </div>
                    </>
                }
            />

            {/* Modal Tambah / Ubah Pengguna */}
            {formOpen ? (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                            <div>
                                <h2 className="text-lg font-semibold text-slate-900">
                                    {editingUser ? `Ubah Pengguna: ${editingUser.username}` : 'Tambah Pengguna Baru'}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    Hak dari beberapa grup digabung dan batas diskon mengambil nilai tertinggi.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setFormOpen(false)}
                                className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleUserSubmit} className="mt-5 space-y-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <FormField label="Username" htmlFor="user-username" required error={userForm.errors.username}>
                                    <TextInput
                                        id="user-username"
                                        value={userForm.data.username}
                                        hasError={Boolean(userForm.errors.username)}
                                        onChange={(e) => userForm.setData('username', e.target.value)}
                                        placeholder="contoh: kasir01"
                                    />
                                </FormField>

                                <FormField label="Nama Lengkap" htmlFor="user-name" required error={userForm.errors.name}>
                                    <TextInput
                                        id="user-name"
                                        value={userForm.data.name}
                                        hasError={Boolean(userForm.errors.name)}
                                        onChange={(e) => userForm.setData('name', e.target.value)}
                                        placeholder="Nama pengguna"
                                    />
                                </FormField>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <FormField label="Email" htmlFor="user-email" error={userForm.errors.email}>
                                    <TextInput
                                        id="user-email"
                                        type="email"
                                        value={userForm.data.email}
                                        hasError={Boolean(userForm.errors.email)}
                                        onChange={(e) => userForm.setData('email', e.target.value)}
                                        placeholder="opsional@toko.local"
                                    />
                                </FormField>

                                <FormField label="Status Akun" htmlFor="user-active" error={userForm.errors.is_active}>
                                    <SelectInput
                                        id="user-active"
                                        disabled={Boolean(editingUser?.is_self)}
                                        value={userForm.data.is_active ? '1' : '0'}
                                        onChange={(e) => userForm.setData('is_active', e.target.value === '1')}
                                        options={[
                                            { value: '1', label: 'Aktif' },
                                            { value: '0', label: 'Nonaktif' },
                                        ]}
                                    />
                                </FormField>
                            </div>

                            {!editingUser ? (
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <FormField label="Password" htmlFor="user-password" required error={userForm.errors.password}>
                                        <PasswordInput
                                            id="user-password"
                                            value={userForm.data.password}
                                            hasError={Boolean(userForm.errors.password)}
                                            onChange={(e) => userForm.setData('password', e.target.value)}
                                            placeholder="Minimal 6 karakter"
                                        />
                                    </FormField>
                                    <FormField
                                        label="Konfirmasi Password"
                                        htmlFor="user-password-confirm"
                                        required
                                        error={userForm.errors.password_confirmation}
                                    >
                                        <PasswordInput
                                            id="user-password-confirm"
                                            value={userForm.data.password_confirmation}
                                            hasError={Boolean(userForm.errors.password_confirmation)}
                                            onChange={(e) => userForm.setData('password_confirmation', e.target.value)}
                                            placeholder="Ulangi password"
                                        />
                                    </FormField>
                                </div>
                            ) : null}

                            {isSuperAdmin ? (
                                <label className="flex cursor-pointer items-start gap-3 rounded-lg border border-indigo-200 bg-indigo-50/50 p-3">
                                    <input
                                        type="checkbox"
                                        checked={userForm.data.is_super_admin}
                                        onChange={(e) => userForm.setData('is_super_admin', e.target.checked)}
                                        className="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                    <div>
                                        <p className="text-sm font-medium text-slate-900">Jadikan Super Admin</p>
                                        <p className="text-xs text-slate-600">
                                            Memiliki seluruh hak akses sistem, semua gudang, dan berhak mengelola grup super_admin.
                                        </p>
                                    </div>
                                </label>
                            ) : null}

                            <div className="space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-medium text-slate-700">
                                        Grup Akses {!userForm.data.is_super_admin ? <span className="text-red-600">*</span> : null}
                                    </span>
                                    {userForm.errors.role_ids ? (
                                        <span className="text-xs text-red-600">{userForm.errors.role_ids}</span>
                                    ) : null}
                                </div>
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    {roles.map((role) => {
                                        const checked = userForm.data.role_ids.includes(role.id);
                                        const disabled = !role.can_assign;
                                        return (
                                            <label
                                                key={role.id}
                                                className={cn(
                                                    'flex items-start gap-2.5 rounded-lg border p-2.5 text-sm transition-colors',
                                                    checked ? 'border-[#1D4ED8] bg-blue-50/40' : 'border-slate-200 bg-white',
                                                    disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:bg-slate-50',
                                                )}
                                            >
                                                <input
                                                    type="checkbox"
                                                    disabled={disabled}
                                                    checked={checked}
                                                    onChange={() => toggleRoleId(role.id)}
                                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                                />
                                                <div className="min-w-0">
                                                    <p className="font-medium text-slate-900">{role.name}</p>
                                                    <p className="text-[11px] text-slate-500">
                                                        Kode: {role.code} · Maks diskon {Number(role.max_discount_percent)}%
                                                    </p>
                                                </div>
                                            </label>
                                        );
                                    })}
                                </div>
                            </div>

                            {!userForm.data.is_super_admin ? (
                                <div className="space-y-2">
                                    <span className="block text-xs font-medium text-slate-700">Akses Gudang & Gudang Default</span>
                                    {warehouses.length === 0 ? (
                                        <p className="text-xs text-slate-400">Tidak ada gudang aktif yang tersedia.</p>
                                    ) : (
                                        <div className="space-y-2 rounded-lg border border-slate-200 p-3">
                                            {warehouses.map((wh) => {
                                                const checked = userForm.data.warehouse_ids.includes(wh.id);
                                                const isDefault = userForm.data.default_warehouse_id === wh.id;
                                                return (
                                                    <div key={wh.id} className="flex items-center justify-between gap-3">
                                                        <label className="flex cursor-pointer items-center gap-2.5 text-sm text-slate-800">
                                                            <input
                                                                type="checkbox"
                                                                checked={checked}
                                                                onChange={() => toggleWarehouseId(wh.id)}
                                                                className="h-4 w-4 rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                                            />
                                                            <span>
                                                                {wh.name} <span className="text-xs text-slate-400">({wh.code})</span>
                                                            </span>
                                                        </label>

                                                        {checked ? (
                                                            <label className="flex cursor-pointer items-center gap-1.5 text-xs font-medium text-[#1D4ED8]">
                                                                <input
                                                                    type="radio"
                                                                    name="default_warehouse_id"
                                                                    checked={isDefault}
                                                                    onChange={() => userForm.setData('default_warehouse_id', wh.id)}
                                                                    className="h-3.5 w-3.5 border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                                                />
                                                                <span>Default</span>
                                                            </label>
                                                        ) : null}
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}
                                </div>
                            ) : null}

                            <div className="flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                                <Button variant="outline" onClick={() => setFormOpen(false)} disabled={userForm.processing}>
                                    Batal
                                </Button>
                                <Button type="submit" variant="primary" loading={userForm.processing}>
                                    {editingUser ? 'Simpan Perubahan' : 'Simpan Pengguna'}
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            ) : null}

            {/* Modal Reset Password */}
            {resetTarget ? (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 className="text-base font-semibold text-slate-900">Reset Password: {resetTarget.username}</h2>
                            <button
                                type="button"
                                onClick={() => setResetTarget(null)}
                                className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleResetPassword} className="mt-4 space-y-4">
                            <FormField label="Password Baru" htmlFor="reset-pass" required error={resetForm.errors.password}>
                                <PasswordInput
                                    id="reset-pass"
                                    value={resetForm.data.password}
                                    hasError={Boolean(resetForm.errors.password)}
                                    onChange={(e) => resetForm.setData('password', e.target.value)}
                                    placeholder="Minimal 6 karakter"
                                />
                            </FormField>

                            <FormField
                                label="Konfirmasi Password Baru"
                                htmlFor="reset-pass-confirm"
                                required
                                error={resetForm.errors.password_confirmation}
                            >
                                <PasswordInput
                                    id="reset-pass-confirm"
                                    value={resetForm.data.password_confirmation}
                                    hasError={Boolean(resetForm.errors.password_confirmation)}
                                    onChange={(e) => resetForm.setData('password_confirmation', e.target.value)}
                                    placeholder="Ulangi password baru"
                                />
                            </FormField>

                            <div className="flex items-center justify-end gap-2.5 pt-2">
                                <Button variant="outline" onClick={() => setResetTarget(null)} disabled={resetForm.processing}>
                                    Batal
                                </Button>
                                <Button type="submit" variant="primary" loading={resetForm.processing}>
                                    Simpan Password
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            ) : null}

            {/* Konfirmasi Aktif / Nonaktif */}
            <ConfirmDialog
                open={Boolean(statusTarget)}
                title={statusTarget?.is_active ? `Nonaktifkan ${statusTarget.username}?` : `Aktifkan ${statusTarget?.username}?`}
                description={
                    statusTarget?.is_active
                        ? 'Pengguna nonaktif tidak akan bisa masuk ke aplikasi dan sesi login aktifnya akan dihentikan.'
                        : 'Pengguna akan diaktifkan kembali dan dapat masuk menggunakan akunnya.'
                }
                confirmLabel={statusTarget?.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                variant={statusTarget?.is_active ? 'danger' : 'primary'}
                processing={togglingStatus}
                onConfirm={handleToggleStatus}
                onCancel={() => setStatusTarget(null)}
            />
        </AppLayout>
    );
}
