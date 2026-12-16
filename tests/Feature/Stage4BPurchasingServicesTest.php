<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\StockMovementType;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Enums\SupplierStatus;
use App\Enums\VendorUserRole;
use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\GoodsReceiptPostedNotification;
use App\Notifications\PurchaseOrderIssuedNotification;
use App\Notifications\PurchaseRequestSubmittedNotification;
use App\Services\InventoryService;
use App\Services\PurchasingService;
use App\Services\SupplierService;
use App\Services\VendorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Stage4BPurchasingServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_seven_step_purchasing_lifecycle_posts_stock_only_upon_goods_receipt(): void
    {
        Notification::fake();

        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $suppliers = app(SupplierService::class);
        $purchasing = app(PurchasingService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $uniStaff = User::factory()->create();
        $uniCounter = Counter::create(['name' => 'Uni Commissary', 'slug' => 'uni-commissary', 'status' => 'active']);
        $uniCounter->users()->attach($uniStaff->id, ['role' => 'staff']);

        $beans = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'COF-01',
            'name' => 'Espresso Roast Beans',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 10,
            'default_reorder_level' => 500,
        ], $uniManager);

        $supplier = $suppliers->createSupplier(CounterOwnershipType::UniversityOwned, null, [
            'name' => 'Phnom Penh Coffee Roasters',
            'contact_name' => 'Sokha',
            'email' => 'orders@roasters.example',
            'payment_terms_days' => 15,
        ], $uniManager);
        $this->assertStringStartsWith('SUP-', $supplier->supplier_code);

        // Step 1: Purchase Request created & submitted (ZERO stock added!)
        $pr = $purchasing->createRequest(
            counter: $uniCounter,
            lines: [
                ['ingredient_id' => $beans->id, 'quantity_requested' => 1000, 'estimated_unit_cost' => 12],
            ],
            actor: $uniStaff,
            supplier: $supplier,
            meta: ['justification' => 'Weekly espresso stock'],
            submitImmediately: true,
        );
        $this->assertSame(PurchaseRequestStatus::Submitted, $pr->status);
        $this->assertSame(12000, $pr->estimated_total);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $beans->id)->first());
        Notification::assertSentTo($uniManager, PurchaseRequestSubmittedNotification::class);

        // Staff cannot approve own PR
        try {
            $purchasing->approveRequest($pr, $uniStaff);
            $this->fail('Expected DomainException for staff approval.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Step 2: Manager approves PR (still ZERO stock!)
        $pr = $purchasing->approveRequest($pr, $uniManager);
        $this->assertSame(PurchaseRequestStatus::Approved, $pr->status);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $beans->id)->first());

        // Step 3: Convert approved PR into Issued Purchase Order (still ZERO stock!)
        $po = $purchasing->createOrderFromRequest(
            request: $pr,
            supplier: $supplier,
            actor: $uniManager,
            unitCostOverridesByIngredientId: [$beans->id => 14],
            meta: ['tax_amount' => 1400],
            issueImmediately: true,
        );
        $this->assertSame(PurchaseRequestStatus::Converted, $pr->fresh()->status);
        $this->assertSame(PurchaseOrderStatus::Issued, $po->status);
        $this->assertSame(14000, $po->subtotal_amount);
        $this->assertSame(15400, $po->total_amount);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $beans->id)->first());
        Notification::assertSentTo($uniStaff, PurchaseOrderIssuedNotification::class);

        // Step 4: Supplier Delivery dispatched (still ZERO stock!)
        $po = $purchasing->markInDelivery($po, 'TRK-8821');
        $this->assertSame(PurchaseOrderStatus::InDelivery, $po->status);
        $this->assertSame('TRK-8821', $po->delivery_reference);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $beans->id)->first());

        $poItem = $po->items()->firstOrFail();

        // Step 5a: Partial Goods Receipt #1 (600g @ 14 cents) -> stock increases NOW!
        $grn1 = $purchasing->receiveGoods(
            order: $po,
            lines: [
                ['purchase_order_item_id' => $poItem->id, 'quantity_received' => 600, 'unit_cost' => 14],
            ],
            receiver: $uniStaff,
            deliveryNoteNumber: 'DN-001',
        );
        $this->assertSame(8400, $grn1->total_received_value);
        $this->assertSame(PurchaseOrderStatus::PartiallyReceived, $po->fresh()->status);

        $invItem = InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $beans->id)->firstOrFail();
        $this->assertEquals(600.0, (float) $invItem->quantity_on_hand);
        $this->assertEquals(14.0, (float) $invItem->average_unit_cost);
        $this->assertFalse($invItem->is_low_stock);

        $mv1 = StockMovement::where('goods_receipt_id', $grn1->id)->firstOrFail();
        $this->assertSame(StockMovementType::Receiving, $mv1->type);
        $this->assertEquals(600.0, (float) $mv1->quantity_delta);
        Notification::assertSentTo($uniManager, GoodsReceiptPostedNotification::class);

        // Step 5b: Final Goods Receipt #2 (400g @ 19 cents -> weighted avg = (600*14 + 400*19)/1000 = 16 cents!)
        $grn2 = $purchasing->receiveGoods(
            order: $po,
            lines: [
                ['purchase_order_item_id' => $poItem->id, 'quantity_received' => 400, 'unit_cost' => 19],
            ],
            receiver: $uniStaff,
            deliveryNoteNumber: 'DN-002',
        );
        $this->assertSame(PurchaseOrderStatus::Received, $po->fresh()->status);
        $this->assertSame(1000.0, (float) $invItem->fresh()->quantity_on_hand);
        $this->assertEquals(16.0, (float) $invItem->fresh()->average_unit_cost);
        $this->assertSame(0.0, $poItem->fresh()->remainingQuantity());

        // Prevent cancelling PO once stock has been received
        try {
            $purchasing->cancelOrder($po, $uniManager);
            $this->fail('Expected DomainException when cancelling received PO.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Step 6: Record Supplier Invoice
        $invoice = $purchasing->recordInvoice(
            counter: $uniCounter,
            supplier: $supplier,
            data: [
                'invoice_number' => 'ROAST-2026-44',
                'subtotal_amount' => 16000,
                'tax_amount' => 1600,
            ],
            actor: $uniManager,
            po: $po,
            receipt: $grn2,
        );
        $this->assertSame(SupplierInvoiceStatus::Pending, $invoice->status);
        $this->assertSame(17600, $invoice->total_amount);

        // Step 7: Record Partial Payment + Settling Payment
        $pay1 = $purchasing->recordPayment(
            invoice: $invoice,
            amountCents: 10000,
            method: SupplierPaymentMethod::BankTransfer,
            actor: $uniManager,
            referenceNo: 'WIRE-01',
        );
        $this->assertSame(10000, $pay1->amount);
        $this->assertSame(SupplierInvoiceStatus::PartiallyPaid, $invoice->fresh()->status);
        $this->assertSame(7600, $invoice->fresh()->remainingBalanceCents());

        $purchasing->recordPayment(
            invoice: $invoice->fresh(),
            amountCents: 7600,
            method: SupplierPaymentMethod::Khqr,
            actor: $uniManager,
            referenceNo: 'KHQR-99',
        );
        $this->assertSame(SupplierInvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(0, $invoice->fresh()->remainingBalanceCents());

        // Overpayment / paid invoice blocked
        try {
            $purchasing->recordPayment($invoice->fresh(), 1, SupplierPaymentMethod::Cash, $uniManager);
            $this->fail('Expected DomainException on already paid invoice.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Also keep unused vendor/superAdmin smoke-checked inside test
        $vendor = $vendors->createVendor(['name' => 'Vendor X', 'contact_name' => 'VX'], $superAdmin);
        $this->assertNotNull($vendor->id);
    }

    public function test_purchasing_guards_block_over_receipt_inactive_suppliers_and_duplicate_invoices(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $suppliers = app(SupplierService::class);
        $purchasing = app(PurchasingService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $owner = User::factory()->create();
        $vendor = $vendors->createVendor(['name' => 'Boba Lab', 'contact_name' => 'Boba'], $superAdmin, $owner);
        $vendors->assignUser($vendor, $owner, VendorUserRole::Owner, $superAdmin);

        $counter = Counter::create(['name' => 'Boba Stand', 'slug' => 'boba-stand', 'status' => 'active']);
        $counter = $vendors->assignCounterToVendor($counter, $vendor);

        $tea = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendor->id, [
            'sku' => 'TEA-01',
            'name' => 'Oolong Tea',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 5,
            'default_reorder_level' => 200,
        ], $owner);

        $activeSupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendor->id, [
            'name' => 'Taiwan Tea Import',
        ], $owner);
        $inactiveSupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendor->id, [
            'name' => 'Paused Supplier',
            'status' => SupplierStatus::Inactive,
        ], $owner);

        // Inactive supplier cannot receive new PO
        try {
            $purchasing->createOrder($counter, $inactiveSupplier, [
                ['ingredient_id' => $tea->id, 'quantity_ordered' => 100],
            ], $owner);
            $this->fail('Expected DomainException for inactive supplier PO.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Draft PO cannot receive goods before issuance
        $draftPo = $purchasing->createOrder($counter, $activeSupplier, [
            ['ingredient_id' => $tea->id, 'quantity_ordered' => 100],
        ], $owner, issueImmediately: false);
        $poItem = $draftPo->items()->firstOrFail();

        try {
            $purchasing->receiveGoods($draftPo, [
                ['purchase_order_item_id' => $poItem->id, 'quantity_received' => 10],
            ], $owner);
            $this->fail('Expected DomainException receiving against Draft PO.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $issuedPo = $purchasing->issueOrder($draftPo, $owner);

        // Over-receipt beyond ordered quantity rejected
        try {
            $purchasing->receiveGoods($issuedPo, [
                ['purchase_order_item_id' => $poItem->id, 'quantity_received' => 101],
            ], $owner);
            $this->fail('Expected DomainException for over-receipt.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Duplicate invoice number for same supplier rejected
        $purchasing->recordInvoice($counter, $activeSupplier, [
            'invoice_number' => 'TTI-001',
            'subtotal_amount' => 500,
        ], $owner, $issuedPo);

        try {
            $purchasing->recordInvoice($counter, $activeSupplier, [
                'invoice_number' => 'TTI-001',
                'subtotal_amount' => 500,
            ], $owner, $issuedPo);
            $this->fail('Expected DomainException for duplicate supplier invoice number.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }
    }
}
