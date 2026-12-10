<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'customer_group_id',
        'code',
        'name',
        'phone',
        'email',
        'address',
        'city',
        'term_days',
        'credit_limit',
        'receivable_account_id',
        'notes',
        'is_active',
    ];

    protected $appends = ['is_general'];

    protected function casts(): array
    {
        return [
            'term_days' => 'integer',
            'credit_limit' => 'decimal:2',
            'point_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getIsGeneralAttribute(): bool
    {
        return $this->code === 'UMUM';
    }

    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function group(): BelongsTo
    {
        return $this->customerGroup();
    }

    public function receivableAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'receivable_account_id');
    }

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function pointEntries(): HasMany
    {
        return $this->hasMany(PointLedger::class);
    }

    public function pointRedemptions(): HasMany
    {
        return $this->hasMany(PointRedemption::class);
    }
}
