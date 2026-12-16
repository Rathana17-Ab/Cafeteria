<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashier_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('session_code', 40)->unique();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('shift_label', 60);
            $table->date('business_date')->index();
            $table->string('status', 24)->default('open')->index();

            // Monetary figures in minor units (cents), matching existing codebase conventions.
            $table->decimal('opening_cash', 12, 2)->default(0.00);
            $table->decimal('cash_sales', 12, 2)->default(0.00);
            $table->decimal('cash_refunds', 12, 2)->default(0.00);
            $table->decimal('cash_paid_in', 12, 2)->default(0.00);
            $table->decimal('cash_paid_out', 12, 2)->default(0.00);
            $table->decimal('expected_cash', 12, 2)->default(0.00);
            $table->decimal('actual_cash', 12, 2)->nullable();
            $table->decimal('discrepancy_amount', 12, 2)->nullable();

            $table->text('discrepancy_explanation')->nullable();
            $table->string('opening_notes', 500)->nullable();
            $table->string('closing_notes', 500)->nullable();
            $table->string('approval_notes', 500)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'status'], 'cashier_sessions_counter_status_idx');
            $table->index(['counter_id', 'business_date'], 'cashier_sessions_counter_date_idx');
            $table->index(['vendor_id', 'status'], 'cashier_sessions_vendor_status_idx');
        });

        Schema::create('cash_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cashier_session_id')->constrained('cashier_sessions')->cascadeOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 24)->index();
            $table->decimal('amount', 12, 2);
            $table->decimal('signed_amount', 12, 2);
            $table->string('reference', 80)->nullable();
            $table->string('reason', 255);
            $table->string('notes', 500)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['cashier_session_id', 'type'], 'cash_movements_session_type_idx');
            $table->index(['counter_id', 'occurred_at'], 'cash_movements_counter_occurred_idx');
            $table->index(['payment_id', 'type'], 'cash_movements_payment_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cashier_sessions');
    }
};
