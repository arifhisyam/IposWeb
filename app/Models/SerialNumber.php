<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerialNumber extends Model
{
    protected $fillable = [
        'item_id',
        'serial_number',
        'warehouse_id',
        'status',
        'unit_cost',
        'received_at',
        'sold_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:4',
            'received_at' => 'datetime',
            'sold_at' => 'datetime',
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

    public function histories(): HasMany
    {
        return $this->hasMany(SerialHistory::class);
    }
}
