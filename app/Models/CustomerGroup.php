<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerGroup extends Model
{
    protected $fillable = [
        'code',
        'name',
        'price_level',
        'discount_percent',
        'description',
        'is_active',
    ];

    protected $appends = ['is_system'];

    protected function casts(): array
    {
        return [
            'price_level' => 'integer',
            'discount_percent' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function getIsSystemAttribute(): bool
    {
        return $this->code === 'UMUM';
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function itemDiscounts(): HasMany
    {
        return $this->hasMany(ItemDiscount::class);
    }

    public function pointRules(): HasMany
    {
        return $this->hasMany(PointRule::class);
    }
}
