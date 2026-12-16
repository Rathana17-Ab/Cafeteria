<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_code', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->string('delivery_note_number', 80)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at');
            $table->unsignedBigInteger('total_received_value')->default(0);
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'received_at'], 'goods_receipts_counter_date_idx');
            $table->index(['purchase_order_id', 'received_at'], 'goods_receipts_po_date_idx');
        });

        Schema::create('goods_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity_received', 12, 3);
            $table->decimal('quantity_rejected', 12, 3)->default(0.000);
            $table->unsignedBigInteger('unit_cost')->default(0);
            $table->unsignedBigInteger('line_total')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['goods_receipt_id', 'purchase_order_item_id'], 'grn_items_receipt_po_item_unique');
        });

        Schema::create('supplier_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('internal_code', 40)->unique();
            $table->string('invoice_number', 80);
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('goods_receipt_id')->nullable()->constrained('goods_receipts')->nullOnDelete();
            $table->string('status', 24)->default('pending')->index();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('subtotal_amount')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['supplier_id', 'invoice_number'], 'supplier_invoices_number_unique');
            $table->index(['counter_id', 'status'], 'supplier_invoices_counter_status_idx');
            $table->index(['vendor_id', 'status'], 'supplier_invoices_vendor_status_idx');
        });

        Schema::create('supplier_payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_code', 40)->unique();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('supplier_invoice_id')->constrained('supplier_invoices')->restrictOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 32)->default('bank_transfer');
            $table->string('reference_no', 80)->nullable();
            $table->timestamp('paid_at');
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_invoice_id', 'paid_at'], 'supplier_payments_invoice_idx');
            $table->index(['counter_id', 'paid_at'], 'supplier_payments_counter_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
    }
};
