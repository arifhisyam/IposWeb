import { Button, FormField, SelectInput, TextInput, TextareaInput } from '@/components/common';
import { AppLayout } from '@/layouts/app-layout';
import { formatCurrency } from '@/lib/format';
import { usePermission } from '@/lib/permissions';
import { applyAppearance, THEME_COLOR_PRESETS, type AppearanceSettings, type ThemeColor, type ThemeMode } from '@/lib/theme';
import { cn } from '@/lib/utils';
import { useForm, usePage } from '@inertiajs/react';
import { Building2, Check, Image as ImageIcon, Moon, Palette, SlidersHorizontal, Sun, Trash2, Upload } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { type SharedData } from '@/types';

interface CompanyFormProps {
    id: number;
    code: string;
    name: string;
    legal_name: string;
    address: string;
    city: string;
    phone: string;
    email: string;
    website: string;
    npwp: string;
    logo_url: string | null;
    receipt_header: string;
    receipt_footer: string;
}

interface GeneralProps {
    default_warehouse_id: number | null;
    allow_negative_stock: boolean;
    pos_rounding_unit: number;
    pos_rounding_mode: 'nearest' | 'up' | 'down';
}

interface WarehouseOption {
    id: number;
    code: string;
    name: string;
    is_default: boolean;
}

interface GeneralSettingsPageProps {
    company: CompanyFormProps;
    general: GeneralProps;
    appearance: AppearanceSettings;
    warehouses: WarehouseOption[];
}

type SettingsTab = 'company' | 'general' | 'appearance';

const ROUNDING_UNIT_OPTIONS = [
    { value: '0', label: 'Tidak dibulatkan' },
    { value: '100', label: 'Rp100' },
    { value: '500', label: 'Rp500' },
    { value: '1000', label: 'Rp1.000' },
];

const ROUNDING_MODE_OPTIONS = [
    { value: 'nearest', label: 'Terdekat' },
    { value: 'up', label: 'Ke atas' },
    { value: 'down', label: 'Ke bawah' },
];

function computeRoundingPreview(amount: number, unit: number, mode: 'nearest' | 'up' | 'down'): number {
    if (unit <= 0) {
        return amount;
    }

    const remainder = amount % unit;
    if (remainder === 0) {
        return amount;
    }

    if (mode === 'up') {
        return amount - remainder + unit;
    }

    if (mode === 'down') {
        return amount - remainder;
    }

    return remainder * 2 >= unit ? amount - remainder + unit : amount - remainder;
}

