<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->decimal('qty_on_hand', 18, 4)->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'warehouse_id'], 'stock_balances_item_wh_unique');
            $table->index('warehouse_id');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->dateTime('movement_date');
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('direction', ['in', 'out']);
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('source_line_id')->nullable();
            $table->string('doc_number', 50)->index();
            $table->decimal('qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->decimal('balance_qty_after', 18, 4);
            $table->decimal('avg_cost_after', 18, 4);
            $table->boolean('is_reversal')->default(false);
            $table->foreignId('reversed_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['item_id', 'warehouse_id', 'movement_date'], 'stock_movements_card_idx');
            $table->index(['source_type', 'source_id'], 'stock_movements_source_idx');
        });

        Schema::create('serial_numbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('serial_number', 120);
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->enum('status', ['in_stock', 'sold', 'returned_to_supplier', 'adjusted_out', 'assembled_out'])->default('in_stock');
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->dateTime('received_at')->nullable();
            $table->dateTime('sold_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['item_id', 'serial_number'], 'serial_numbers_item_sn_unique');
            $table->index(['warehouse_id', 'status'], 'serial_numbers_wh_status_idx');
        });

        Schema::create('serial_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serial_number_id')->constrained('serial_numbers')->cascadeOnDelete();
            $table->enum('event_type', ['in', 'out', 'transfer', 'sale', 'sale_return', 'purchase_return', 'opname', 'assembly', 'void']);
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->string('doc_number', 50);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['serial_number_id', 'created_at'], 'serial_histories_sn_time_idx');
            $table->index(['source_type', 'source_id'], 'serial_histories_source_idx');
        });

        Schema::create('stock_opening_balances', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('total_value', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['doc_date', 'status'], 'stock_opening_date_status_idx');
        });

        Schema::create('stock_opening_balance_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opening_balance_id')->constrained('stock_opening_balances')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->enum('adjustment_type', ['in', 'out']);
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('contra_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['adjustment_type', 'doc_date', 'status'], 'stock_adj_type_date_status_idx');
        });

        Schema::create('stock_adjustment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('contra_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('total_diff_value', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['doc_date', 'status'], 'stock_opnames_date_status_idx');
        });

        Schema::create('stock_opname_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('system_qty', 18, 4);
            $table->decimal('counted_qty', 18, 4);
            $table->decimal('diff_qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('diff_value', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['stock_opname_id', 'item_id'], 'stock_opname_lines_unique');
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('from_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('to_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['doc_date', 'status'], 'stock_transfers_date_status_idx');
            $table->index(['from_warehouse_id', 'to_warehouse_id'], 'stock_transfers_wh_idx');
        });

        Schema::create('stock_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('stock_assemblies', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('assembly_type', ['assemble', 'disassemble'])->default('assemble');
            $table->foreignId('assembly_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->decimal('extra_cost', 18, 2)->default(0);
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['doc_date', 'status'], 'stock_assemblies_date_status_idx');
        });

        Schema::create('stock_assembly_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_assembly_id')->constrained('stock_assemblies')->cascadeOnDelete();
            $table->foreignId('component_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('component_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_assembly_lines');
        Schema::dropIfExists('stock_assemblies');
        Schema::dropIfExists('stock_transfer_lines');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_opname_lines');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('stock_adjustment_lines');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_opening_balance_lines');
        Schema::dropIfExists('stock_opening_balances');
        Schema::dropIfExists('serial_histories');
        Schema::dropIfExists('serial_numbers');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
    }
};
