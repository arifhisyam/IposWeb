<?php

namespace App\Support;

use App\Models\Bank;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\BankService;
use App\Services\CategoryService;
use App\Services\MasterCrudService;
use App\Services\UnitService;
use App\Services\WarehouseService;
use Illuminate\Database\Eloquent\Model;

/**
 * Empat referensi yang dikelola di halaman /master-data/references.
 * Nilai enum dipakai sebagai segmen URL dan sebagai nama tab.
 */
enum ReferenceType: string
{
    case Units = 'units';
    case Categories = 'categories';
    case Banks = 'banks';
    case Warehouses = 'warehouses';

    /**
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Units => Unit::class,
            self::Categories => Category::class,
            self::Banks => Bank::class,
            self::Warehouses => Warehouse::class,
        };
    }

    public function table(): string
    {
        return app($this->modelClass())->getTable();
    }

    public function label(): string
    {
        return match ($this) {
            self::Units => 'Satuan',
            self::Categories => 'Jenis',
            self::Banks => 'Bank',
            self::Warehouses => 'Gudang',
        };
    }

    public function service(): MasterCrudService
    {
        return app(match ($this) {
            self::Units => UnitService::class,
            self::Categories => CategoryService::class,
            self::Banks => BankService::class,
            self::Warehouses => WarehouseService::class,
        });
    }
}
