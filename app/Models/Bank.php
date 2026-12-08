<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bank extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'account_number',
        'account_holder',
        'account_id',
        'card_fee_percent',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'card_fee_percent' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
