<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameLine extends Model
{
    protected $fillable = [
        'stock_opname_id',
        'item_id',
        'system_qty',
        'counted_qty',
        'diff_qty',
        'unit_cost',
        'diff_value',
        'serial_numbers_json',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'system_qty' => 'decimal:4',
            'counted_qty' => 'decimal:4',
            'diff_qty' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'diff_value' => 'decimal:2',
            'serial_numbers_json' => 'array',
        ];
    }

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
