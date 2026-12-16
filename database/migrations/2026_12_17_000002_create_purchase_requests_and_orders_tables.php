<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_code', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('status', 24)->default('draft')->index();
            $table->date('needed_by_date')->nullable();
            $table->unsignedBigInteger('estimated_total')->default(0);
            $table->string('justification', 500)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'status'], 'purchase_requests_counter_status_idx');
            $table->index(['vendor_id', 'status'], 'purchase_requests_vendor_status_idx');
        });

        Schema::create('purchase_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity_requested', 12, 3);
            $table->unsignedBigInteger('estimated_unit_cost')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['purchase_request_id', 'ingredient_id'], 'pr_items_request_ingredient_unique');
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('po_number', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('purchase_request_id')->nullable()->constrained('purchase_requests')->nullOnDelete();
            $table->string('status', 24)->default('draft')->index();
            $table->date('expected_delivery_date')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->string('delivery_reference', 80)->nullable();
            $table->unsignedBigInteger('subtotal_amount')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'status'], 'purchase_orders_counter_status_idx');
            $table->index(['vendor_id', 'status'], 'purchase_orders_vendor_status_idx');
            $table->index(['supplier_id', 'status'], 'purchase_orders_supplier_status_idx');
        });

        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity_ordered', 12, 3);
            $table->decimal('quantity_received', 12, 3)->default(0.000);
            $table->unsignedBigInteger('unit_cost')->default(0);
            $table->unsignedBigInteger('line_total')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['purchase_order_id', 'ingredient_id'], 'po_items_order_ingredient_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
