<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('counters', function (Blueprint $table): void {
            if (! Schema::hasColumn('counters', 'ownership_type')) {
                $table->string('ownership_type', 32)->default('university_owned')->after('status');
                $table->index('ownership_type');
            }

            if (! Schema::hasColumn('counters', 'vendor_id')) {
                $table->foreignId('vendor_id')
                    ->nullable()
                    ->after('ownership_type')
                    ->constrained('vendors')
                    ->nullOnDelete();
                $table->index('vendor_id');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'university_role')) {
                $table->string('university_role', 32)->nullable()->after('is_admin');
                $table->index('university_role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'university_role')) {
                $table->dropIndex(['university_role']);
                $table->dropColumn('university_role');
            }
        });

        Schema::table('counters', function (Blueprint $table): void {
            if (Schema::hasColumn('counters', 'vendor_id')) {
                $table->dropIndex(['vendor_id']);
                $table->dropConstrainedForeignId('vendor_id');
            }

            if (Schema::hasColumn('counters', 'ownership_type')) {
                $table->dropIndex(['ownership_type']);
                $table->dropColumn('ownership_type');
            }
        });
    }
};
