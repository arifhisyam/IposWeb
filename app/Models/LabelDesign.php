<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabelDesign extends Model
{
    protected $fillable = [
        'code',
        'name',
        'target_type',
        'paper_width_mm',
        'paper_height_mm',
        'columns_per_row',
        'config_json',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'paper_width_mm' => 'decimal:2',
            'paper_height_mm' => 'decimal:2',
            'columns_per_row' => 'integer',
            'config_json' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
