<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointLedger extends Model
{
    protected $table = 'point_ledger';

    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'movement_date',
        'direction',
        'source_type',
        'source_id',
        'points',
        'remaining_points',
        'balance_after',
        'expires_at',
        'notes',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'datetime',
            'points' => 'decimal:2',
            'remaining_points' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
