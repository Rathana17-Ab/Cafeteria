<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Separates "has the money arrived" from "where is the food".
 *
 * Kitchen status (pending → preparing → ready → completed) stays on
 * orders.status. Settlement lives in orders.payment_status and, for anything
 * that is not an instant wallet debit, in a payments row that records exactly
 * what the bank or the cashier confirmed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method', 32);               // khqr | cash
            $table->string('status', 24)->default('pending'); // pending | paid | expired | cancelled
            $table->string('reference', 40)->unique();  // our bill number, printed in the QR
            $table->decimal('amount', 12, 2);           // minor units (cents), like orders.total_amount
            $table->string('currency', 3)->default('USD');
            $table->text('khqr_payload')->nullable();
            $table->string('khqr_md5', 32)->nullable()->index();
            $table->string('bank_hash', 128)->nullable()->unique(); // Bakong transaction hash: one bank payment settles one bill
            $table->string('payer_account', 120)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'payment_status')) {
                // Existing orders were all settled under the old flow.
                $table->string('payment_status', 24)->default('paid')->index();
            }
            if (! Schema::hasColumn('orders', 'payment_id')) {
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'payment_id')) {
                $table->dropConstrainedForeignId('payment_id');
            }
            if (Schema::hasColumn('orders', 'payment_status')) {
                $table->dropIndex(['payment_status']);
                $table->dropColumn('payment_status');
            }
            if (Schema::hasColumn('orders', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });

        Schema::dropIfExists('payments');
    }
};
