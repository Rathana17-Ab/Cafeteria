<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorite_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'menu_item_id']);
        });

        Schema::create('menu_item_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 400)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'menu_item_id']);
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 120);
            $table->string('description', 255)->nullable();
            $table->string('discount_type', 20)->default('percent');
            $table->unsignedInteger('discount_value');
            $table->unsignedInteger('min_order_amount')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('bite_points')->default(150)->after('is_admin');
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->json('dietary_tags')->nullable()->after('is_available');
            $table->unsignedSmallInteger('prep_minutes')->default(8)->after('dietary_tags');
            $table->decimal('rating_avg', 3, 2)->default(4.60)->after('prep_minutes');
            $table->unsignedInteger('rating_count')->default(12)->after('rating_avg');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('service_mode', 30)->default('pickup')->after('pickup_slot');
            $table->string('payment_method', 30)->default('campus_wallet')->after('service_mode');
            $table->string('promo_code', 40)->nullable()->after('payment_method');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('promo_code');
            $table->unsignedInteger('points_redeemed')->default(0)->after('discount_amount');
            $table->unsignedInteger('points_earned')->default(0)->after('points_redeemed');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('customizations')->nullable()->after('price');
        });

        DB::table('promo_codes')->insert([
            [
                'code' => 'CAMPUS10',
                'title' => 'Campus 10% Off',
                'description' => 'Save 10% on any campus cafeteria order.',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order_amount' => 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'FRESH20',
                'title' => 'Fresh Break 20% Off',
                'description' => '20% off orders of $10.00 or more.',
                'discount_type' => 'percent',
                'discount_value' => 20,
                'min_order_amount' => 1000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'WELCOME5',
                'title' => '$5.00 Welcome Credit',
                'description' => '$5.00 instant discount on orders over $15.00.',
                'discount_type' => 'fixed',
                'discount_value' => 500,
                'min_order_amount' => 1500,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('customizations');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'service_mode',
                'payment_method',
                'promo_code',
                'discount_amount',
                'points_redeemed',
                'points_earned',
            ]);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['dietary_tags', 'prep_minutes', 'rating_avg', 'rating_count']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('bite_points');
        });

        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('menu_item_reviews');
        Schema::dropIfExists('favorite_menu_items');
    }
};
