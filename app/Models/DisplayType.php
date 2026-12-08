<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisplayType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'connection_type',
        'port_name',
        'baud_rate',
        'line_count',
        'chars_per_line',
        'welcome_line_1',
        'welcome_line_2',
        'commands_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'baud_rate' => 'integer',
            'line_count' => 'integer',
            'chars_per_line' => 'integer',
            'commands_json' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
