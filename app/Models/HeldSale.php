<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeldSale extends Model
{
    protected $fillable = [
        'hold_code',
        'user_id',
        'warehouse_id',
        'customer_id',
        'label',
        'payload_json',
        'grand_total',
        'held_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'grand_total' => 'decimal:2',
            'held_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
