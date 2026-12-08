<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpeningBalanceLine extends Model
{
    protected $fillable = [
        'stock_opening_balance_id',
        'item_id',
        'item_unit_id',
        'qty',
        'conversion_factor',
        'base_qty',
        'unit_cost',
        'total_cost',
        'serial_numbers_json',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:4',
            'conversion_factor' => 'decimal:4',
            'base_qty' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
            'serial_numbers_json' => 'array',
        ];
    }

    public function stockOpeningBalance(): BelongsTo
    {
        return $this->belongsTo(StockOpeningBalance::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function itemUnit(): BelongsTo
    {
        return $this->belongsTo(ItemUnit::class);
    }
}
