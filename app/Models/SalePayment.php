<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePayment extends Model
{
    protected $fillable = [
        'sale_id',
        'payment_method',
        'bank_id',
        'down_payment_id',
        'amount',
        'tendered_amount',
        'card_fee_percent',
        'card_fee_amount',
        'point_used',
        'reference_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'tendered_amount' => 'decimal:2',
            'card_fee_percent' => 'decimal:4',
            'card_fee_amount' => 'decimal:2',
            'point_used' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function downPayment(): BelongsTo
    {
        return $this->belongsTo(DownPayment::class);
    }
}
