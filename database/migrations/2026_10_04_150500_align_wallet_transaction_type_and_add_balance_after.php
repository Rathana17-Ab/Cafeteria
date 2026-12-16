<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the wallet ledger in line with the rest of the app.
 *
 * Two mismatches, both of which broke money movement outright:
 *
 * 1. `type` was constrained to topup/deduction while every writer and the whole
 *    admin UI speak credit/debit, so each insert failed the check constraint
 *    and the request 500'd.
 * 2. `balance_after` was written by two controllers and rendered by the admin
 *    user page, but no column existed to hold it, so the running balance was
 *    silently never recorded.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Remap first: the rows have to satisfy the new check constraint by the
        // time the column is rebuilt.
        DB::table('wallet_transactions')->where('type', 'topup')->update(['type' => 'credit']);
        DB::table('wallet_transactions')->where('type', 'deduction')->update(['type' => 'debit']);

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->enum('type', ['credit', 'debit'])->change();
            $table->decimal('balance_after', 12, 2)->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropColumn('balance_after');
        });

        DB::table('wallet_transactions')->where('type', 'credit')->update(['type' => 'topup']);
        DB::table('wallet_transactions')->where('type', 'debit')->update(['type' => 'deduction']);

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->enum('type', ['topup', 'deduction'])->change();
        });
    }
};
