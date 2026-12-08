<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransactionLine extends Model
{
    protected $fillable = [
        'cash_transaction_id',
        'line_no',
        'account_id',
        'amount',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'line_no' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function cashTransaction(): BelongsTo
    {
        return $this->belongsTo(CashTransaction::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
