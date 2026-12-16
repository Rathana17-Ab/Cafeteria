<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes the trading report leans on.
 *
 * Every report query filters on status and a date window together, but orders
 * only had single-column indexes for each, so the database scanned a whole
 * status and discarded everything outside the window. The composite lets it
 * seek straight to the window within the status.
 *
 * wallet_transactions gets a plain created_at index for the same reason: its
 * only existing index leads with wallet_id, which a windowed ledger report —
 * which spans every wallet at once — never uses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['status', 'created_at']));

        Schema::table('wallet_transactions', fn (Blueprint $table) => $table->dropIndex(['created_at']));
    }
};
