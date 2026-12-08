<?php

namespace App\Models;

use App\Support\DecimalHelper;
use App\Support\PermissionRegistry;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string>|null */
    private ?array $cachedPermissionCodes = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'is_active',
        'is_super_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'user_warehouse')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function defaultWarehouse(): ?Warehouse
    {
        $assigned = $this->warehouses()->where('warehouses.is_active', true)->wherePivot('is_default', true)->first()
            ?? $this->warehouses()->where('warehouses.is_active', true)->first();

        if ($assigned !== null) {
            return $assigned;
        }

        return $this->is_super_admin
            ? Warehouse::where('is_default', true)->where('is_active', true)->first()
            : null;
    }

    public function cashierShifts(): HasMany
    {
        return $this->hasMany(CashierShift::class);
    }

    public function clearPermissionCache(): void
    {
        $this->cachedPermissionCodes = null;
    }

    /**
     * All effective permission codes merged across the user's roles.
     *
     * @return list<string>
     */
    public function permissionCodes(): array
    {
        if ($this->is_super_admin) {
            return PermissionRegistry::codes();
        }

        if ($this->cachedPermissionCodes !== null) {
            return $this->cachedPermissionCodes;
        }

        $codes = Permission::query()
            ->whereHas('roles.users', fn ($query) => $query->where('users.id', $this->id))
            ->distinct()
            ->pluck('code')
            ->values()
            ->all();

        $this->cachedPermissionCodes = $codes;

        return $codes;
    }

    public function hasPermission(string $permissionCode): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        return in_array($permissionCode, $this->permissionCodes(), true);
    }

    /**
     * Check whether the user holds at least one of the given permissions.
     *
     * @param  list<string>  $permissionCodes
     */
    public function hasAnyPermission(array $permissionCodes): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        $granted = $this->permissionCodes();

        foreach ($permissionCodes as $code) {
            if (in_array($code, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    public function canViewCost(): bool
    {
        return $this->hasPermission(PermissionRegistry::SPECIAL_VIEW_COST);
    }

    public function canEditPrice(): bool
    {
        return $this->hasPermission(PermissionRegistry::SPECIAL_EDIT_PRICE);
    }

    public function canGiveDiscount(): bool
    {
        return $this->hasPermission(PermissionRegistry::SPECIAL_GIVE_DISCOUNT);
    }

    public function canSellBelowCost(): bool
    {
        return $this->hasPermission(PermissionRegistry::SPECIAL_SELL_BELOW_COST);
    }

    public function maxDiscountPercent(): string
    {
        if ($this->is_super_admin) {
            return '100.0000';
        }

        $roles = $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('code', PermissionRegistry::SPECIAL_GIVE_DISCOUNT))
            ->get(['roles.id', 'roles.max_discount_percent']);

        $highest = '0.0000';
        foreach ($roles as $role) {
            $highest = DecimalHelper::max($highest, (string) $role->max_discount_percent, 4);
        }

        return $highest;
    }

    /**
     * Warehouse IDs this user is allowed to access.
     *
     * @return list<int>
     */
    public function accessibleWarehouseIds(): array
    {
        if ($this->is_super_admin) {
            return Warehouse::query()
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        return $this->warehouses()
            ->pluck('warehouses.id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function canAccessWarehouse(int $warehouseId): bool
    {
        if ($this->is_super_admin) {
            return Warehouse::query()->whereKey($warehouseId)->where('is_active', true)->exists();
        }

        return $this->warehouses()->whereKey($warehouseId)->exists();
    }

    public function isProtectedSuperAdmin(): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        return $this->roles()->where('code', Role::CODE_SUPER_ADMIN)->exists();
    }
}
