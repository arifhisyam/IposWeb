<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleSalesman extends Model
{
    protected $table = 'sale_salesmen';

    protected $fillable = [
        'sale_id',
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

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class);
    }
}
