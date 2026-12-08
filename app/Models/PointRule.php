<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointRule extends Model
{
    protected $fillable = [
        'code',
        'name',
        'customer_group_id',
        'item_id',
        'calc_mode',
        'min_transaction_amount',
        'amount_per_point',
        'points_earned',
        'point_redeem_value',
        'min_redeem_points',
        'valid_days',
        'start_date',
        'end_date',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_transaction_amount' => 'decimal:2',
            'amount_per_point' => 'decimal:2',
            'points_earned' => 'decimal:2',
            'point_redeem_value' => 'decimal:2',
            'min_redeem_points' => 'decimal:2',
            'valid_days' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
