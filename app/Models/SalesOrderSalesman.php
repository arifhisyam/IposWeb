<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderSalesman extends Model
{
    protected $table = 'sales_order_salesmen';

    protected $fillable = [
        'sales_order_id',
        'salesman_id',
        'slot_number',
        'share_percent',
        'commission_amount',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'share_percent' => 'decimal:4',
            'commission_amount' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class);
    }
}
