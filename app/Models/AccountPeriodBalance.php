<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountPeriodBalance extends Model
{
    protected $fillable = [
        'period_id',
        'account_id',
        'opening',
        'debit',
        'credit',
        'closing',
    ];

    protected function casts(): array
    {
        return [
            'opening' => 'decimal:2',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'closing' => 'decimal:2',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
