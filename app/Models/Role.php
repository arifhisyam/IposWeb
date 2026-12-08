<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const CODE_SUPER_ADMIN = 'super_admin';

    protected $fillable = [
        'code',
        'name',
        'description',
        'max_discount_percent',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'max_discount_percent' => 'decimal:4',
            'is_system' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role');
    }

    public function isSuperAdminRole(): bool
    {
        return $this->code === self::CODE_SUPER_ADMIN;
    }
}
