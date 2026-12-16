<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Enums\SupplierStatus;
use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\VendorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Stage4APurchasingFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchasing_models_relationships_casts_and_stock_receipt_links_work(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);

        $admin = User::factory()->superAdmin()->create();
        $uniCounter = Counter::create(['name' => 'Uni Main Kitchen', 'slug' => 'uni-main-kitchen', 'status' => 'active']);
        $vendor = $vendors->createVendor(['name' => 'Kopi Vendor', 'contact_name' => 'Kopi'], $admin);
        $vendorCounter = Counter::create(['name' => 'Kopi Stall', 'slug' => 'kopi-stall', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $uniSupplier = Supplier::create([
            'supplier_code' => 'sup-uni-01',
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'name' => 'Cambodia Wholesale Co.',
            'payment_terms_days' => 30,
            'created_by' => $admin->id,
        ]);
        $this->assertSame('SUP-UNI-01', $uniSupplier->supplier_code);
        $this->assertTrue($uniSupplier->isUniversityOwned());
        $this->assertTrue($uniSupplier->isActive());
        $this->assertSame(SupplierStatus::Active, $uniSupplier->status);

        $vendorSupplier = Supplier::create([
            'supplier_code' => 'sup-ven-01',
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendor->id,
            'name' => 'Highland Coffee Beans Ltd.',
            'created_by' => $admin->id,
        ]);
        $this->assertTrue($vendorSupplier->isVendorOwned());
        $this->assertSame($vendor->id, $vendorSupplier->vendor_id);

        $rice = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'RICE-01',
            'name' => 'Jasmine Rice',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 2,
            'default_reorder_level' => 1000,
        ], $admin);

        $pr = PurchaseRequest::create([
            'request_code' => 'PR-2026-0001',
            'counter_id' => $uniCounter->id,
            'supplier_id' => $uniSupplier->id,
            'status' => PurchaseRequestStatus::Approved,
            'estimated_total' => 2000,
            'requested_by' => $admin->id,
        ]);

        $prItem = PurchaseRequestItem::create([
            'purchase_request_id' => $pr->id,
            'ingredient_id' => $rice->id,
            'quantity_requested' => 1000,
            'estimated_unit_cost' => 2,
        ]);
        $this->assertSame(2000, $prItem->estimatedLineTotalCents());

        $po = PurchaseOrder::create([
            'po_number' => 'PO-2026-0001',
            'counter_id' => $uniCounter->id,
            'supplier_id' => $uniSupplier->id,
            'purchase_request_id' => $pr->id,
            'status' => PurchaseOrderStatus::Issued,
            'subtotal_amount' => 2000,
            'tax_amount' => 200,
            'total_amount' => 2200,
            'created_by' => $admin->id,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'ingredient_id' => $rice->id,
            'quantity_ordered' => 1000,
            'unit_cost' => 2,
        ]);
        $this->assertSame(2000, $poItem->line_total);
        $this->assertSame(1000.0, $poItem->remainingQuantity());

        $receipt = GoodsReceipt::create([
            'receipt_code' => 'GRN-2026-0001',
            'counter_id' => $uniCounter->id,
            'supplier_id' => $uniSupplier->id,
            'purchase_order_id' => $po->id,
            'received_by' => $admin->id,
            'total_received_value' => 1000,
        ]);

        $receiptItem = GoodsReceiptItem::create([
            'goods_receipt_id' => $receipt->id,
            'purchase_order_item_id' => $poItem->id,
            'ingredient_id' => $rice->id,
            'quantity_received' => 500,
            'unit_cost' => 2,
        ]);
        $this->assertSame(1000, $receiptItem->line_total);

        $movement = $inventory->receiveStock(
            counter: $uniCounter,
            ingredient: $rice,
            quantity: 500,
            unitCostCents: 2,
            actor: $admin,
            reason: 'Goods receipt posted',
            reference: $receipt->receipt_code,
            goodsReceiptId: $receipt->id,
        );
        $this->assertSame($receipt->id, $movement->goodsReceipt?->id);
        $this->assertCount(1, $receipt->stockMovements);

        $invoice = SupplierInvoice::create([
            'internal_code' => 'INV-2026-0001',
            'invoice_number' => 'VND-INV-9001',
            'counter_id' => $uniCounter->id,
            'supplier_id' => $uniSupplier->id,
            'purchase_order_id' => $po->id,
            'goods_receipt_id' => $receipt->id,
            'status' => SupplierInvoiceStatus::Pending,
            'invoice_date' => now()->toDateString(),
            'subtotal_amount' => 1000,
            'tax_amount' => 100,
            'total_amount' => 1100,
            'amount_paid' => 0,
            'recorded_by' => $admin->id,
        ]);
        $this->assertSame(1100, $invoice->remainingBalanceCents());

        $payment = SupplierPayment::create([
            'payment_code' => 'SPAY-2026-0001',
            'supplier_id' => $uniSupplier->id,
            'supplier_invoice_id' => $invoice->id,
            'counter_id' => $uniCounter->id,
            'amount' => 600,
            'payment_method' => SupplierPaymentMethod::BankTransfer,
            'recorded_by' => $admin->id,
        ]);

        $this->assertSame(CounterOwnershipType::UniversityOwned, $payment->ownership_type);
        $this->assertSame($uniCounter->id, $payment->counter_id);
        $this->assertCount(1, $uniCounter->purchaseOrders);
        $this->assertCount(1, $uniCounter->goodsReceipts);
        $this->assertCount(1, $uniCounter->supplierInvoices);
        $this->assertCount(1, $uniCounter->supplierPayments);
        $this->assertCount(1, $vendor->suppliers);
        $this->assertSame($vendorCounter->vendor_id, $vendorSupplier->vendor_id);
    }

    public function test_ownership_boundaries_over_limits_and_immutability_guards_hold(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);

        $admin = User::factory()->superAdmin()->create();
        $uniCounter = Counter::create(['name' => 'Uni Bistro', 'slug' => 'uni-bistro', 'status' => 'active']);
        $vendor = $vendors->createVendor(['name' => 'Vendor One', 'contact_name' => 'V1'], $admin);
        $vendorCounter = Counter::create(['name' => 'V1 Stall', 'slug' => 'v1-stall', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $uniSupplier = Supplier::create([
            'supplier_code' => 'SUP-U1',
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'name' => 'Uni Dairy',
        ]);
        $vendorSupplier = Supplier::create([
            'supplier_code' => 'SUP-V1',
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendor->id,
            'name' => 'Vendor Dairy',
        ]);

        $vendorIngredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendor->id, [
            'sku' => 'V-MILK',
            'name' => 'Vendor Milk',
            'base_unit' => MeasurementUnit::Milliliter,
            'standard_unit_cost' => 1,
            'default_reorder_level' => 100,
        ], $admin);

        // Vendor supplier without vendor_id rejected
        try {
            Supplier::create([
                'supplier_code' => 'SUP-BAD',
                'ownership_type' => CounterOwnershipType::VendorOperated,
                'name' => 'Missing Vendor',
            ]);
            $this->fail('Expected DomainException for missing vendor_id.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Cross-owner PO rejected
        try {
            PurchaseOrder::create([
                'po_number' => 'PO-BAD',
                'counter_id' => $uniCounter->id,
                'supplier_id' => $vendorSupplier->id,
                'subtotal_amount' => 100,
                'total_amount' => 100,
            ]);
            $this->fail('Expected DomainException for cross-owner PO.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Cross-owner PR ingredient rejected
        $pr = PurchaseRequest::create([
            'request_code' => 'PR-U1',
            'counter_id' => $uniCounter->id,
            'supplier_id' => $uniSupplier->id,
        ]);
        try {
            PurchaseRequestItem::create([
                'purchase_request_id' => $pr->id,
                'ingredient_id' => $vendorIngredient->id,
                'quantity_requested' => 100,
                'estimated_unit_cost' => 1,
            ]);
            $this->fail('Expected DomainException for cross-owner PR line ingredient.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Over-receipt & invoice overpayment rejected, and posted receipts/payments immutable
        $po = PurchaseOrder::create([
            'po_number' => 'PO-V1',
            'counter_id' => $vendorCounter->id,
            'supplier_id' => $vendorSupplier->id,
            'subtotal_amount' => 1000,
            'total_amount' => 1000,
        ]);
        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'ingredient_id' => $vendorIngredient->id,
            'quantity_ordered' => 100,
            'unit_cost' => 10,
        ]);

        try {
            $poItem->update(['quantity_received' => 101]);
            $this->fail('Expected DomainException for quantity_received exceeding ordered.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $receipt = GoodsReceipt::create([
            'receipt_code' => 'GRN-V1',
            'counter_id' => $vendorCounter->id,
            'supplier_id' => $vendorSupplier->id,
            'purchase_order_id' => $po->id,
            'total_received_value' => 500,
        ]);
        $receiptItem = GoodsReceiptItem::create([
            'goods_receipt_id' => $receipt->id,
            'purchase_order_item_id' => $poItem->id,
            'ingredient_id' => $vendorIngredient->id,
            'quantity_received' => 50,
            'unit_cost' => 10,
        ]);

        try {
            $receiptItem->update(['quantity_received' => 40]);
            $this->fail('Expected LogicException on GoodsReceiptItem update.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        try {
            $receipt->delete();
            $this->fail('Expected LogicException on GoodsReceipt delete.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        try {
            SupplierInvoice::create([
                'internal_code' => 'INV-BAD',
                'invoice_number' => 'BAD-1',
                'counter_id' => $vendorCounter->id,
                'supplier_id' => $vendorSupplier->id,
                'invoice_date' => now()->toDateString(),
                'total_amount' => 500,
                'amount_paid' => 600,
            ]);
            $this->fail('Expected DomainException for overpayment.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $invoice = SupplierInvoice::create([
            'internal_code' => 'INV-OK',
            'invoice_number' => 'OK-1',
            'counter_id' => $vendorCounter->id,
            'supplier_id' => $vendorSupplier->id,
            'invoice_date' => now()->toDateString(),
            'total_amount' => 500,
            'amount_paid' => 0,
        ]);
        $payment = SupplierPayment::create([
            'payment_code' => 'PAY-1',
            'supplier_id' => $vendorSupplier->id,
            'supplier_invoice_id' => $invoice->id,
            'counter_id' => $vendorCounter->id,
            'amount' => 250,
        ]);

        try {
            $payment->update(['amount' => 300]);
            $this->fail('Expected LogicException on SupplierPayment update.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }
    }
}
