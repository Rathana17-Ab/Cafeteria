<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_code', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('counter_id')->nullable()->constrained('counters')->nullOnDelete();
            $table->string('category', 40)->index();
            $table->string('direction', 16)->index();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 32)->nullable();
            $table->boolean('is_sandbox')->default(false)->index();
            $table->string('reference_no', 80)->nullable();
            $table->string('description', 255);
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $table->foreignId('supplier_payment_id')->nullable()->constrained('supplier_payments')->nullOnDelete();
            $table->foreignId('counter_settlement_id')->nullable()->constrained('counter_settlements')->nullOnDelete();
            $table->foreignId('settlement_payment_id')->nullable()->constrained('settlement_payments')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->index(['ownership_type', 'vendor_id', 'occurred_at'], 'fin_tx_owner_date_idx');
            $table->index(['counter_id', 'category', 'occurred_at'], 'fin_tx_counter_cat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
