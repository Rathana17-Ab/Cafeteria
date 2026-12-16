<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counter_settlements', function (Blueprint $table): void {
            $table->id();
            $table->string('settlement_code', 40)->unique();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('business_agreement_id')->nullable()->constrained('business_agreements')->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 24)->default('draft')->index();
            $table->unsignedBigInteger('gross_sales_amount')->default(0);
            $table->unsignedBigInteger('discounts_amount')->default(0);
            $table->unsignedBigInteger('refunds_amount')->default(0);
            $table->bigInteger('net_sales_amount')->default(0);
            $table->unsignedBigInteger('wallet_collected_amount')->default(0);
            $table->unsignedBigInteger('khqr_real_collected_amount')->default(0);
            $table->unsignedBigInteger('khqr_sandbox_collected_amount')->default(0);
            $table->unsignedBigInteger('cash_collected_amount')->default(0);
            $table->unsignedBigInteger('cogs_amount')->default(0);
            $table->unsignedBigInteger('operating_expenses_amount')->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->unsignedBigInteger('fixed_rent_amount')->default(0);
            $table->bigInteger('adjustments_amount')->default(0);
            $table->bigInteger('net_settlement_amount')->default(0);
            $table->unsignedBigInteger('amount_settled')->default(0);
            $table->string('notes', 500)->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'period_start', 'period_end'], 'settlements_counter_period_idx');
            $table->index(['vendor_id', 'status'], 'settlements_vendor_status_idx');
        });

        Schema::create('settlement_payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_code', 40)->unique();
            $table->foreignId('counter_settlement_id')->constrained('counter_settlements')->restrictOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('direction', 24);
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 32)->default('bank_transfer');
            $table->string('reference_no', 80)->nullable();
            $table->timestamp('paid_at');
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['counter_settlement_id', 'paid_at'], 'settlement_payments_settlement_idx');
            $table->index(['vendor_id', 'paid_at'], 'settlement_payments_vendor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_payments');
        Schema::dropIfExists('counter_settlements');
    }
};
