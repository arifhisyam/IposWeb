<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'movement_date',
        'item_id',
        'warehouse_id',
        'direction',
        'source_type',
        'source_id',
        'source_line_id',
        'doc_number',
        'qty',
        'unit_cost',
        'total_cost',
        'balance_qty_after',
        'avg_cost_after',
        'is_reversal',
        'reversed_movement_id',
        'notes',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'datetime',
            'qty' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
            'balance_qty_after' => 'decimal:4',
            'avg_cost_after' => 'decimal:4',
            'is_reversal' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function reversedMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'reversed_movement_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
