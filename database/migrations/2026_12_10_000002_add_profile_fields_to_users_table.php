<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'student_id')) {
                $table->string('student_id', 40)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'department')) {
                $table->string('department', 80)->nullable()->after('student_id');
            }
            if (! Schema::hasColumn('users', 'bio')) {
                $table->string('bio', 280)->nullable()->after('department');
            }
            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path', 255)->nullable()->after('bio');
            }
            if (! Schema::hasColumn('users', 'preferred_service_mode')) {
                $table->string('preferred_service_mode', 20)->default('pickup')->after('bite_points');
            }
            if (! Schema::hasColumn('users', 'preferred_pickup_slot')) {
                $table->string('preferred_pickup_slot', 20)->default('asap')->after('preferred_service_mode');
            }
            if (! Schema::hasColumn('users', 'dietary_preference')) {
                $table->string('dietary_preference', 30)->nullable()->after('preferred_pickup_slot');
            }
            if (! Schema::hasColumn('users', 'notify_order_ready')) {
                $table->boolean('notify_order_ready')->default(true)->after('dietary_preference');
            }
            if (! Schema::hasColumn('users', 'notify_promos')) {
                $table->boolean('notify_promos')->default(true)->after('notify_order_ready');
            }
        });
    }

    public function down(): void
    {
        $cols = array_values(array_filter([
            'student_id',
            'department',
            'bio',
            'avatar_path',
            'preferred_service_mode',
            'preferred_pickup_slot',
            'dietary_preference',
            'notify_order_ready',
            'notify_promos',
        ], fn (string $col): bool => Schema::hasColumn('users', $col)));

        if ($cols !== []) {
            Schema::table('users', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
