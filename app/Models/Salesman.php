<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salesman extends Model
{
    protected $table = 'salesmen';

    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'address',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:4',
            'commission_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function saleSalesmen(): HasMany
    {
        return $this->hasMany(SaleSalesman::class);
    }

    public function salesOrderSalesmen(): HasMany
    {
        return $this->hasMany(SalesOrderSalesman::class);
    }
}
