<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPrice extends Model
{
    protected $fillable = [
        'item_id',
        'item_unit_id',
        'price_level',
        'min_qty',
        'sale_price',
        'margin_percent',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_level' => 'integer',
            'min_qty' => 'decimal:4',
            'sale_price' => 'decimal:2',
            'margin_percent' => 'decimal:4',
            'is_active' => 'boolean',
        ];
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
