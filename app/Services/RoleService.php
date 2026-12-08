<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\DecimalHelper;
use App\Support\PermissionRegistry;
use App\Support\PrivilegeGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Create a custom role with permissions and discount ceiling.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Role
    {
        return DB::transaction(function () use ($data, $actor): Role {
            $permissionCodes = $this->normalizePermissionCodes($data['permission_codes'] ?? []);
            $maxDiscountPercent = $this->resolveMaxDiscount(
                $permissionCodes,
                (string) ($data['max_discount_percent'] ?? '0'),
            );

            PrivilegeGuard::assertCanAssignPermissionsAndDiscount($actor, $permissionCodes, $maxDiscountPercent);

            $role = Role::create([
                'code' => strtolower(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'max_discount_percent' => $maxDiscountPercent,
                'is_system' => false,
            ]);

            $permissionIds = Permission::query()->whereIn('code', $permissionCodes)->pluck('id')->all();
            $role->permissions()->sync($permissionIds);

            $this->auditLogService->record(
                action: 'role.create',
                auditable: $role,
                summary: "Menambahkan grup akses {$role->name} ({$role->code})",
                oldValues: null,
                newValues: $this->snapshot($role->fresh('permissions')),
                actor: $actor,
            );

            return $role->load('permissions');
        });
    }

    /**
     * Update an existing role's metadata, discount ceiling, and permissions.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data, User $actor): Role
    {
        return DB::transaction(function () use ($role, $data, $actor): Role {
            $lockedRole = Role::query()->whereKey($role->id)->lockForUpdate()->firstOrFail();

            PrivilegeGuard::assertCanManageRole($actor, $lockedRole);

            $permissionCodes = $this->normalizePermissionCodes($data['permission_codes'] ?? []);
            $maxDiscountPercent = $this->resolveMaxDiscount(
                $permissionCodes,
                (string) ($data['max_discount_percent'] ?? '0'),
            );

            PrivilegeGuard::assertCanAssignPermissionsAndDiscount($actor, $permissionCodes, $maxDiscountPercent);

            if ($lockedRole->isSuperAdminRole()) {
                $permissionCodes = PermissionRegistry::codes();
                $maxDiscountPercent = '100.0000';
            }

            $oldSnapshot = $this->snapshot($lockedRole->load('permissions'));

            $lockedRole->update([
                'name' => trim((string) $data['name']),
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'max_discount_percent' => $maxDiscountPercent,
            ]);

            $permissionIds = Permission::query()->whereIn('code', $permissionCodes)->pluck('id')->all();
            $lockedRole->permissions()->sync($permissionIds);

            $newSnapshot = $this->snapshot($lockedRole->fresh('permissions'));

            $this->auditLogService->record(
                action: 'role.update',
                auditable: $lockedRole,
                summary: "Mengubah grup akses {$lockedRole->name} ({$lockedRole->code})",
                oldValues: $oldSnapshot,
                newValues: $newSnapshot,
                actor: $actor,
            );

            return $lockedRole->load('permissions');
        });
    }

    /**
     * Delete a custom role that has no assigned users.
     */
    public function delete(Role $role, User $actor): void
    {
        DB::transaction(function () use ($role, $actor): void {
            $lockedRole = Role::query()->whereKey($role->id)->lockForUpdate()->firstOrFail();

            PrivilegeGuard::assertCanManageRole($actor, $lockedRole);

            if ($lockedRole->is_system) {
                throw ValidationException::withMessages([
                    'role' => 'Grup akses bawaan sistem tidak dapat dihapus.',
                ]);
            }

            if ($lockedRole->users()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Grup akses masih digunakan oleh pengguna dan tidak dapat dihapus.',
                ]);
            }

            $oldSnapshot = $this->snapshot($lockedRole->load('permissions'));
            $roleName = $lockedRole->name;
            $roleCode = $lockedRole->code;
            $roleId = $lockedRole->id;

            $lockedRole->permissions()->detach();
            $lockedRole->delete();

            $this->auditLogService->record(
                action: 'role.delete',
                auditable: Role::class,
                summary: "Menghapus grup akses {$roleName} ({$roleCode})",
                oldValues: array_merge(['id' => $roleId], $oldSnapshot),
                newValues: null,
                actor: $actor,
            );
        });
    }

    /**
     * @param  array<int|string, mixed>  $codes
     * @return list<string>
     */
    private function normalizePermissionCodes(array $codes): array
    {
        $validSet = array_flip(PermissionRegistry::codes());
        $clean = [];

        foreach ($codes as $code) {
            $str = (string) $code;
            if (isset($validSet[$str])) {
                $clean[$str] = true;
            }
        }

        return array_keys($clean);
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    private function resolveMaxDiscount(array $permissionCodes, string $rawLimit): string
    {
        if (! in_array(PermissionRegistry::SPECIAL_GIVE_DISCOUNT, $permissionCodes, true)) {
            return '0.0000';
        }

        $normalized = DecimalHelper::normalize($rawLimit, 4);
        if (DecimalHelper::compare($normalized, '0', 4) < 0) {
            return '0.0000';
        }

        if (DecimalHelper::compare($normalized, '100', 4) > 0) {
            return '100.0000';
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Role $role): array
    {
        return [
            'code' => $role->code,
            'name' => $role->name,
            'description' => $role->description,
            'max_discount_percent' => (string) $role->max_discount_percent,
            'is_system' => $role->is_system,
            'permissions' => $role->permissions->pluck('code')->sort()->values()->all(),
        ];
    }
}
