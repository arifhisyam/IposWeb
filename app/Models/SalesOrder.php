<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    protected $fillable = [
        'doc_number',
        'order_type',
        'doc_date',
        'valid_until',
        'customer_id',
        'warehouse_id',
        'status',
        'subtotal',
        'discount_chain',
        'discount_amount',
        'other_cost',
        'grand_total',
        'down_payment_amount',
        'notes',
        'approved_at',
        'approved_by',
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
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'down_payment_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesOrderLine::class);
    }

    public function salesmen(): HasMany
    {
        return $this->hasMany(SalesOrderSalesman::class)->orderBy('slot_number');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function downPayments(): HasMany
    {
        return $this->hasMany(DownPayment::class);
    }
}
