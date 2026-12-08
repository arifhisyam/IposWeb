<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemUnit extends Model
{
    protected $fillable = [
        'item_id',
        'unit_id',
        'conversion_factor',
        'barcode',
        'sku',
        'is_base',
        'is_default_purchase',
        'is_default_sale',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:4',
            'is_base' => 'boolean',
            'is_default_purchase' => 'boolean',
            'is_default_sale' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ItemPrice::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(ItemDiscount::class);
    }
}
