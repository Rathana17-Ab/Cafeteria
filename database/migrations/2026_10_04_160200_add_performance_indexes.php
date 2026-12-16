<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns the application filters on.
 *
 * The schema had no secondary indexes at all. SQLite does not create them for
 * foreign keys the way MySQL does, so on SQLite every "orders for this counter"
 * or "line items for this order" query was scanning the whole table — on the
 * seeded dataset that is tens of thousands of rows per page load.
 *
 * Composite indexes are ordered so the leading column is the one used alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status');
            $table->index('created_at');
            // Dashboard "recent orders" and the counter queue both read this.
            $table->index(['counter_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->index('order_id');
            $table->index('menu_item_id');
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->index(['counter_id', 'is_available']);
            $table->index(['category_id', 'is_available']);
        });

        Schema::table('counters', function (Blueprint $table) {
            $table->index('status');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->index(['wallet_id', 'created_at']);
        });

        Schema::table('counter_users', function (Blueprint $table) {
            // Resolving a user's counters is the first query every counter
            // screen makes.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('counter_users', fn (Blueprint $table) => $table->dropIndex(['user_id']));

        Schema::table('wallet_transactions', fn (Blueprint $table) => $table->dropIndex(['wallet_id', 'created_at']));

        Schema::table('counters', fn (Blueprint $table) => $table->dropIndex(['status']));

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropIndex(['counter_id', 'is_available']);
            $table->dropIndex(['category_id', 'is_available']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['order_id']);
            $table->dropIndex(['menu_item_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['counter_id', 'status']);
            $table->dropIndex(['user_id', 'status']);
        });
    }
};
