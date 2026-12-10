<?php

namespace App\Services;

use App\Models\Unit;

class UnitService extends MasterCrudService
{
    protected function modelClass(): string
    {
        return Unit::class;
    }

    protected function label(): string
    {
        return 'Satuan';
    }

    protected function fields(): array
    {
        return ['name', 'description'];
    }
}
