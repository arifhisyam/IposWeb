<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NumberFormat extends Model
{
    protected $fillable = [
        'doc_type',
        'name',
        'prefix',
        'pattern',
        'seq_padding',
        'reset_period',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'seq_padding' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sequences(): HasMany
    {
        return $this->hasMany(NumberFormatSequence::class);
    }
}
