<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->decimal('max_discount_percent', 8, 4)->default(0);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('module', 50)->index();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('user_role', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('legal_name', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('website', 150)->nullable();
            $table->string('npwp', 40)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->text('receipt_header')->nullable();
            $table->text('receipt_footer')->nullable();
            $table->string('currency_code', 10)->default('IDR');
            $table->string('timezone', 50)->default('Asia/Jakarta');
            $table->string('license_key', 120)->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->index();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->enum('type', ['string', 'integer', 'decimal', 'boolean', 'json'])->default('string');
            $table->string('description', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('number_formats', function (Blueprint $table) {
            $table->id();
            $table->string('doc_type', 50)->unique();
            $table->string('name', 100);
            $table->string('prefix', 30);
            $table->string('pattern', 100);
            $table->unsignedTinyInteger('seq_padding')->default(4);
            $table->enum('reset_period', ['none', 'daily', 'monthly', 'yearly'])->default('monthly');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('number_format_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('number_format_id')->constrained('number_formats')->cascadeOnDelete();
            $table->string('period_key', 20);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['number_format_id', 'period_key'], 'num_format_seq_unique');
        });

        Schema::create('label_designs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->enum('target_type', ['barcode', 'shelf', 'receipt'])->default('barcode');
            $table->decimal('paper_width_mm', 8, 2);
            $table->decimal('paper_height_mm', 8, 2);
            $table->unsignedTinyInteger('columns_per_row')->default(1);
            $table->json('config_json');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('display_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->enum('connection_type', ['serial', 'usb', 'network', 'browser'])->default('browser');
            $table->string('port_name', 50)->nullable();
            $table->unsignedInteger('baud_rate')->nullable();
            $table->unsignedTinyInteger('line_count')->default(2);
            $table->unsignedTinyInteger('chars_per_line')->default(20);
            $table->string('welcome_line_1', 50)->nullable();
            $table->string('welcome_line_2', 50)->nullable();
            $table->json('commands_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50)->index();
            $table->string('auditable_type', 150);
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('summary', 255);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id'], 'audit_logs_auditable_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('display_types');
        Schema::dropIfExists('label_designs');
        Schema::dropIfExists('number_format_sequences');
        Schema::dropIfExists('number_formats');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
