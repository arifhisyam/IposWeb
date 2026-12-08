<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PointReward extends Model
{
    protected $fillable = [
        'code',
        'name',
        'reward_type',
        'item_id',
        'item_unit_id',
        'item_qty',
        'points_required',
        'voucher_value',
        'stock_limit',
        'redeemed_count',
        'start_date',
        'end_date',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'item_qty' => 'decimal:4',
            'points_required' => 'decimal:2',
            'voucher_value' => 'decimal:2',
            'stock_limit' => 'decimal:4',
            'redeemed_count' => 'decimal:4',
            'start_date' => 'date',
            'end_date' => 'date',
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

    public function redemptionLines(): HasMany
    {
        return $this->hasMany(PointRedemptionLine::class);
    }
}
