<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->enum('account_type', ['asset', 'liability', 'equity', 'revenue', 'cogs', 'expense']);
            $table->enum('normal_balance', ['debit', 'credit']);
            $table->unsignedTinyInteger('level')->default(1);
            $table->boolean('is_header')->default(false);
            $table->boolean('is_cash_bank')->default(false);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['account_type', 'is_active'], 'accounts_type_active_idx');
        });

        Schema::create('account_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 80)->unique();
            $table->string('label', 120);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('name', 50);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reopened_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month'], 'periods_year_month_unique');
            $table->index(['status', 'start_date', 'end_date'], 'periods_status_range_idx');
        });

        Schema::create('account_period_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->decimal('opening', 18, 2)->default(0);
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->decimal('closing', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['period_id', 'account_id'], 'acct_period_bal_unique');
        });

        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 50)->unique();
            $table->date('journal_date');
            $table->foreignId('period_id')->nullable()->constrained('periods')->nullOnDelete();
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description', 255);
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_credit', 18, 2)->default(0);
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->boolean('is_manual')->default(false);
            $table->boolean('is_opening')->default(false)->index();
            $table->boolean('is_reversal')->default(false);
            $table->foreignId('reversed_journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['source_type', 'source_id'], 'journals_source_idx');
            $table->index(['journal_date', 'status'], 'journals_date_status_idx');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->timestamps();

            $table->index(['journal_id', 'line_no'], 'journal_lines_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('account_period_balances');
        Schema::dropIfExists('periods');
        Schema::dropIfExists('account_settings');
        Schema::dropIfExists('accounts');
    }
};
