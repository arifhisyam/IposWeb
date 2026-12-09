<?php

namespace App\Http\Middleware;

use App\Models\Warehouse;
use App\Services\GeneralSettingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $userPayload = null;
        if ($user !== null) {
            $roles = $user->roles()
                ->orderBy('name')
                ->get(['roles.id', 'roles.code', 'roles.name', 'roles.max_discount_percent']);

            $warehouses = $user->is_super_admin
                ? Warehouse::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(['id', 'code', 'name', 'is_default'])
                : $user->warehouses()->where('warehouses.is_active', true)->orderByPivot('is_default', 'desc')->orderBy('warehouses.name')->get(['warehouses.id', 'warehouses.code', 'warehouses.name']);

            $defaultWarehouse = $user->defaultWarehouse();

            $roleLabel = $user->is_super_admin
                ? 'Super Admin'
                : ($roles->isNotEmpty() ? $roles->pluck('name')->implode(', ') : 'Tanpa Grup');

            $warehouseLabel = $defaultWarehouse?->name
                ?? ($user->is_super_admin ? 'Semua Gudang' : 'Belum Ada Gudang');

            $userPayload = [
                'id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'is_super_admin' => $user->is_super_admin,
                'role_label' => $roleLabel,
                'warehouse_label' => $warehouseLabel,
                'roles' => $roles->map(fn ($role) => [
                    'id' => $role->id,
                    'code' => $role->code,
                    'name' => $role->name,
                ])->values()->all(),
                'warehouses' => $warehouses->map(fn ($wh) => [
                    'id' => $wh->id,
                    'code' => $wh->code,
                    'name' => $wh->name,
                    'is_default' => $defaultWarehouse !== null && $defaultWarehouse->id === $wh->id,
                ])->values()->all(),
                'default_warehouse' => $defaultWarehouse ? [
                    'id' => $defaultWarehouse->id,
                    'code' => $defaultWarehouse->code,
                    'name' => $defaultWarehouse->name,
                ] : null,
                'permissions' => $user->permissionCodes(),
                'max_discount_percent' => $user->maxDiscountPercent(),
            ];
        }

        $shared = app(GeneralSettingService::class)->getSharedPayload();

        return [
            ...parent::share($request),
            'name' => config('app.name', 'IPOS 4.0'),
            'company' => $shared['company'],
            'generalSettings' => $shared['general'],
            'appearance' => $shared['appearance'],
            'auth' => [
                'user' => $userPayload,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}
