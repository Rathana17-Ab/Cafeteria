<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->decimal('quantity_on_hand', 12, 3)->default(0.000);
            $table->decimal('reorder_level', 12, 3)->default(0.000);
            $table->decimal('average_unit_cost', 12, 2)->default(0.00);
            $table->boolean('is_low_stock')->default(false)->index();
            $table->timestamp('last_received_at')->nullable();
            $table->timestamp('last_counted_at')->nullable();
            $table->timestamps();

            $table->unique(['counter_id', 'ingredient_id'], 'inventory_counter_ingredient_unique');
            $table->index(['counter_id', 'is_low_stock'], 'inventory_counter_low_stock_idx');
            $table->index(['vendor_id', 'is_low_stock'], 'inventory_vendor_low_stock_idx');
        });

        Schema::create('stock_transfers', function (Blueprint $table): void {
            $table->id();
            $table->string('transfer_code', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('from_counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('to_counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->string('status', 24)->default('completed')->index();
            $table->string('reason', 255);
            $table->string('notes', 500)->nullable();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['from_counter_id', 'created_at'], 'stock_transfers_from_idx');
            $table->index(['to_counter_id', 'created_at'], 'stock_transfers_to_idx');
        });

        Schema::create('stock_counts', function (Blueprint $table): void {
            $table->id();
            $table->string('count_code', 40)->unique();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('counted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'status'], 'stock_counts_counter_status_idx');
        });

        Schema::create('stock_count_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_count_id')->constrained('stock_counts')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('system_quantity', 12, 3);
            $table->decimal('counted_quantity', 12, 3);
            $table->decimal('variance_quantity', 12, 3)->default(0.000);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->decimal('variance_cost', 12, 2)->default(0.00);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['stock_count_id', 'inventory_item_id'], 'stock_count_items_unique');
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->string('movement_code', 40)->unique();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('type', 32)->index();
            $table->decimal('quantity_delta', 12, 3);
            $table->decimal('quantity_before', 12, 3);
            $table->decimal('quantity_after', 12, 3);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->decimal('total_cost', 12, 2)->default(0.00);
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('stock_transfer_id')->nullable()->constrained('stock_transfers')->nullOnDelete();
            $table->foreignId('stock_count_id')->nullable()->constrained('stock_counts')->nullOnDelete();
            $table->unsignedBigInteger('goods_receipt_id')->nullable()->index();
            $table->string('reference', 80)->nullable();
            $table->string('reason', 255);
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['inventory_item_id', 'occurred_at'], 'stock_movements_item_occurred_idx');
            $table->index(['counter_id', 'type', 'occurred_at'], 'stock_movements_counter_type_idx');
            $table->index(['order_id', 'type'], 'stock_movements_order_type_idx');
            $table->index(['order_item_id', 'ingredient_id', 'type'], 'stock_movements_order_item_idemp_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_count_items');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('inventory_items');
    }
};
