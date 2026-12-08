<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAssemblyLine extends Model
{
    protected $fillable = [
        'stock_assembly_id',
        'component_item_id',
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

    public function stockAssembly(): BelongsTo
    {
        return $this->belongsTo(StockAssembly::class);
    }

    public function componentItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'component_item_id');
    }

    public function itemUnit(): BelongsTo
    {
        return $this->belongsTo(ItemUnit::class);
    }
}
