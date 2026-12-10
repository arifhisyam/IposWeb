<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerialNumber extends Model
{
    public const STATUS_IN_STOCK = 'in_stock';

    public const STATUS_SOLD = 'sold';

    public const STATUS_RETURNED_TO_SUPPLIER = 'returned_to_supplier';

    public const STATUS_ADJUSTED_OUT = 'adjusted_out';

    public const STATUS_ASSEMBLED_OUT = 'assembled_out';

    public const STATUSES = [
        self::STATUS_IN_STOCK,
        self::STATUS_SOLD,
        self::STATUS_RETURNED_TO_SUPPLIER,
        self::STATUS_ADJUSTED_OUT,
        self::STATUS_ASSEMBLED_OUT,
    ];

    public const STATUS_LABELS = [
        self::STATUS_IN_STOCK => 'Tersedia',
        self::STATUS_SOLD => 'Terjual',
        self::STATUS_RETURNED_TO_SUPPLIER => 'Diretur ke supplier',
        self::STATUS_ADJUSTED_OUT => 'Keluar (penyesuaian)',
        self::STATUS_ASSEMBLED_OUT => 'Dirakit',
    ];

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
