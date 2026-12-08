<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointRedemptionLine extends Model
{
    protected $fillable = [
        'point_redemption_id',
        'point_reward_id',
        'qty',
        'points_per_unit',
        'total_points',
        'item_id',
        'item_unit_id',
        'base_qty',
        'unit_cost',
        'total_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:4',
            'points_per_unit' => 'decimal:2',
            'total_points' => 'decimal:2',
            'base_qty' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
        ];
    }

    public function pointRedemption(): BelongsTo
    {
        return $this->belongsTo(PointRedemption::class);
    }

    public function pointReward(): BelongsTo
    {
        return $this->belongsTo(PointReward::class);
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
