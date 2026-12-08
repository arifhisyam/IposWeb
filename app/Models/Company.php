<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'address',
        'city',
        'phone',
        'email',
        'website',
        'npwp',
        'logo_path',
        'receipt_header',
        'receipt_footer',
        'currency_code',
        'timezone',
        'license_key',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
        ];
    }
}
