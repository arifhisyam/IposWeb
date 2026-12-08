<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAssembly extends Model
{
    protected $fillable = [
        'doc_number',
        'doc_date',
        'warehouse_id',
        'assembly_type',
        'assembly_item_id',
        'item_unit_id',
        'qty',
        'conversion_factor',
        'base_qty',
        'unit_cost',
        'total_cost',
        'extra_cost',
        'status',
        'notes',
        'journal_id',
        'posted_at',
        'posted_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'doc_date' => 'date',
            'qty' => 'decimal:4',
            'conversion_factor' => 'decimal:4',
            'base_qty' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
            'extra_cost' => 'decimal:2',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function assemblyItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'assembly_item_id');
    }

    public function itemUnit(): BelongsTo
    {
        return $this->belongsTo(ItemUnit::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockAssemblyLine::class);
    }
}
