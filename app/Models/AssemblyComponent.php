<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyComponent extends Model
{
    protected $fillable = [
        'assembly_item_id',
        'component_item_id',
        'component_unit_id',
        'qty',
        'base_qty',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:4',
            'base_qty' => 'decimal:4',
            'sort_order' => 'integer',
        ];
    }

    public function assemblyItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'assembly_item_id');
    }

    public function componentItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'component_item_id');
    }

    public function componentUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'component_unit_id');
    }
}
