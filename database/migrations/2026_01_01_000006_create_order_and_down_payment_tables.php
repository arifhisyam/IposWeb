<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->date('expected_date')->nullable();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('status', ['draft', 'approved', 'partial', 'completed', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('other_cost', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('down_payment_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_id', 'status', 'doc_date'], 'po_supplier_status_date_idx');
        });

        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('received_base_qty', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->enum('order_type', ['order', 'quotation'])->default('order');
            $table->date('doc_date');
            $table->date('valid_until')->nullable();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('status', ['draft', 'approved', 'partial', 'completed', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('other_cost', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('down_payment_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'status', 'doc_date'], 'so_customer_status_date_idx');
        });

        Schema::create('sales_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('delivered_base_qty', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('sales_order_salesmen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('salesman_id')->constrained('salesmen')->restrictOnDelete();
            $table->unsignedTinyInteger('slot_number');
            $table->decimal('share_percent', 8, 4)->default(100);
            $table->decimal('commission_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['sales_order_id', 'slot_number'], 'so_salesmen_slot_unique');
            $table->unique(['sales_order_id', 'salesman_id'], 'so_salesmen_salesman_unique');
        });

        Schema::create('down_payments', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->enum('dp_type', ['supplier', 'customer']);
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('used_amount', 18, 2)->default(0);
            $table->decimal('remaining_amount', 18, 2);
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

            $table->index(['dp_type', 'status', 'doc_date'], 'dp_type_status_date_idx');
            $table->index('supplier_id');
            $table->index('customer_id');
        });

        Schema::create('cashier_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('shift_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->dateTime('opened_at');
            $table->dateTime('closed_at')->nullable();
            $table->decimal('opening_cash', 18, 2)->default(0);
            $table->decimal('expected_cash', 18, 2)->default(0);
            $table->decimal('actual_cash', 18, 2)->nullable();
            $table->decimal('cash_difference', 18, 2)->default(0);
            $table->decimal('total_cash_sales', 18, 2)->default(0);
            $table->decimal('total_non_cash_sales', 18, 2)->default(0);
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'cashier_shifts_user_status_idx');
            $table->index(['warehouse_id', 'opened_at'], 'cashier_shifts_wh_opened_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_shifts');
        Schema::dropIfExists('down_payments');
        Schema::dropIfExists('sales_order_salesmen');
        Schema::dropIfExists('sales_order_lines');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
    }
};
