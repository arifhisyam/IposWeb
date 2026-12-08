<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->enum('type', ['cash', 'bank', 'edc', 'ewallet'])->default('bank');
            $table->string('account_number', 50)->nullable();
            $table->string('account_holder', 120)->nullable();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->decimal('card_fee_percent', 8, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('pic_name', 100)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_warehouse', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->primary(['user_id', 'warehouse_id']);
            $table->index('warehouse_id');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150)->index();
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->unsignedSmallInteger('term_days')->default(0);
            $table->foreignId('payable_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->unsignedTinyInteger('price_level')->default(1);
            $table->decimal('discount_percent', 8, 4)->default(0);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_group_id')->nullable()->constrained('customer_groups')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150)->index();
            $table->string('phone', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->unsignedSmallInteger('term_days')->default(0);
            $table->decimal('credit_limit', 18, 2)->default(0);
            $table->decimal('point_balance', 18, 2)->default(0);
            $table->foreignId('receivable_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('salesmen', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150)->index();
            $table->string('phone', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->enum('commission_type', ['none', 'percent_sale', 'percent_profit', 'fixed'])->default('none');
            $table->decimal('commission_rate', 8, 4)->default(0);
            $table->decimal('commission_amount', 18, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salesmen');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('customer_groups');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('user_warehouse');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('banks');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('units');
    }
};
