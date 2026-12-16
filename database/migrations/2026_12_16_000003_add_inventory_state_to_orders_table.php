<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'inventory_state')) {
                $table->string('inventory_state', 32)->default('none')->after('business_agreement_id');
                $table->index('inventory_state');
            }

            if (! Schema::hasColumn('orders', 'inventory_deducted_at')) {
                $table->timestamp('inventory_deducted_at')->nullable()->after('inventory_state');
            }
        });

        DB::table('orders')
            ->whereNull('inventory_state')
            ->update(['inventory_state' => 'none']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'inventory_deducted_at')) {
                $table->dropColumn('inventory_deducted_at');
            }

            if (Schema::hasColumn('orders', 'inventory_state')) {
                $table->dropIndex(['inventory_state']);
                $table->dropColumn('inventory_state');
            }
        });
    }
};
