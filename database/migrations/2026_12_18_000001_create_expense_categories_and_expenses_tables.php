<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->boolean('is_direct_cogs_overhead')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->string('description', 500)->nullable();
            $table->timestamps();

            $table->index(['ownership_type', 'vendor_id', 'code'], 'expense_categories_owner_code_idx');
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->string('expense_code', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('counter_id')->nullable()->constrained('counters')->nullOnDelete();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('parent_expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $table->string('allocation_method', 32)->default('direct');
            $table->string('title', 180);
            $table->unsignedBigInteger('amount');
            $table->date('incurred_on');
            $table->string('payment_method', 32)->default('cash');
            $table->string('reference_no', 80)->nullable();
            $table->string('status', 24)->default('recorded')->index();
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'incurred_on', 'status'], 'expenses_counter_date_status_idx');
            $table->index(['ownership_type', 'vendor_id', 'incurred_on'], 'expenses_owner_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
