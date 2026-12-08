<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ResetUserPasswordRequest;
use App\Http\Requests\Settings\StoreUserRequest;
use App\Http\Requests\Settings\ToggleUserStatusRequest;
use App\Http\Requests\Settings\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\UserService;
use App\Support\PrivilegeGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $roleId = $request->query('role_id');
        $sort = (string) $request->query('sort', 'username');
        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $allowedSorts = ['username', 'name', 'email', 'is_active', 'created_at'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'username';
        }

        $query = User::query()
            ->with(['roles:id,code,name,max_discount_percent', 'warehouses:id,code,name']);

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($roleId !== null && $roleId !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', (int) $roleId));
        }

        $paginator = $query
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $rows = $paginator->getCollection()->map(function (User $row) use ($actor): array {
            $canManage = true;
            try {
                PrivilegeGuard::assertCanManageUser($actor, $row);
            } catch (AuthorizationException) {
                $canManage = false;
            }

            $defaultWh = $row->warehouses->first(fn ($wh) => (bool) $wh->pivot->is_default) ?? $row->warehouses->first();

            return [
                'id' => $row->id,
                'username' => $row->username,
                'name' => $row->name,
                'email' => $row->email,
                'is_active' => $row->is_active,
                'is_super_admin' => $row->is_super_admin,
                'created_at' => $row->created_at?->toIso8601String(),
                'roles' => $row->roles->map(fn (Role $r) => [
                    'id' => $r->id,
                    'code' => $r->code,
                    'name' => $r->name,
                ])->values()->all(),
                'warehouses' => $row->warehouses->map(fn (Warehouse $wh) => [
                    'id' => $wh->id,
                    'code' => $wh->code,
                    'name' => $wh->name,
                    'is_default' => (bool) $wh->pivot->is_default,
                ])->values()->all(),
                'default_warehouse_id' => $defaultWh?->id,
                'can_manage' => $canManage,
                'is_self' => $actor->id === $row->id,
            ];
        })->values()->all();

        $allRoles = Role::query()
            ->with('permissions:id,code')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->map(function (Role $role) use ($actor): array {
                $canAssign = true;
                try {
                    PrivilegeGuard::assertCanAssignUserAccess($actor, false, collect([$role]), []);
                } catch (AuthorizationException) {
                    $canAssign = false;
                }

                return [
                    'id' => $role->id,
                    'code' => $role->code,
                    'name' => $role->name,
                    'max_discount_percent' => (string) $role->max_discount_percent,
                    'is_system' => $role->is_system,
                    'can_assign' => $canAssign,
                ];
            })->values()->all();

        $accessibleWarehouses = ($actor->is_super_admin
            ? Warehouse::query()->where('is_active', true)
            : $actor->warehouses()->where('warehouses.is_active', true)
        )
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['warehouses.id', 'warehouses.code', 'warehouses.name'])
            ->map(fn (Warehouse $wh) => [
                'id' => $wh->id,
                'code' => $wh->code,
                'name' => $wh->name,
            ])->values()->all();

        return Inertia::render('settings/users/index', [
            'users' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'role_id' => $roleId ? (string) $roleId : '',
                'sort' => $sort,
                'direction' => $direction,
            ],
            'roles' => $allRoles,
            'warehouses' => $accessibleWarehouses,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $user = $this->userService->create($request->validated(), $actor);

        return redirect()
            ->route('settings.users.index')
            ->with('success', "Pengguna {$user->username} berhasil ditambahkan.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->userService->update($user, $request->validated(), $actor);

        return redirect()
            ->route('settings.users.index')
            ->with('success', "Data pengguna {$updated->username} berhasil diperbarui.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->userService->resetPassword($user, (string) $request->validated('password'), $actor);

        return redirect()
            ->route('settings.users.index')
            ->with('success', "Password pengguna {$user->username} berhasil direset.");
    }

    public function toggleStatus(ToggleUserStatusRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $isActive = (bool) $request->validated('is_active');
        $updated = $this->userService->toggleActive($user, $isActive, $actor);

        $verb = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('settings.users.index')
            ->with('success', "Pengguna {$updated->username} berhasil {$verb}.");
    }
}
