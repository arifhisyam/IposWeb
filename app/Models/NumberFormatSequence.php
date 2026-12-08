<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NumberFormatSequence extends Model
{
    protected $fillable = [
        'number_format_id',
        'period_key',
        'last_number',
    ];

    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }

    public function numberFormat(): BelongsTo
    {
        return $this->belongsTo(NumberFormat::class);
    }
}
