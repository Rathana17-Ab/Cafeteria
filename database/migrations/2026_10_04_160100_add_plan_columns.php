<?php

use App\Models\Category;
use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Adds the columns the system plan calls for that the schema was missing.
 *
 * Columns are added nullable and backfilled before any uniqueness is enforced,
 * because SQLite cannot add a NOT NULL or UNIQUE column to a table that already
 * has rows.
 *
 * Deliberate omissions:
 *  - counters.is_active: the existing status enum (active/inactive/maintenance)
 *    already expresses this and carries a third state worth keeping.
 *  - counters.assigned_user_id: superseded by the counter_users pivot, which
 *    allows a user to staff several counters at different privilege levels.
 *  - order_items.subtotal: derivable as unit_price * quantity, so storing it
 *    would only create a way for the two to disagree.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar')->nullable();
            $table->string('phone', 32)->nullable();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('slug')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->unsignedInteger('preparation_time')->default(15);
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('reference_no', 32)->nullable();
            $table->text('notes')->nullable();
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->decimal('balance_before', 12, 2)->nullable();
            $table->string('reference', 64)->nullable();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropColumn(['balance_before', 'reference']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['reference_no', 'notes']);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['preparation_time', 'sort_order']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'is_active', 'sort_order']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar', 'phone']);
        });
    }

    /**
     * Give every existing row the values the new columns expect, so the unique
     * indexes below can be created without collisions.
     */
    private function backfill(): void
    {
        foreach (Category::orderBy('id')->get() as $category) {
            DB::table('categories')->where('id', $category->id)->update([
                'slug' => $this->uniqueSlug($category->name, $category->id),
            ]);
        }

        foreach (Order::orderBy('id')->get() as $order) {
            DB::table('orders')->where('id', $order->id)->update([
                'reference_no' => $this->reference($order->id),
            ]);
        }

        $this->backfillLedgerHistory();

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('slug');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique('reference_no');
        });
    }

    private function backfillLedgerHistory(): void
    {
        // Walk each wallet's entries newest-first: every row knows the balance
        // it produced, so the balance before it follows by reversing the amount.
        $closing = [];

        foreach (DB::table('wallet_transactions')->orderByDesc('id')->get() as $transaction) {
            $after = $transaction->balance_after ?? $closing[$transaction->wallet_id] ?? null;

            if ($after === null) {
                continue;
            }

            $signed = $transaction->type === 'credit'
                ? (float) $transaction->amount
                : -(float) $transaction->amount;

            $before = round((float) $after - $signed, 2);

            DB::table('wallet_transactions')
                ->where('id', $transaction->id)
                ->update(['balance_before' => $before]);

            $closing[$transaction->wallet_id] = $before;
        }
    }

    private function reference(int $orderId): string
    {
        return 'ORD-'.str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
    }

    private function uniqueSlug(string $name, int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (Category::where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
};
