<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class PrivilegeGuard
{
    /**
     * Ensure the acting user is allowed to manage the target role.
     *
     * @throws AuthorizationException
     */
    public static function assertCanManageRole(User $actor, Role $role): void
    {
        if ($actor->is_super_admin) {
            return;
        }

        if ($role->isSuperAdminRole()) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mengelola grup akses super_admin.');
        }

        $actorCodes = $actor->permissionCodes();
        $roleCodes = $role->permissions()->pluck('code')->all();

        if (array_diff($roleCodes, $actorCodes) !== []) {
            throw new AuthorizationException('Anda tidak dapat mengubah grup akses yang memiliki hak lebih tinggi dari hak Anda.');
        }

        if (DecimalHelper::compare((string) $role->max_discount_percent, $actor->maxDiscountPercent(), 4) > 0) {
            throw new AuthorizationException('Anda tidak dapat mengelola grup akses dengan batas diskon melebihi batas Anda.');
        }
    }

    /**
     * Ensure the acting user holds all permissions and discount ceiling being assigned to a role.
     *
     * @param  list<string>  $permissionCodes
     *
     * @throws AuthorizationException
     */
    public static function assertCanAssignPermissionsAndDiscount(
        User $actor,
        array $permissionCodes,
        string $maxDiscountPercent,
    ): void {
        if ($actor->is_super_admin) {
            return;
        }

        $actorCodes = $actor->permissionCodes();
        $unauthorized = array_values(array_diff($permissionCodes, $actorCodes));

        if ($unauthorized !== []) {
            throw new AuthorizationException('Anda tidak dapat memberikan hak akses yang tidak Anda miliki.');
        }

        if (DecimalHelper::compare($maxDiscountPercent, $actor->maxDiscountPercent(), 4) > 0) {
            throw new AuthorizationException('Batas diskon tidak boleh melebihi batas diskon maksimal Anda.');
        }
    }

    /**
     * Ensure the acting user is allowed to manage the target user account.
     *
     * @throws AuthorizationException
     */
    public static function assertCanManageUser(User $actor, User $target): void
    {
        if ($actor->is_super_admin) {
            return;
        }

        if ($target->isProtectedSuperAdmin()) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mengelola akun Super Admin.');
        }

        $actorCodes = $actor->permissionCodes();
        $targetCodes = $target->permissionCodes();

        if (array_diff($targetCodes, $actorCodes) !== []) {
            throw new AuthorizationException('Anda tidak dapat mengelola pengguna yang memiliki hak akses lebih tinggi dari Anda.');
        }

        if (DecimalHelper::compare($target->maxDiscountPercent(), $actor->maxDiscountPercent(), 4) > 0) {
            throw new AuthorizationException('Anda tidak dapat mengelola pengguna dengan batas diskon lebih tinggi dari Anda.');
        }
    }

    /**
     * Ensure the acting user can assign the requested super admin flag, roles, and warehouses.
     *
     * @param  Collection<int, Role>  $roles
     * @param  list<int>  $warehouseIds
     *
     * @throws AuthorizationException
     */
    public static function assertCanAssignUserAccess(
        User $actor,
        bool $isSuperAdmin,
        Collection $roles,
        array $warehouseIds,
    ): void {
        if ($actor->is_super_admin) {
            return;
        }

        if ($isSuperAdmin) {
            throw new AuthorizationException('Hanya Super Admin yang dapat memberikan status Super Admin.');
        }

        $actorCodes = $actor->permissionCodes();
        $actorMaxDiscount = $actor->maxDiscountPercent();

        $roles->loadMissing('permissions:id,code');

        foreach ($roles as $role) {
            if ($role->isSuperAdminRole()) {
                throw new AuthorizationException('Hanya Super Admin yang dapat memberikan grup akses super_admin.');
            }

            $roleCodes = $role->permissions->pluck('code')->all();
            if (array_diff($roleCodes, $actorCodes) !== []) {
                throw new AuthorizationException("Anda tidak berhak memberikan grup akses '{$role->name}' karena memuat hak yang tidak Anda miliki.");
            }

            if (DecimalHelper::compare((string) $role->max_discount_percent, $actorMaxDiscount, 4) > 0) {
                throw new AuthorizationException("Anda tidak berhak memberikan grup akses '{$role->name}' karena batas diskonnya melebihi batas Anda.");
            }
        }

        foreach ($warehouseIds as $warehouseId) {
            if (! $actor->canAccessWarehouse((int) $warehouseId)) {
                throw new AuthorizationException('Anda tidak dapat memberikan akses gudang yang tidak Anda miliki.');
            }
        }
    }
}
