<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200)->index();
            $table->enum('item_type', ['goods', 'service', 'assembly', 'non_inventory'])->default('goods');
            $table->enum('assembly_mode', ['stock', 'on_sale'])->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('base_unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('default_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('brand', 100)->nullable();
            $table->string('rack_location', 60)->nullable();
            $table->decimal('min_stock', 18, 4)->default(0);
            $table->decimal('max_stock', 18, 4)->default(0);
            $table->decimal('avg_cost', 18, 4)->default(0);
            $table->decimal('last_purchase_cost', 18, 4)->default(0);
            $table->enum('price_mode', ['single', 'qty_tier', 'customer_level', 'unit'])->default('single');
            $table->boolean('uses_serial')->default(false);
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('is_for_sale')->default(true);
            $table->boolean('is_for_purchase')->default(true);
            $table->foreignId('inventory_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('cogs_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('sales_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['item_type', 'is_active'], 'items_type_active_idx');
        });

        Schema::create('item_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('conversion_factor', 18, 4);
            $table->string('barcode', 80)->nullable()->unique();
            $table->string('sku', 80)->nullable();
            $table->boolean('is_base')->default(false);
            $table->boolean('is_default_purchase')->default(false);
            $table->boolean('is_default_sale')->default(false);
            $table->timestamps();

            $table->unique(['item_id', 'unit_id'], 'item_units_item_unit_unique');
        });

        Schema::create('item_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('item_unit_id')->nullable()->constrained('item_units')->cascadeOnDelete();
            $table->unsignedTinyInteger('price_level')->nullable();
            $table->decimal('min_qty', 18, 4)->default(1);
            $table->decimal('sale_price', 18, 2);
            $table->decimal('margin_percent', 8, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['item_id', 'item_unit_id', 'price_level', 'min_qty'], 'item_prices_lookup_idx');
        });

        Schema::create('item_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('item_unit_id')->nullable()->constrained('item_units')->cascadeOnDelete();
            $table->foreignId('customer_group_id')->nullable()->constrained('customer_groups')->cascadeOnDelete();
            $table->string('name', 100)->nullable();
            $table->decimal('min_qty', 18, 4)->default(1);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['item_id', 'is_active', 'start_date', 'end_date'], 'item_discounts_lookup_idx');
        });

        Schema::create('item_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('file_path', 255);
            $table->string('caption', 150)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['item_id', 'sort_order'], 'item_images_order_idx');
        });

        Schema::create('assembly_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assembly_item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('component_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('component_unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['assembly_item_id', 'component_item_id'], 'assembly_comp_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assembly_components');
        Schema::dropIfExists('item_images');
        Schema::dropIfExists('item_discounts');
        Schema::dropIfExists('item_prices');
        Schema::dropIfExists('item_units');
        Schema::dropIfExists('items');
    }
};
