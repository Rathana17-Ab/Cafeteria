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
            if (! Schema::hasColumn('orders', 'ownership_type')) {
                $table->string('ownership_type', 32)->default('university_owned')->after('counter_id');
                $table->index('ownership_type');
            }

            if (! Schema::hasColumn('orders', 'vendor_id')) {
                $table->foreignId('vendor_id')
                    ->nullable()
                    ->after('ownership_type')
                    ->constrained('vendors')
                    ->nullOnDelete();
                $table->index('vendor_id');
            }

            if (! Schema::hasColumn('orders', 'business_agreement_id')) {
                $table->foreignId('business_agreement_id')
                    ->nullable()
                    ->after('vendor_id')
                    ->constrained('business_agreements')
                    ->nullOnDelete();
                $table->index('business_agreement_id');
            }
        });

        // Existing historical orders belong to university-operated counters and must not
        // be retroactively attributed to any vendor.
        DB::table('orders')
            ->whereNull('ownership_type')
            ->update(['ownership_type' => 'university_owned']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'business_agreement_id')) {
                $table->dropIndex(['business_agreement_id']);
                $table->dropConstrainedForeignId('business_agreement_id');
            }

            if (Schema::hasColumn('orders', 'vendor_id')) {
                $table->dropIndex(['vendor_id']);
                $table->dropConstrainedForeignId('vendor_id');
            }

            if (Schema::hasColumn('orders', 'ownership_type')) {
                $table->dropIndex(['ownership_type']);
                $table->dropColumn('ownership_type');
            }
        });
    }
};
