import { type AppearanceSettings } from '@/lib/theme';

export interface RoleSummary {
    id: number;
    code: string;
    name: string;
}

export interface WarehouseSummary {
    id: number;
    code: string;
    name: string;
    is_default?: boolean;
}

export interface CompanySummary {
    name: string;
    address: string | null;
    phone: string | null;
    logo_url: string | null;
    receipt_header: string | null;
    receipt_footer: string | null;
}

export interface GeneralSettingsSummary {
    default_warehouse_id: number | null;
    default_warehouse_name: string | null;
    allow_negative_stock: boolean;
    pos_rounding_unit: number;
    pos_rounding_mode: 'nearest' | 'up' | 'down';
}

export interface User {
    id: number;
    username: string;
    name: string;
    email: string | null;
    is_active: boolean;
    is_super_admin: boolean;
    role_label: string;
    warehouse_label: string;
    roles: RoleSummary[];
    warehouses: WarehouseSummary[];
    default_warehouse: WarehouseSummary | null;
    permissions: string[];
    max_discount_percent: string;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
    info?: string | null;
}

export interface SharedData {
    name: string;
    company: CompanySummary;
    generalSettings: GeneralSettingsSummary;
    appearance: AppearanceSettings;
    auth: {
        user: User | null;
    };
    flash: FlashMessages;
    [key: string]: unknown;
}

export interface PaginatedMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}
