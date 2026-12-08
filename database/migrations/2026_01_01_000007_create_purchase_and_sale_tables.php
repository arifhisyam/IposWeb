<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->string('supplier_invoice_number', 80)->nullable();
            $table->date('doc_date');
            $table->date('due_date')->nullable();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->enum('payment_type', ['cash', 'credit', 'mixed'])->default('credit');
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('other_cost', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('dp_applied_amount', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->decimal('payable_amount', 18, 2)->default(0);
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

            $table->index(['supplier_id', 'doc_date', 'status'], 'purchases_sup_date_status_idx');
            $table->index('purchase_order_id');
        });

        Schema::create('purchase_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('purchase_order_line_id')->nullable()->constrained('purchase_order_lines')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('returned_base_qty', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('landed_unit_cost', 18, 4)->default(0);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('purchase_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->enum('payment_method', ['cash', 'transfer', 'card', 'credit', 'down_payment']);
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->foreignId('down_payment_id')->nullable()->constrained('down_payments')->nullOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 80)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['purchase_id', 'payment_method'], 'purchase_payments_method_idx');
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->enum('settlement_type', ['reduce_payable', 'cash_refund'])->default('reduce_payable');
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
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

            $table->index(['supplier_id', 'doc_date', 'status'], 'pur_ret_sup_date_status_idx');
        });

        Schema::create('purchase_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained('purchase_returns')->cascadeOnDelete();
            $table->foreignId('purchase_line_id')->nullable()->constrained('purchase_lines')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('subtotal', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->enum('channel', ['pos', 'backoffice'])->default('backoffice');
            $table->date('doc_date');
            $table->dateTime('sold_at');
            $table->date('due_date')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('cashier_shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('other_cost', 18, 2)->default(0);
            $table->decimal('rounding_amount', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('total_cogs', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->decimal('change_amount', 18, 2)->default(0);
            $table->decimal('receivable_amount', 18, 2)->default(0);
            $table->decimal('points_earned', 18, 2)->default(0);
            $table->decimal('points_redeemed', 18, 2)->default(0);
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

            $table->index(['doc_date', 'status'], 'sales_date_status_idx');
            $table->index(['channel', 'sold_at'], 'sales_channel_sold_at_idx');
            $table->index('customer_id');
            $table->index('cashier_shift_id');
        });

        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('sales_order_line_id')->nullable()->constrained('sales_order_lines')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('returned_base_qty', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2);
            $table->string('discount_chain', 50)->nullable();
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('sale_salesmen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('salesman_id')->constrained('salesmen')->restrictOnDelete();
            $table->unsignedTinyInteger('slot_number');
            $table->decimal('share_percent', 8, 4)->default(100);
            $table->decimal('commission_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['sale_id', 'slot_number'], 'sale_salesmen_slot_unique');
            $table->unique(['sale_id', 'salesman_id'], 'sale_salesmen_salesman_unique');
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->enum('payment_method', ['cash', 'card', 'transfer', 'credit', 'down_payment', 'point']);
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->foreignId('down_payment_id')->nullable()->constrained('down_payments')->nullOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('tendered_amount', 18, 2)->default(0);
            $table->decimal('card_fee_percent', 8, 4)->default(0);
            $table->decimal('card_fee_amount', 18, 2)->default(0);
            $table->decimal('point_used', 18, 2)->default(0);
            $table->string('reference_number', 80)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['sale_id', 'payment_method'], 'sale_payments_method_idx');
        });

        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->enum('settlement_type', ['reduce_receivable', 'cash_refund'])->default('reduce_receivable');
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('total_cogs', 18, 2)->default(0);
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

            $table->index(['customer_id', 'doc_date', 'status'], 'sale_ret_cust_date_status_idx');
        });

        Schema::create('sale_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained('sale_returns')->cascadeOnDelete();
            $table->foreignId('sale_line_id')->nullable()->constrained('sale_lines')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_unit_id')->constrained('item_units')->restrictOnDelete();
            $table->decimal('qty', 18, 4);
            $table->decimal('conversion_factor', 18, 4);
            $table->decimal('base_qty', 18, 4);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->json('serial_numbers_json')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('held_sales', function (Blueprint $table) {
            $table->id();
            $table->string('hold_code', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('label', 120)->nullable();
            $table->json('payload_json');
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->dateTime('held_at');
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'held_at'], 'held_sales_user_held_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('held_sales');
        Schema::dropIfExists('sale_return_lines');
        Schema::dropIfExists('sale_returns');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_salesmen');
        Schema::dropIfExists('sale_lines');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('purchase_return_lines');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('purchase_payments');
        Schema::dropIfExists('purchase_lines');
        Schema::dropIfExists('purchases');
    }
};
