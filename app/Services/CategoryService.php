<?php

namespace App\Services;

use App\Models\Category;

class CategoryService extends MasterCrudService
{
    protected function modelClass(): string
    {
        return Category::class;
    }

    protected function label(): string
    {
        return 'Jenis';
    }

    protected function fields(): array
    {
        return ['name', 'description'];
    }
}
