export interface User {
    id: number;
    username: string;
    name: string;
    email: string | null;
    is_active: boolean;
    is_super_admin: boolean;
    role_label: string;
    warehouse_label: string;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
    info?: string | null;
}

export interface SharedData {
    name: string;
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