export default function GeneralSettingsIndex({ company, general, appearance, warehouses }: GeneralSettingsPageProps) {
    const { can } = usePermission();
    const canEdit = can('settings.general.edit');
    const sharedAppearance = usePage<SharedData>().props.appearance;

    const [activeTab, setActiveTab] = useState<SettingsTab>('company');

    // Company Form
    const logoInputRef = useRef<HTMLInputElement | null>(null);
    const [logoPreview, setLogoPreview] = useState<string | null>(company.logo_url);
    const companyForm = useForm<{
        name: string;
        legal_name: string;
        address: string;
        city: string;
        phone: string;
        email: string;
        website: string;
        npwp: string;
        logo: File | null;
        remove_logo: boolean;
    }>({
        name: company.name ?? '',
        legal_name: company.legal_name ?? '',
        address: company.address ?? '',
        city: company.city ?? '',
        phone: company.phone ?? '',
        email: company.email ?? '',
        website: company.website ?? '',
        npwp: company.npwp ?? '',
        logo: null,
        remove_logo: false,
    });

    // General Form
    const generalForm = useForm<{
        default_warehouse_id: string;
        allow_negative_stock: boolean;
        pos_rounding_unit: string;
        pos_rounding_mode: 'nearest' | 'up' | 'down';
        receipt_header: string;
        receipt_footer: string;
    }>({
        default_warehouse_id: general.default_warehouse_id ? String(general.default_warehouse_id) : '',
        allow_negative_stock: Boolean(general.allow_negative_stock),
        pos_rounding_unit: String(general.pos_rounding_unit ?? 0),
        pos_rounding_mode: general.pos_rounding_mode ?? 'nearest',
        receipt_header: company.receipt_header ?? '',
        receipt_footer: company.receipt_footer ?? '',
    });

    // Appearance Form
    const bgInputRef = useRef<HTMLInputElement | null>(null);
    const [bgPreview, setBgPreview] = useState<string | null>(appearance.background_url);
    const appearanceForm = useForm<{
        theme_color: ThemeColor;
        theme_mode: ThemeMode;
        background: File | null;
        remove_background: boolean;
    }>({
        theme_color: appearance.theme_color ?? 'blue',
        theme_mode: appearance.theme_mode ?? 'light',
        background: null,
        remove_background: false,
    });

    useEffect(() => {
        if (!companyForm.data.logo && !companyForm.data.remove_logo) {
            setLogoPreview(company.logo_url);
        }
    }, [company.logo_url, companyForm.data.logo, companyForm.data.remove_logo]);

    useEffect(() => {
        if (!appearanceForm.data.background && !appearanceForm.data.remove_background) {
            setBgPreview(appearance.background_url);
        }
    }, [appearance.background_url, appearanceForm.data.background, appearanceForm.data.remove_background]);

    // Live theme preview while adjusting appearance tab, restoring saved props on unmount.
    useEffect(() => {
        applyAppearance({
            theme_color: appearanceForm.data.theme_color,
            theme_mode: appearanceForm.data.theme_mode,
        });

        return () => {
            applyAppearance(sharedAppearance);
        };
    }, [appearanceForm.data.theme_color, appearanceForm.data.theme_mode, sharedAppearance]);

    const handleLogoChange = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        if (!file) {
            return;
        }
        companyForm.setData((prev) => ({
            ...prev,
            logo: file,
            remove_logo: false,
        }));
        setLogoPreview(URL.createObjectURL(file));
    };

    const handleRemoveLogo = () => {
        if (logoInputRef.current) {
            logoInputRef.current.value = '';
        }
        companyForm.setData((prev) => ({
            ...prev,
            logo: null,
            remove_logo: true,
        }));
        setLogoPreview(null);
    };

    const handleBackgroundChange = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        if (!file) {
            return;
        }
        appearanceForm.setData((prev) => ({
            ...prev,
            background: file,
            remove_background: false,
        }));
        setBgPreview(URL.createObjectURL(file));
    };

    const handleRemoveBackground = () => {
        if (bgInputRef.current) {
            bgInputRef.current.value = '';
        }
        appearanceForm.setData((prev) => ({
            ...prev,
            background: null,
            remove_background: true,
        }));
        setBgPreview(null);
    };

    const submitCompany = (e: FormEvent) => {
        e.preventDefault();
        companyForm.post('/settings/general/company', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                if (logoInputRef.current) {
                    logoInputRef.current.value = '';
                }
                companyForm.setData((prev) => ({
                    ...prev,
                    logo: null,
                    remove_logo: false,
                }));
            },
        });
    };

    const submitGeneral = (e: FormEvent) => {
        e.preventDefault();
        generalForm.put('/settings/general/preferences', {
            preserveScroll: true,
        });
    };

    const submitAppearance = (e: FormEvent) => {
        e.preventDefault();
        appearanceForm.post('/settings/general/appearance', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                if (bgInputRef.current) {
                    bgInputRef.current.value = '';
                }
                appearanceForm.setData((prev) => ({
                    ...prev,
                    background: null,
                    remove_background: false,
                }));
            },
        });
    };

    const roundingPreview = useMemo(() => {
        const unit = Number(generalForm.data.pos_rounding_unit) || 0;
        const sampleAmount = 12340;
        return {
            sampleAmount,
            rounded: computeRoundingPreview(sampleAmount, unit, generalForm.data.pos_rounding_mode),
        };
    }, [generalForm.data.pos_rounding_unit, generalForm.data.pos_rounding_mode]);

    const tabs: Array<{ key: SettingsTab; label: string; icon: typeof Building2 }> = [
        { key: 'company', label: 'Perusahaan', icon: Building2 },
        { key: 'general', label: 'Pengaturan Umum', icon: SlidersHorizontal },
        { key: 'appearance', label: 'Tampilan & Tema', icon: Palette },
    ];

    return (
        <AppLayout
            title="Perusahaan & Umum"
            pageTitle="Perusahaan & Pengaturan Umum"
            subtitle="Atur profil perusahaan, logo, gudang default, stok minus, pembulatan, teks nota, dan tampilan."
            activeMenu="settings"
            activeSubmenu="settings.general"
        >
            <div className="space-y-4">
                {!canEdit ? (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/50 dark:text-amber-200">
                        Anda hanya memiliki hak lihat. Hubungi administrator bila perlu mengubah pengaturan.
                    </div>
                ) : null}

                {/* Tab Navigation */}
                <div className="flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-2 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                    {tabs.map((tab) => {
                        const Icon = tab.icon;
                        const active = activeTab === tab.key;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => setActiveTab(tab.key)}
                                className={cn(
                                    'inline-flex cursor-pointer items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors',
                                    active
                                        ? 'bg-accent-600 text-white shadow-2xs'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white',
                                )}
                            >
                                <Icon className="h-4 w-4" />
                                <span>{tab.label}</span>
                            </button>
                        );
                    })}
                </div>

                {/* Tab 1: Perusahaan */}
                {activeTab === 'company' ? (
                    <form
                        onSubmit={submitCompany}
                        className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div className="space-y-4 lg:col-span-8">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <FormField label="Nama Perusahaan" htmlFor="company_name" required error={companyForm.errors.name}>
                                        <TextInput
                                            id="company_name"
                                            value={companyForm.data.name}
                                            disabled={!canEdit}
                                            hasError={Boolean(companyForm.errors.name)}
                                            onChange={(e) => companyForm.setData('name', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField label="Nama Badan Usaha" htmlFor="company_legal_name" error={companyForm.errors.legal_name}>
                                        <TextInput
                                            id="company_legal_name"
                                            value={companyForm.data.legal_name}
                                            disabled={!canEdit}
                                            placeholder="Contoh: PT Contoh Niaga Indonesia"
                                            hasError={Boolean(companyForm.errors.legal_name)}
                                            onChange={(e) => companyForm.setData('legal_name', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField label="Telepon" htmlFor="company_phone" error={companyForm.errors.phone}>
                                        <TextInput
                                            id="company_phone"
                                            value={companyForm.data.phone}
                                            disabled={!canEdit}
                                            placeholder="021-5550100"
                                            hasError={Boolean(companyForm.errors.phone)}
                                            onChange={(e) => companyForm.setData('phone', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField label="Email" htmlFor="company_email" error={companyForm.errors.email}>
                                        <TextInput
                                            id="company_email"
                                            type="email"
                                            value={companyForm.data.email}
                                            disabled={!canEdit}
                                            hasError={Boolean(companyForm.errors.email)}
                                            onChange={(e) => companyForm.setData('email', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField label="Kota" htmlFor="company_city" error={companyForm.errors.city}>
                                        <TextInput
                                            id="company_city"
                                            value={companyForm.data.city}
                                            disabled={!canEdit}
                                            hasError={Boolean(companyForm.errors.city)}
                                            onChange={(e) => companyForm.setData('city', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField label="NPWP" htmlFor="company_npwp" error={companyForm.errors.npwp}>
                                        <TextInput
                                            id="company_npwp"
                                            value={companyForm.data.npwp}
                                            disabled={!canEdit}
                                            hasError={Boolean(companyForm.errors.npwp)}
                                            onChange={(e) => companyForm.setData('npwp', e.target.value)}
                                        />
                                    </FormField>
                                </div>

                                <FormField label="Website" htmlFor="company_website" error={companyForm.errors.website}>
                                    <TextInput
                                        id="company_website"
                                        value={companyForm.data.website}
                                        disabled={!canEdit}
                                        placeholder="https://contoh.co.id"
                                        hasError={Boolean(companyForm.errors.website)}
                                        onChange={(e) => companyForm.setData('website', e.target.value)}
                                    />
                                </FormField>

                                <FormField label="Alamat Lengkap" htmlFor="company_address" error={companyForm.errors.address}>
                                    <TextareaInput
                                        id="company_address"
                                        value={companyForm.data.address}
                                        disabled={!canEdit}
                                        hasError={Boolean(companyForm.errors.address)}
                                        onChange={(e) => companyForm.setData('address', e.target.value)}
                                    />
                                </FormField>
                            </div>

                            {/* Logo Upload Panel */}
                            <div className="space-y-3 lg:col-span-4">
                                <p className="text-xs font-medium text-slate-600 dark:text-slate-300">Logo Perusahaan</p>
                                <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-5 text-center dark:border-slate-700 dark:bg-slate-950/50">
                                    {logoPreview ? (
                                        <img
                                            src={logoPreview}
                                            alt="Pratinjau logo perusahaan"
                                            className="h-28 w-28 rounded-xl border border-slate-200 bg-white object-contain p-2 shadow-2xs dark:border-slate-700"
                                        />
                                    ) : (
                                        <div className="flex h-28 w-28 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                            <ImageIcon className="h-8 w-8" />
                                        </div>
                                    )}

                                    <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                                        Format JPG, PNG, atau WebP. Maksimal 2 MB.
                                    </p>

                                    <input
                                        ref={logoInputRef}
                                        id="company_logo"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                        disabled={!canEdit}
                                        onChange={handleLogoChange}
                                        className="hidden"
                                    />

                                    <div className="mt-3 flex flex-wrap justify-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={!canEdit}
                                            onClick={() => logoInputRef.current?.click()}
                                        >
                                            <Upload className="h-3.5 w-3.5" />
                                            <span>Unggah Logo</span>
                                        </Button>

                                        {logoPreview ? (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={!canEdit}
                                                onClick={handleRemoveLogo}
                                                className="text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/40"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                                <span>Hapus</span>
                                            </Button>
                                        ) : null}
                                    </div>

                                    {companyForm.errors.logo ? (
                                        <p className="mt-2 text-xs text-red-600 dark:text-red-400">{companyForm.errors.logo}</p>
                                    ) : null}
                                </div>
                            </div>
                        </div>

                        {canEdit ? (
                            <div className="mt-6 flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                                <Button type="submit" loading={companyForm.processing}>
                                    Simpan Data Perusahaan
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}

                {/* Tab 2: Pengaturan Umum */}
                {activeTab === 'general' ? (
                    <form
                        onSubmit={submitGeneral}
                        className="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div className="space-y-5 lg:col-span-7">
                                <FormField
                                    label="Gudang Default"
                                    htmlFor="default_warehouse_id"
                                    required
                                    error={generalForm.errors.default_warehouse_id}
                                    hint="Digunakan sebagai gudang bawaan untuk transaksi dan akun tanpa gudang khusus."
                                >
                                    <SelectInput
                                        id="default_warehouse_id"
                                        value={generalForm.data.default_warehouse_id}
                                        disabled={!canEdit}
                                        hasError={Boolean(generalForm.errors.default_warehouse_id)}
                                        options={warehouses.map((wh) => ({
                                            value: String(wh.id),
                                            label: `${wh.code} - ${wh.name}`,
                                        }))}
                                        onChange={(e) => generalForm.setData('default_warehouse_id', e.target.value)}
                                    />
                                </FormField>

                                <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                                    <label className="flex cursor-pointer items-start gap-3">
                                        <input
                                            id="allow_negative_stock"
                                            type="checkbox"
                                            checked={generalForm.data.allow_negative_stock}
                                            disabled={!canEdit}
                                            onChange={(e) => generalForm.setData('allow_negative_stock', e.target.checked)}
                                            className="mt-0.5 h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-600"
                                        />
                                        <div>
                                            <span className="block text-sm font-medium text-slate-900 dark:text-slate-100">
                                                Izinkan Stok Minus
                                            </span>
                                            <span className="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                                Bawaan tidak diizinkan. Jika diaktifkan, penjualan atau mutasi keluar tetap bisa diposting saat stok gudang kurang.
                                            </span>
                                        </div>
                                    </label>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <FormField
                                        label="Satuan Pembulatan"
                                        htmlFor="pos_rounding_unit"
                                        required
                                        error={generalForm.errors.pos_rounding_unit}
                                    >
                                        <SelectInput
                                            id="pos_rounding_unit"
                                            value={generalForm.data.pos_rounding_unit}
                                            disabled={!canEdit}
                                            options={ROUNDING_UNIT_OPTIONS}
                                            hasError={Boolean(generalForm.errors.pos_rounding_unit)}
                                            onChange={(e) => generalForm.setData('pos_rounding_unit', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField
                                        label="Arah Pembulatan"
                                        htmlFor="pos_rounding_mode"
                                        required
                                        error={generalForm.errors.pos_rounding_mode}
                                    >
                                        <SelectInput
                                            id="pos_rounding_mode"
                                            value={generalForm.data.pos_rounding_mode}
                                            disabled={!canEdit}
                                            options={ROUNDING_MODE_OPTIONS}
                                            hasError={Boolean(generalForm.errors.pos_rounding_mode)}
                                            onChange={(e) =>
                                                generalForm.setData('pos_rounding_mode', e.target.value as 'nearest' | 'up' | 'down')
                                            }
                                        />
                                    </FormField>
                                </div>

                                <div className="rounded-lg border border-accent-border bg-accent-soft px-4 py-2.5 text-xs text-slate-700 dark:text-slate-200">
                                    Contoh pembulatan: {formatCurrency(roundingPreview.sampleAmount)} →{' '}
                                    <span className="font-semibold text-accent-600">{formatCurrency(roundingPreview.rounded)}</span>
                                </div>

                                <FormField
                                    label="Header Nota / Struk"
                                    htmlFor="receipt_header"
                                    error={generalForm.errors.receipt_header}
                                    hint="Ditampilkan di bagian atas struk di bawah nama dan alamat perusahaan."
                                >
                                    <TextareaInput
                                        id="receipt_header"
                                        value={generalForm.data.receipt_header}
                                        disabled={!canEdit}
                                        hasError={Boolean(generalForm.errors.receipt_header)}
                                        onChange={(e) => generalForm.setData('receipt_header', e.target.value)}
                                    />
                                </FormField>

                                <FormField
                                    label="Footer Nota / Struk"
                                    htmlFor="receipt_footer"
                                    error={generalForm.errors.receipt_footer}
                                    hint="Catatan penutup atau kebijakan retur pada bagian bawah struk."
                                >
                                    <TextareaInput
                                        id="receipt_footer"
                                        value={generalForm.data.receipt_footer}
                                        disabled={!canEdit}
                                        hasError={Boolean(generalForm.errors.receipt_footer)}
                                        onChange={(e) => generalForm.setData('receipt_footer', e.target.value)}
                                    />
                                </FormField>
                            </div>

                            {/* Receipt Preview */}
                            <div className="lg:col-span-5">
                                <p className="mb-2 text-xs font-medium text-slate-600 dark:text-slate-300">Pratinjau Teks Nota</p>
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-5 font-mono text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                                    <div className="text-center">
                                        <p className="font-bold uppercase">{companyForm.data.name || company.name}</p>
                                        {companyForm.data.address ? <p className="mt-0.5 text-[11px]">{companyForm.data.address}</p> : null}
                                        {companyForm.data.phone ? <p className="text-[11px]">Telp: {companyForm.data.phone}</p> : null}
                                    </div>
                                    <div className="my-3 border-t border-dashed border-slate-300 dark:border-slate-700" />
                                    {generalForm.data.receipt_header ? (
                                        <p className="whitespace-pre-line text-center text-[11px]">{generalForm.data.receipt_header}</p>
                                    ) : (
                                        <p className="text-center text-[11px] text-slate-400">(Header nota kosong)</p>
                                    )}
                                    <div className="my-3 border-t border-dashed border-slate-300 dark:border-slate-700" />
                                    <div className="flex justify-between text-[11px]">
                                        <span>Contoh Barang x 1</span>
                                        <span>{formatCurrency(roundingPreview.sampleAmount)}</span>
                                    </div>
                                    <div className="mt-1 flex justify-between text-[11px] font-bold">
                                        <span>Total</span>
                                        <span>{formatCurrency(roundingPreview.rounded)}</span>
                                    </div>
                                    <div className="my-3 border-t border-dashed border-slate-300 dark:border-slate-700" />
                                    {generalForm.data.receipt_footer ? (
                                        <p className="whitespace-pre-line text-center text-[11px]">{generalForm.data.receipt_footer}</p>
                                    ) : (
                                        <p className="text-center text-[11px] text-slate-400">(Footer nota kosong)</p>
                                    )}
                                </div>
                            </div>
                        </div>

                        {canEdit ? (
                            <div className="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                                <Button type="submit" loading={generalForm.processing}>
                                    Simpan Pengaturan Umum
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}

                {/* Tab 3: Tampilan & Tema */}
                {activeTab === 'appearance' ? (
                    <form
                        onSubmit={submitAppearance}
                        className="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div className="space-y-6 lg:col-span-7">
                                {/* Mode Gelap / Terang */}
                                <div className="space-y-2">
                                    <p className="text-xs font-medium text-slate-600 dark:text-slate-300">Mode Tampilan</p>
                                    <div className="grid grid-cols-2 gap-3">
                                        {[
                                            { value: 'light' as const, label: 'Mode Terang', icon: Sun },
                                            { value: 'dark' as const, label: 'Mode Gelap', icon: Moon },
                                        ].map((option) => {
                                            const Icon = option.icon;
                                            const active = appearanceForm.data.theme_mode === option.value;
                                            return (
                                                <button
                                                    key={option.value}
                                                    type="button"
                                                    disabled={!canEdit}
                                                    onClick={() => appearanceForm.setData('theme_mode', option.value)}
                                                    className={cn(
                                                        'flex cursor-pointer items-center justify-between rounded-xl border px-4 py-3 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-60',
                                                        active
                                                            ? 'border-accent-600 bg-accent-soft text-accent-600'
                                                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-800',
                                                    )}
                                                >
                                                    <span className="flex items-center gap-2.5">
                                                        <Icon className="h-4 w-4" />
                                                        <span>{option.label}</span>
                                                    </span>
                                                    {active ? <Check className="h-4 w-4" /> : null}
                                                </button>
                                            );
                                        })}
                                    </div>
                                    {appearanceForm.errors.theme_mode ? (
                                        <p className="text-xs text-red-600 dark:text-red-400">{appearanceForm.errors.theme_mode}</p>
                                    ) : null}
                                </div>

                                {/* Preset Tema Warna */}
                                <div className="space-y-2">
                                    <p className="text-xs font-medium text-slate-600 dark:text-slate-300">Tema Warna Utama</p>
                                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                        {THEME_COLOR_PRESETS.map((preset) => {
                                            const active = appearanceForm.data.theme_color === preset.value;
                                            return (
                                                <button
                                                    key={preset.value}
                                                    type="button"
                                                    disabled={!canEdit}
                                                    onClick={() => appearanceForm.setData('theme_color', preset.value)}
                                                    className={cn(
                                                        'flex cursor-pointer items-center justify-between rounded-xl border px-3 py-2.5 text-left text-xs font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-60',
                                                        active
                                                            ? 'border-accent-600 bg-accent-soft text-accent-600'
                                                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-800',
                                                    )}
                                                >
                                                    <span className="flex items-center gap-2">
                                                        <span
                                                            className="h-4 w-4 shrink-0 rounded-full border border-black/10"
                                                            style={{ backgroundColor: preset.swatch }}
                                                        />
                                                        <span>{preset.label}</span>
                                                    </span>
                                                    {active ? <Check className="h-3.5 w-3.5 shrink-0" /> : null}
                                                </button>
                                            );
                                        })}
                                    </div>
                                    {appearanceForm.errors.theme_color ? (
                                        <p className="text-xs text-red-600 dark:text-red-400">{appearanceForm.errors.theme_color}</p>
                                    ) : null}
                                </div>

                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    Tema warna dan mode gelap berlaku di seluruh aplikasi termasuk layar Kasir. Gambar background hanya diterapkan di aplikasi utama dan halaman login.
                                </p>
                            </div>

                            {/* Background Upload */}
                            <div className="space-y-3 lg:col-span-5">
                                <p className="text-xs font-medium text-slate-600 dark:text-slate-300">Gambar Background</p>
                                <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 text-center dark:border-slate-700 dark:bg-slate-950/50">
                                    {bgPreview ? (
                                        <div className="overflow-hidden rounded-lg border border-slate-200 dark:border-slate-700">
                                            <img
                                                src={bgPreview}
                                                alt="Pratinjau background aplikasi"
                                                className="h-40 w-full object-cover"
                                            />
                                        </div>
                                    ) : (
                                        <div className="flex h-40 flex-col items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                            <ImageIcon className="h-8 w-8" />
                                            <span className="mt-2 text-xs">Latar bawaan (polos)</span>
                                        </div>
                                    )}

                                    <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                                        Format JPG, PNG, atau WebP. Maksimal 4 MB.
                                    </p>

                                    <input
                                        ref={bgInputRef}
                                        id="appearance_background"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                        disabled={!canEdit}
                                        onChange={handleBackgroundChange}
                                        className="hidden"
                                    />

                                    <div className="mt-3 flex flex-wrap justify-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={!canEdit}
                                            onClick={() => bgInputRef.current?.click()}
                                        >
                                            <Upload className="h-3.5 w-3.5" />
                                            <span>Unggah Background</span>
                                        </Button>

                                        {bgPreview ? (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                disabled={!canEdit}
                                                onClick={handleRemoveBackground}
                                                className="text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/40"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                                <span>Hapus Background</span>
                                            </Button>
                                        ) : null}
                                    </div>

                                    {appearanceForm.errors.background ? (
                                        <p className="mt-2 text-xs text-red-600 dark:text-red-400">{appearanceForm.errors.background}</p>
                                    ) : null}
                                </div>
                            </div>
                        </div>

                        {canEdit ? (
                            <div className="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                                <Button type="submit" loading={appearanceForm.processing}>
                                    Simpan Tampilan
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}
            </div>
        </AppLayout>
    );
}
