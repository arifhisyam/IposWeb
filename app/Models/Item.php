<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    public const TYPE_GOODS = 'goods';

    public const TYPE_SERVICE = 'service';

    public const TYPE_ASSEMBLY = 'assembly';

    public const TYPE_NON_INVENTORY = 'non_inventory';

    public const TYPES = [
        self::TYPE_GOODS,
        self::TYPE_SERVICE,
        self::TYPE_ASSEMBLY,
        self::TYPE_NON_INVENTORY,
    ];

    public const ASSEMBLY_MODES = ['stock', 'on_sale'];

    public const PRICE_SINGLE = 'single';

    public const PRICE_QTY_TIER = 'qty_tier';

    public const PRICE_CUSTOMER_LEVEL = 'customer_level';

    public const PRICE_UNIT = 'unit';

    public const PRICE_MODES = [
        self::PRICE_SINGLE,
        self::PRICE_QTY_TIER,
        self::PRICE_CUSTOMER_LEVEL,
        self::PRICE_UNIT,
    ];

    protected $fillable = [
        'code',
        'name',
        'item_type',
        'assembly_mode',
        'category_id',
        'base_unit_id',
        'default_supplier_id',
        'brand',
        'rack_location',
        'min_stock',
        'max_stock',
        'avg_cost',
        'last_purchase_cost',
        'price_mode',
        'uses_serial',
        'allow_negative_stock',
        'is_for_sale',
        'is_for_purchase',
        'inventory_account_id',
        'cogs_account_id',
        'sales_account_id',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:4',
            'max_stock' => 'decimal:4',
            'avg_cost' => 'decimal:4',
            'last_purchase_cost' => 'decimal:4',
            'uses_serial' => 'boolean',
            'allow_negative_stock' => 'boolean',
            'is_for_sale' => 'boolean',
            'is_for_purchase' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Barang dan rakitan punya stok. Jasa dan non inventory tidak.
     */
    public function isStockable(): bool
    {
        return in_array($this->item_type, [self::TYPE_GOODS, self::TYPE_ASSEMBLY], true);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function defaultSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'default_supplier_id');
    }

    public function inventoryAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'inventory_account_id');
    }

    public function cogsAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'cogs_account_id');
    }

    public function salesAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'sales_account_id');
    }

    public function itemUnits(): HasMany
    {
        return $this->hasMany(ItemUnit::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ItemPrice::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(ItemDiscount::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderBy('sort_order');
    }

    public function assemblyComponents(): HasMany
    {
        return $this->hasMany(AssemblyComponent::class, 'assembly_item_id')->orderBy('sort_order');
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function serialNumbers(): HasMany
    {
        return $this->hasMany(SerialNumber::class);
    }
}
