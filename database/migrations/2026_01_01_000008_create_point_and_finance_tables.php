<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->foreignId('customer_group_id')->nullable()->constrained('customer_groups')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->enum('calc_mode', ['per_amount', 'per_item', 'flat_invoice'])->default('per_amount');
            $table->decimal('min_transaction_amount', 18, 2)->default(0);
            $table->decimal('amount_per_point', 18, 2)->default(0);
            $table->decimal('points_earned', 18, 2)->default(1);
            $table->decimal('point_redeem_value', 18, 2)->default(0);
            $table->decimal('min_redeem_points', 18, 2)->default(0);
            $table->unsignedSmallInteger('valid_days')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'start_date', 'end_date'], 'point_rules_active_date_idx');
            $table->index('customer_group_id');
            $table->index('item_id');
        });

        Schema::create('point_rewards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->enum('reward_type', ['item', 'voucher', 'cashback'])->default('item');
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('item_unit_id')->nullable()->constrained('item_units')->nullOnDelete();
            $table->decimal('item_qty', 18, 4)->default(1);
            $table->decimal('points_required', 18, 2);
            $table->decimal('voucher_value', 18, 2)->default(0);
            $table->decimal('stock_limit', 18, 4)->nullable();
            $table->decimal('redeemed_count', 18, 4)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'start_date', 'end_date'], 'point_rewards_active_date_idx');
        });

        Schema::create('point_redemptions', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->decimal('total_points', 18, 2)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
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

            $table->index(['customer_id', 'doc_date', 'status'], 'pt_redemptions_cust_date_idx');
        });

        Schema::create('point_redemption_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_redemption_id')->constrained('point_redemptions')->cascadeOnDelete();
            $table->foreignId('point_reward_id')->constrained('point_rewards')->restrictOnDelete();
            $table->decimal('qty', 18, 4)->default(1);
            $table->decimal('points_per_unit', 18, 2);
            $table->decimal('total_points', 18, 2);
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('item_unit_id')->nullable()->constrained('item_units')->nullOnDelete();
            $table->decimal('base_qty', 18, 4)->default(0);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('point_reward_id');
        });

        Schema::create('point_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->dateTime('movement_date');
            $table->enum('direction', ['earn', 'redeem', 'adjust', 'void', 'expire']);
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->decimal('points', 18, 2);
            $table->decimal('remaining_points', 18, 2)->default(0);
            $table->decimal('balance_after', 18, 2);
            $table->dateTime('expires_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['customer_id', 'movement_date'], 'point_ledger_cust_date_idx');
            $table->index(['customer_id', 'expires_at'], 'point_ledger_cust_exp_idx');
            $table->index(['source_type', 'source_id'], 'point_ledger_source_idx');
        });

        Schema::create('payables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->unique()->constrained('purchases')->nullOnDelete();
            $table->enum('source_type', ['transaction', 'opening'])->default('transaction');
            $table->string('doc_number', 50);
            $table->date('doc_date');
            $table->date('due_date')->nullable();
            $table->decimal('original_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->decimal('returned_amount', 18, 2)->default(0);
            $table->decimal('remaining_amount', 18, 2);
            $table->enum('status', ['open', 'partial', 'paid', 'cancelled'])->default('open');
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_id', 'status', 'due_date'], 'payables_sup_status_due_idx');
            $table->index(['supplier_id', 'source_type', 'status'], 'payables_sup_src_status_idx');
        });

        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->unique()->constrained('sales')->nullOnDelete();
            $table->enum('source_type', ['transaction', 'opening'])->default('transaction');
            $table->string('doc_number', 50);
            $table->date('doc_date');
            $table->date('due_date')->nullable();
            $table->decimal('original_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->decimal('returned_amount', 18, 2)->default(0);
            $table->decimal('remaining_amount', 18, 2);
            $table->enum('status', ['open', 'partial', 'paid', 'cancelled'])->default('open');
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'status', 'due_date'], 'receivables_cust_status_due_idx');
            $table->index(['customer_id', 'source_type', 'status'], 'receivables_cust_src_status_idx');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->enum('payment_type', ['payable', 'receivable']);
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->enum('payment_method', ['cash', 'transfer', 'card', 'giro'])->default('cash');
            $table->string('reference_number', 80)->nullable();
            $table->decimal('total_amount', 18, 2);
            $table->decimal('discount_amount', 18, 2)->default(0);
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

            $table->index(['payment_type', 'doc_date', 'status'], 'payments_type_date_status_idx');
            $table->index('supplier_id');
            $table->index('customer_id');
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->foreignId('receivable_id')->nullable()->constrained('receivables')->nullOnDelete();
            $table->decimal('allocated_amount', 18, 2);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->index('payable_id');
            $table->index('receivable_id');
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->enum('tx_type', ['in', 'out']);
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('description', 255)->nullable();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tx_type', 'doc_date', 'status'], 'cash_tx_type_date_status_idx');
            $table->index('bank_id');
        });

        Schema::create('cash_transaction_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_transaction_id')->constrained('cash_transactions')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no')->default(1);
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['cash_transaction_id', 'line_no'], 'cash_tx_lines_order_idx');
            $table->index('account_id');
        });

        Schema::create('cash_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('doc_date');
            $table->foreignId('from_bank_id')->constrained('banks')->restrictOnDelete();
            $table->foreignId('to_bank_id')->constrained('banks')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('admin_fee', 18, 2)->default(0);
            $table->string('description', 255)->nullable();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['doc_date', 'status'], 'cash_transfers_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transfers');
        Schema::dropIfExists('cash_transaction_lines');
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('payables');
        Schema::dropIfExists('point_ledger');
        Schema::dropIfExists('point_redemption_lines');
        Schema::dropIfExists('point_redemptions');
        Schema::dropIfExists('point_rewards');
        Schema::dropIfExists('point_rules');
    }
};
