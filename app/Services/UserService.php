<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Support\PrivilegeGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Create a new user with roles and warehouse assignments.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $roleIds = $this->normalizeIds($data['role_ids'] ?? []);
            $warehouseIds = $this->normalizeIds($data['warehouse_ids'] ?? []);
            $defaultWarehouseId = isset($data['default_warehouse_id']) && $data['default_warehouse_id'] !== null
                ? (int) $data['default_warehouse_id']
                : null;
            $isSuperAdmin = (bool) ($data['is_super_admin'] ?? false);

            $roles = Role::query()->whereIn('id', $roleIds)->get();

            PrivilegeGuard::assertCanAssignUserAccess($actor, $isSuperAdmin, $roles, $warehouseIds);

            $user = User::create([
                'username' => trim((string) $data['username']),
                'name' => trim((string) $data['name']),
                'email' => isset($data['email']) && trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null,
                'password' => (string) $data['password'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_super_admin' => $isSuperAdmin,
            ]);

            $user->roles()->sync($roleIds);
            $this->syncWarehouses($user, $warehouseIds, $defaultWarehouseId);

            $snapshot = $this->snapshot($user->fresh(['roles', 'warehouses']));

            $this->auditLogService->record(
                action: 'user.create',
                auditable: $user,
                summary: "Menambahkan pengguna {$user->username} ({$user->name})",
                oldValues: null,
                newValues: $snapshot,
                actor: $actor,
            );

            return $user->load(['roles', 'warehouses']);
        });
    }

    /**
     * Update an existing user's profile, roles, and warehouse assignments.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            PrivilegeGuard::assertCanManageUser($actor, $lockedUser);

            $roleIds = $this->normalizeIds($data['role_ids'] ?? []);
            $warehouseIds = $this->normalizeIds($data['warehouse_ids'] ?? []);
            $defaultWarehouseId = isset($data['default_warehouse_id']) && $data['default_warehouse_id'] !== null
                ? (int) $data['default_warehouse_id']
                : null;
            $isSuperAdmin = array_key_exists('is_super_admin', $data)
                ? (bool) $data['is_super_admin']
                : $lockedUser->is_super_admin;
            $isActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $lockedUser->is_active;

            $roles = Role::query()->whereIn('id', $roleIds)->get();

            PrivilegeGuard::assertCanAssignUserAccess($actor, $isSuperAdmin, $roles, $warehouseIds);

            if ($actor->id === $lockedUser->id && ! $isActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            if ($lockedUser->is_super_admin && (! $isSuperAdmin || ! $isActive)) {
                $this->ensureAnotherActiveSuperAdminExists($lockedUser->id);
            }

            $oldSnapshot = $this->snapshot($lockedUser->load(['roles', 'warehouses']));

            $lockedUser->update([
                'username' => trim((string) $data['username']),
                'name' => trim((string) $data['name']),
                'email' => isset($data['email']) && trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null,
                'is_active' => $isActive,
                'is_super_admin' => $isSuperAdmin,
            ]);

            $lockedUser->roles()->sync($roleIds);
            $lockedUser->clearPermissionCache();
            $this->syncWarehouses($lockedUser, $warehouseIds, $defaultWarehouseId);

            if (! $lockedUser->is_active) {
                $this->invalidateUserSessions($lockedUser->id);
            }

            $newSnapshot = $this->snapshot($lockedUser->fresh(['roles', 'warehouses']));

            $this->auditLogService->record(
                action: 'user.update',
                auditable: $lockedUser,
                summary: "Mengubah data pengguna {$lockedUser->username} ({$lockedUser->name})",
                oldValues: $oldSnapshot,
                newValues: $newSnapshot,
                actor: $actor,
            );

            return $lockedUser->load(['roles', 'warehouses']);
        });
    }

    /**
     * Reset a user's password and invalidate active sessions.
     */
    public function resetPassword(User $user, string $newPassword, User $actor): User
    {
        return DB::transaction(function () use ($user, $newPassword, $actor): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            PrivilegeGuard::assertCanManageUser($actor, $lockedUser);

            $lockedUser->update([
                'password' => $newPassword,
            ]);

            if ($actor->id !== $lockedUser->id) {
                $this->invalidateUserSessions($lockedUser->id);
            }

            $this->auditLogService->record(
                action: 'user.reset_password',
                auditable: $lockedUser,
                summary: "Mereset password pengguna {$lockedUser->username}",
                oldValues: null,
                newValues: ['username' => $lockedUser->username, 'password_reset' => true],
                actor: $actor,
            );

            return $lockedUser;
        });
    }

    /**
     * Activate or deactivate a user account.
     */
    public function toggleActive(User $user, bool $isActive, User $actor): User
    {
        return DB::transaction(function () use ($user, $isActive, $actor): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            PrivilegeGuard::assertCanManageUser($actor, $lockedUser);

            if ($actor->id === $lockedUser->id && ! $isActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            if ($lockedUser->is_super_admin && ! $isActive) {
                $this->ensureAnotherActiveSuperAdminExists($lockedUser->id);
            }

            $oldActive = $lockedUser->is_active;

            $lockedUser->update([
                'is_active' => $isActive,
            ]);

            if (! $isActive) {
                $this->invalidateUserSessions($lockedUser->id);
            }

            $this->auditLogService->record(
                action: $isActive ? 'user.activate' : 'user.deactivate',
                auditable: $lockedUser,
                summary: ($isActive ? 'Mengaktifkan' : 'Menonaktifkan')." pengguna {$lockedUser->username}",
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => $isActive],
                actor: $actor,
            );

            return $lockedUser;
        });
    }

    /**
     * @param  list<int>  $warehouseIds
     */
    private function syncWarehouses(User $user, array $warehouseIds, ?int $defaultWarehouseId): void
    {
        if ($warehouseIds === []) {
            $user->warehouses()->sync([]);

            return;
        }

        $resolvedDefault = $defaultWarehouseId !== null && in_array($defaultWarehouseId, $warehouseIds, true)
            ? $defaultWarehouseId
            : $warehouseIds[0];

        $syncData = [];
        foreach ($warehouseIds as $warehouseId) {
            $syncData[$warehouseId] = ['is_default' => $warehouseId === $resolvedDefault];
        }

        $user->warehouses()->sync($syncData);
    }

    private function ensureAnotherActiveSuperAdminExists(int $excludingUserId): void
    {
        $otherActive = User::query()
            ->where('id', '!=', $excludingUserId)
            ->where('is_super_admin', true)
            ->where('is_active', true)
            ->lockForUpdate()
            ->exists();

        if (! $otherActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Minimal harus ada satu akun Super Admin yang aktif.',
            ]);
        }
    }

    private function invalidateUserSessions(int $userId): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->delete();
        }
    }

    /**
     * @param  array<int|string, mixed>  $ids
     * @return list<int>
     */
    private function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_map(fn ($id) => (int) $id, $ids)));
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return [
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'is_super_admin' => $user->is_super_admin,
            'roles' => $user->roles->pluck('code')->values()->all(),
            'warehouses' => $user->warehouses->map(fn ($wh) => [
                'code' => $wh->code,
                'is_default' => (bool) $wh->pivot->is_default,
            ])->values()->all(),
        ];
    }
}
