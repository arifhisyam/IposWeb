import { type SharedData, type User } from '@/types';
import { usePage } from '@inertiajs/react';

export const SPECIAL_PERMISSIONS = {
    VIEW_COST: 'special.view_cost',
    EDIT_PRICE: 'special.edit_price',
    GIVE_DISCOUNT: 'special.give_discount',
    SELL_BELOW_COST: 'special.sell_below_cost',
} as const;

export function hasPermission(user: User | null | undefined, code?: string): boolean {
    if (!user) {
        return false;
    }

    if (!code) {
        return true;
    }

    if (user.is_super_admin) {
        return true;
    }

    return user.permissions.includes(code);
}

export function hasAnyPermission(user: User | null | undefined, codes: string[]): boolean {
    if (!user) {
        return false;
    }

    if (codes.length === 0) {
        return true;
    }

    if (user.is_super_admin) {
        return true;
    }

    return codes.some((code) => user.permissions.includes(code));
}

export function canAccessWarehouse(user: User | null | undefined, warehouseId: number): boolean {
    if (!user) {
        return false;
    }

    if (user.is_super_admin) {
        return true;
    }

    return user.warehouses.some((wh) => wh.id === warehouseId);
}

export function usePermission() {
    const { auth } = usePage<SharedData>().props;
    const user = auth.user;

    return {
        user,
        can: (code?: string) => hasPermission(user, code),
        canAny: (codes: string[]) => hasAnyPermission(user, codes),
        canViewCost: () => hasPermission(user, SPECIAL_PERMISSIONS.VIEW_COST),
        canEditPrice: () => hasPermission(user, SPECIAL_PERMISSIONS.EDIT_PRICE),
        canGiveDiscount: () => hasPermission(user, SPECIAL_PERMISSIONS.GIVE_DISCOUNT),
        canSellBelowCost: () => hasPermission(user, SPECIAL_PERMISSIONS.SELL_BELOW_COST),
        canAccessWarehouse: (warehouseId: number) => canAccessWarehouse(user, warehouseId),
        maxDiscountPercent: user?.max_discount_percent ?? '0.0000',
        isSuperAdmin: Boolean(user?.is_super_admin),
    };
}
