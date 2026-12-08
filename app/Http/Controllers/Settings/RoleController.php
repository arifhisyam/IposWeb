<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreRoleRequest;
use App\Http\Requests\Settings\UpdateRoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use App\Support\PermissionRegistry;
use App\Support\PrivilegeGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $roles = Role::query()
            ->with('permissions:id,code')
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('id')
            ->get()
            ->map(function (Role $role) use ($actor): array {
                $canManage = true;
                try {
                    PrivilegeGuard::assertCanManageRole($actor, $role);
                } catch (AuthorizationException) {
                    $canManage = false;
                }

                return [
                    'id' => $role->id,
                    'code' => $role->code,
                    'name' => $role->name,
                    'description' => $role->description,
                    'max_discount_percent' => (string) $role->max_discount_percent,
                    'is_system' => $role->is_system,
                    'users_count' => $role->users_count,
                    'permission_codes' => $role->permissions->pluck('code')->values()->all(),
                    'can_manage' => $canManage,
                    'can_delete' => $canManage && ! $role->is_system && $role->users_count === 0,
                ];
            })->values()->all();

        return Inertia::render('settings/roles/index', [
            'roles' => $roles,
            'matrixMenus' => PermissionRegistry::menus(),
            'specialPermissions' => PermissionRegistry::specialPermissions(),
            'actions' => PermissionRegistry::ACTIONS,
            'actorMaxDiscount' => $actor->maxDiscountPercent(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $role = $this->roleService->create($request->validated(), $actor);

        return redirect()
            ->route('settings.roles.index')
            ->with('success', "Grup akses {$role->name} berhasil dibuat.");
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->roleService->update($role, $request->validated(), $actor);

        return redirect()
            ->route('settings.roles.index')
            ->with('success', "Grup akses {$updated->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->hasPermission('settings.roles.edit')) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus grup akses.');
        }

        $roleName = $role->name;
        $this->roleService->delete($role, $actor);

        return redirect()
            ->route('settings.roles.index')
            ->with('success', "Grup akses {$roleName} berhasil dihapus.");
    }
}
