import { Button, ConfirmDialog, FormField, TextareaInput, TextInput } from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { usePermission } from '@/lib/permissions';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { CheckSquare, Lock, Plus, ShieldCheck, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useState, type FormEvent } from 'react';

interface RoleItem {
    id: number;
    code: string;
    name: string;
    description: string | null;
    max_discount_percent: string;
    is_system: boolean;
    users_count: number;
    permission_codes: string[];
    can_manage: boolean;
    can_delete: boolean;
}

interface MatrixMenu {
    key: string;
    module: string;
    group_label: string;
    label: string;
    route_name: string;
    actions: string[];
}

interface SpecialPermissionItem {
    code: string;
    name: string;
    description: string;
}

interface RolesPageProps {
    roles: RoleItem[];
    matrixMenus: MatrixMenu[];
    specialPermissions: SpecialPermissionItem[];
    actions: Record<string, string>;
    actorMaxDiscount: string;
}

const ACTION_ORDER = ['view', 'create', 'edit', 'cancel', 'print', 'export', 'bulk-price'] as const;

export default function RolesIndex({
    roles,
    matrixMenus,
    specialPermissions,
    actions,
    actorMaxDiscount,
}: RolesPageProps) {
    const { can, user: currentUser } = usePermission();
    const canCreate = can('settings.roles.create');
    const canEdit = can('settings.roles.edit');

    const [mode, setMode] = useState<'edit' | 'create'>('edit');
    const [selectedRoleId, setSelectedRoleId] = useState<number>(() => roles[0]?.id ?? 0);
    const [deleteTarget, setDeleteTarget] = useState<RoleItem | null>(null);
    const [deleting, setDeleting] = useState(false);

    const selectedRole = useMemo(
        () => roles.find((r) => r.id === selectedRoleId) ?? roles[0] ?? null,
        [roles, selectedRoleId],
    );

    const form = useForm({
        code: '',
        name: '',
        description: '',
        max_discount_percent: '0',
        permission_codes: [] as string[],
    });

    useEffect(() => {
        if (mode === 'edit' && selectedRole) {
            form.clearErrors();
            form.setData({
                code: selectedRole.code,
                name: selectedRole.name,
                description: selectedRole.description ?? '',
                max_discount_percent: String(Number(selectedRole.max_discount_percent)),
                permission_codes: [...selectedRole.permission_codes],
            });
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [mode, selectedRole?.id, selectedRole?.name, selectedRole?.max_discount_percent]);

    const actorCanGrantPermission = (code: string): boolean => {
        if (!currentUser) {
            return false;
        }
        if (currentUser.is_super_admin) {
            return true;
        }
        return currentUser.permissions.includes(code);
    };

    const isReadOnlyEditor =
        mode === 'edit'
            ? !canEdit || !selectedRole?.can_manage || selectedRole?.code === 'super_admin'
            : !canCreate;

    const startCreateMode = () => {
        setMode('create');
        form.clearErrors();
        form.setData({
            code: '',
            name: '',
            description: '',
            max_discount_percent: '0',
            permission_codes: ['dashboard.view'],
        });
    };

    const selectRole = (role: RoleItem) => {
        setMode('edit');
        setSelectedRoleId(role.id);
        form.clearErrors();
        form.setData({
            code: role.code,
            name: role.name,
            description: role.description ?? '',
            max_discount_percent: String(Number(role.max_discount_percent)),
            permission_codes: [...role.permission_codes],
        });
    };

    const togglePermission = (code: string) => {
        if (isReadOnlyEditor || !actorCanGrantPermission(code)) {
            return;
        }

        const exists = form.data.permission_codes.includes(code);
        const next = exists
            ? form.data.permission_codes.filter((item) => item !== code)
            : [...form.data.permission_codes, code];

        form.setData('permission_codes', next);
    };

    const toggleMenuRow = (menu: MatrixMenu) => {
        if (isReadOnlyEditor) {
            return;
        }

        const grantableCodes = menu.actions
            .map((action) => `${menu.key}.${action}`)
            .filter((code) => actorCanGrantPermission(code));

        if (grantableCodes.length === 0) {
            return;
        }

        const allSelected = grantableCodes.every((code) => form.data.permission_codes.includes(code));
        const next = allSelected
            ? form.data.permission_codes.filter((code) => !grantableCodes.includes(code))
            : Array.from(new Set([...form.data.permission_codes, ...grantableCodes]));

        form.setData('permission_codes', next);
    };

    const toggleActionColumn = (action: string) => {
        if (isReadOnlyEditor) {
            return;
        }

        const grantableCodes = matrixMenus
            .filter((menu) => menu.actions.includes(action))
            .map((menu) => `${menu.key}.${action}`)
            .filter((code) => actorCanGrantPermission(code));

        if (grantableCodes.length === 0) {
            return;
        }

        const allSelected = grantableCodes.every((code) => form.data.permission_codes.includes(code));
        const next = allSelected
            ? form.data.permission_codes.filter((code) => !grantableCodes.includes(code))
            : Array.from(new Set([...form.data.permission_codes, ...grantableCodes]));

        form.setData('permission_codes', next);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (isReadOnlyEditor) {
            return;
        }

        if (mode === 'create') {
            form.post('/settings/roles', {
                preserveScroll: true,
                onSuccess: (page) => {
                    const updatedRoles = (page.props as unknown as Partial<RolesPageProps>).roles ?? [];
                    const created = updatedRoles.find((r) => r.code === form.data.code);
                    if (created) {
                        setSelectedRoleId(created.id);
                    }
                    setMode('edit');
                },
            });
        } else if (selectedRole) {
            form.put(`/settings/roles/${selectedRole.id}`, {
                preserveScroll: true,
            });
        }
    };

    const handleDelete = () => {
        if (!deleteTarget) {
            return;
        }

        setDeleting(true);
        router.delete(`/settings/roles/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                const remaining = roles.filter((r) => r.id !== deleteTarget.id);
                setSelectedRoleId(remaining[0]?.id ?? 0);
            },
            onFinish: () => {
                setDeleting(false);
                setDeleteTarget(null);
            },
        });
    };

    const hasGiveDiscount = form.data.permission_codes.includes('special.give_discount');

    return (
        <AppLayout
            title="Grup Akses"
            pageTitle="Grup Akses & Hak Menu"
            subtitle="Atur grup akses, hak per menu dan per aksi, batas diskon, serta hak khusus."
            activeMenu="settings"
            activeSubmenu="settings.roles"
            actions={
                canCreate ? (
                    <Button variant="primary" onClick={startCreateMode}>
                        <Plus className="h-4 w-4" />
                        Tambah Grup
                    </Button>
                ) : null
            }
        >
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                {/* Daftar Grup */}
                <div className="space-y-2.5 lg:col-span-4 xl:col-span-3">
                    <div className="rounded-xl border border-slate-200 bg-white p-3 shadow-2xs">
                        <p className="px-2 pb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Daftar Grup</p>
                        <div className="space-y-1">
                            {roles.map((role) => {
                                const isActive = mode === 'edit' && selectedRole?.id === role.id;
                                return (
                                    <button
                                        key={role.id}
                                        type="button"
                                        onClick={() => selectRole(role)}
                                        className={cn(
                                            'flex w-full cursor-pointer items-start justify-between gap-2 rounded-lg px-3 py-2.5 text-left transition-colors',
                                            isActive
                                                ? 'bg-[#EFF6FF] text-[#1D4ED8]'
                                                : 'text-slate-700 hover:bg-slate-50',
                                        )}
                                    >
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-1.5">
                                                <span className="truncate text-sm font-semibold">{role.name}</span>
                                                {!role.can_manage ? <Lock className="h-3.5 w-3.5 shrink-0 text-slate-400" /> : null}
                                            </div>
                                            <p className="mt-0.5 text-[11px] text-slate-500">
                                                {role.code} · {role.users_count} pengguna
                                            </p>
                                        </div>
                                        <span
                                            className={cn(
                                                'shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-medium',
                                                role.is_system ? 'bg-slate-100 text-slate-600' : 'bg-emerald-50 text-emerald-700',
                                            )}
                                        >
                                            {role.is_system ? 'Bawaan' : 'Kustom'}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </div>

                {/* Editor Matriks Hak Akses */}
                <div className="lg:col-span-8 xl:col-span-9">
                    <form onSubmit={handleSubmit} className="space-y-5">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                                <div className="flex items-center gap-2.5">
                                    <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-[#1D4ED8]">
                                        <ShieldCheck className="h-5 w-5" />
                                    </div>
                                    <div>
                                        <h2 className="text-base font-semibold text-slate-900">
                                            {mode === 'create'
                                                ? 'Buat Grup Akses Baru'
                                                : `Pengaturan Grup: ${selectedRole?.name ?? ''}`}
                                        </h2>
                                        <p className="text-xs text-slate-500">
                                            {isReadOnlyEditor
                                                ? 'Mode baca: grup ini memiliki hak lebih tinggi atau dilindungi sistem.'
                                                : 'Centang aksi yang diizinkan untuk grup ini.'}
                                        </p>
                                    </div>
                                </div>

                                {mode === 'edit' && selectedRole?.can_delete && canEdit ? (
                                    <Button variant="danger" size="sm" onClick={() => setDeleteTarget(selectedRole)}>
                                        <Trash2 className="h-3.5 w-3.5" />
                                        Hapus Grup
                                    </Button>
                                ) : null}
                            </div>

                            <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <FormField label="Kode Grup" htmlFor="role-code" required error={form.errors.code}>
                                    <TextInput
                                        id="role-code"
                                        disabled={mode === 'edit'}
                                        value={form.data.code}
                                        hasError={Boolean(form.errors.code)}
                                        onChange={(e) => form.setData('code', e.target.value.toLowerCase())}
                                        placeholder="contoh: supervisor_toko"
                                    />
                                </FormField>

                                <FormField label="Nama Grup" htmlFor="role-name" required error={form.errors.name}>
                                    <TextInput
                                        id="role-name"
                                        disabled={isReadOnlyEditor}
                                        value={form.data.name}
                                        hasError={Boolean(form.errors.name)}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        placeholder="contoh: Supervisor Toko"
                                    />
                                </FormField>
                            </div>

                            <div className="mt-4">
                                <FormField label="Keterangan" htmlFor="role-desc" error={form.errors.description}>
                                    <TextareaInput
                                        id="role-desc"
                                        disabled={isReadOnlyEditor}
                                        value={form.data.description}
                                        onChange={(e) => form.setData('description', e.target.value)}
                                        placeholder="Deskripsi singkat tanggung jawab grup ini..."
                                        className="min-h-[64px]"
                                    />
                                </FormField>
                            </div>
                        </div>

                        {/* Hak Khusus */}
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <h3 className="text-sm font-semibold text-slate-900">Hak Khusus</h3>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Pembatasan sensitif operasional. Akses gudang tertentu diatur per pengguna di menu Pengguna.
                            </p>

                            <div className="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                                {specialPermissions.map((special) => {
                                    const checked = form.data.permission_codes.includes(special.code);
                                    const disabled = isReadOnlyEditor || !actorCanGrantPermission(special.code);
                                    return (
                                        <div
                                            key={special.code}
                                            className={cn(
                                                'rounded-lg border p-3',
                                                checked ? 'border-[#1D4ED8]/50 bg-blue-50/30' : 'border-slate-200',
                                            )}
                                        >
                                            <label
                                                className={cn(
                                                    'flex items-start gap-2.5',
                                                    disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer',
                                                )}
                                            >
                                                <input
                                                    type="checkbox"
                                                    disabled={disabled}
                                                    checked={checked}
                                                    onChange={() => togglePermission(special.code)}
                                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                                />
                                                <div className="min-w-0 flex-1">
                                                    <p className="text-sm font-medium text-slate-900">{special.name}</p>
                                                    <p className="mt-0.5 text-xs text-slate-500">{special.description}</p>
                                                </div>
                                            </label>

                                            {special.code === 'special.give_discount' ? (
                                                <div className="mt-3 pl-6">
                                                    <FormField
                                                        label="Batas Maksimal Diskon (%)"
                                                        htmlFor="role-max-discount"
                                                        hint={`Maksimal yang dapat Anda berikan: ${Number(actorMaxDiscount)}%`}
                                                        error={form.errors.max_discount_percent}
                                                    >
                                                        <TextInput
                                                            id="role-max-discount"
                                                            type="number"
                                                            min="0"
                                                            max={Number(actorMaxDiscount)}
                                                            step="0.01"
                                                            disabled={isReadOnlyEditor || !hasGiveDiscount}
                                                            value={hasGiveDiscount ? form.data.max_discount_percent : '0'}
                                                            onChange={(e) => form.setData('max_discount_percent', e.target.value)}
                                                        />
                                                    </FormField>
                                                </div>
                                            ) : null}
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Matriks Hak per Menu & Aksi */}
                        <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                            <div className="border-b border-slate-200 px-5 py-4">
                                <h3 className="text-sm font-semibold text-slate-900">Matriks Hak per Menu & Aksi</h3>
                                {form.errors.permission_codes ? (
                                    <p className="mt-1 text-xs text-red-600">{form.errors.permission_codes}</p>
                                ) : null}
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse text-left text-sm">
                                    <thead>
                                        <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-600">
                                            <th className="px-4 py-3">Modul / Menu</th>
                                            {ACTION_ORDER.map((action) => (
                                                <th key={action} className="px-3 py-3 text-center">
                                                    <button
                                                        type="button"
                                                        disabled={isReadOnlyEditor}
                                                        onClick={() => toggleActionColumn(action)}
                                                        className="inline-flex cursor-pointer items-center gap-1 hover:text-[#1D4ED8] disabled:cursor-default disabled:hover:text-slate-600"
                                                        title={`Pilih semua kolom ${actions[action]}`}
                                                    >
                                                        <span>{actions[action]}</span>
                                                    </button>
                                                </th>
                                            ))}
                                            <th className="px-3 py-3 text-center">Semua</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {matrixMenus.map((menu) => (
                                            <tr key={menu.key} className="hover:bg-slate-50/60">
                                                <td className="px-4 py-2.5">
                                                    <p className="text-xs font-medium text-slate-400">{menu.group_label}</p>
                                                    <p className="font-medium text-slate-800">{menu.label}</p>
                                                </td>
                                                {ACTION_ORDER.map((action) => {
                                                    const supported = menu.actions.includes(action);
                                                    const code = `${menu.key}.${action}`;
                                                    const checked = form.data.permission_codes.includes(code);
                                                    const disabled = isReadOnlyEditor || !actorCanGrantPermission(code);

                                                    return (
                                                        <td key={action} className="px-3 py-2.5 text-center">
                                                            {supported ? (
                                                                <input
                                                                    type="checkbox"
                                                                    disabled={disabled}
                                                                    checked={checked}
                                                                    aria-label={`${menu.label} - ${actions[action]}`}
                                                                    onChange={() => togglePermission(code)}
                                                                    className="h-4 w-4 cursor-pointer rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-45"
                                                                />
                                                            ) : (
                                                                <span className="text-xs text-slate-300">—</span>
                                                            )}
                                                        </td>
                                                    );
                                                })}
                                                <td className="px-3 py-2.5 text-center">
                                                    <button
                                                        type="button"
                                                        disabled={isReadOnlyEditor}
                                                        onClick={() => toggleMenuRow(menu)}
                                                        aria-label={`Pilih semua aksi ${menu.label}`}
                                                        className="inline-flex cursor-pointer items-center justify-center rounded-md p-1 text-slate-400 hover:bg-blue-50 hover:text-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-40"
                                                    >
                                                        <CheckSquare className="h-4 w-4" />
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {!isReadOnlyEditor ? (
                                <div className="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50/60 px-5 py-3.5">
                                    {mode === 'create' ? (
                                        <Button
                                            variant="outline"
                                            onClick={() => {
                                                if (selectedRole) {
                                                    selectRole(selectedRole);
                                                }
                                            }}
                                            disabled={form.processing}
                                        >
                                            Batal
                                        </Button>
                                    ) : null}
                                    <Button type="submit" variant="primary" loading={form.processing}>
                                        {mode === 'create' ? 'Simpan Grup Baru' : 'Simpan Hak Akses'}
                                    </Button>
                                </div>
                            ) : null}
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                open={Boolean(deleteTarget)}
                title={`Hapus grup ${deleteTarget?.name ?? ''}?`}
                description="Grup akses kustom ini akan dihapus permanen. Pastikan tidak ada pengguna yang memakainya."
                confirmLabel="Hapus"
                variant="danger"
                processing={deleting}
                onConfirm={handleDelete}
                onCancel={() => setDeleteTarget(null)}
            />
        </AppLayout>
    );
}
