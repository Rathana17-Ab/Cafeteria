<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops three columns nothing in the application reads or writes.
 *
 * role, student_id and wallet_balance were left behind when authorisation moved
 * to is_admin plus the counter_users pivot, and balances moved into the wallets
 * table. Leaving them was actively dangerous: users.wallet_balance reads 0
 * forever, so anyone who started trusting it would silently zero out every
 * student's balance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'student_id', 'wallet_balance']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student');
            $table->string('student_id')->nullable();
            $table->decimal('wallet_balance', 10, 2)->default(0.00);
        });
    }
};
