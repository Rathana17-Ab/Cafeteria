<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Enums\VendorUserRole;
use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\SupplierService;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage4DPurchasingUiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_vendor_supplier_portals_enforce_tenant_isolation(): void
    {
        $vendors = app(VendorService::class);
        $suppliers = app(SupplierService::class);

        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);

        $ownerA = User::factory()->create(['email_verified_at' => now()]);
        $staffA = User::factory()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->create(['email_verified_at' => now()]);

        $vendorA = $vendors->createVendor(['name' => 'Alpha Coffee', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);
        $vendorB = $vendors->createVendor(['name' => 'Beta Cafe', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $vendorBSupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendorB->id, [
            'supplier_code' => 'BETA-ROAST',
            'name' => 'Beta Secret Roaster',
        ], $ownerB);

        // Unauthorized roles blocked from Admin purchasing
        $this->actingAs($student)->get(route('admin.purchasing.index'))->assertForbidden();
        $this->actingAs($ownerA)->get(route('admin.purchasing.index'))->assertForbidden();

        // University Manager manages university suppliers cleanly
        $this->actingAs($uniManager)->get(route('admin.purchasing.index'))->assertOk();
        $this->actingAs($uniManager)->get(route('admin.purchasing.suppliers.create'))->assertOk();
        $this->actingAs($uniManager)->post(route('admin.purchasing.suppliers.store'), [
            'ownership_type' => 'university_owned',
            'supplier_code' => 'uni-fresh-01',
            'name' => 'University Dairy Wholesale',
            'contact_name' => 'Dara',
            'payment_terms_days' => 15,
            'status' => 'active',
        ])->assertRedirect(route('admin.purchasing.index'));

        $uniSupplier = Supplier::where('supplier_code', 'UNI-FRESH-01')->firstOrFail();
        $this->assertTrue($uniSupplier->isUniversityOwned());

        $this->actingAs($uniManager)->get(route('admin.purchasing.suppliers.edit', $uniSupplier))->assertOk();
        $this->actingAs($uniManager)->put(route('admin.purchasing.suppliers.update', $uniSupplier), [
            'supplier_code' => 'UNI-FRESH-01',
            'name' => 'University Dairy & Co.',
            'payment_terms_days' => 30,
            'status' => 'active',
        ])->assertRedirect(route('admin.purchasing.index'));
        $this->assertSame('University Dairy & Co.', $uniSupplier->fresh()->name);

        // University Manager cannot see vendor suppliers even with ?ownership=vendor_operated
        $this->actingAs($uniManager)
            ->get(route('admin.purchasing.index', ['ownership' => 'vendor_operated']))
            ->assertOk()
            ->assertDontSee('BETA-ROAST');

        // SuperAdmin can audit vendor suppliers
        $this->actingAs($superAdmin)
            ->get(route('admin.purchasing.index', ['ownership' => 'vendor_operated']))
            ->assertOk()
            ->assertSee('BETA-ROAST');

        // Vendor A Portal Purchasing Isolation
        $this->actingAs($ownerA)->get(route('vendor.purchasing.index', $vendorA))->assertOk();
        $this->actingAs($ownerA)->post(route('vendor.purchasing.suppliers.store', $vendorA), [
            'supplier_code' => 'alp-beans-1',
            'name' => 'Alpha Bean Supply',
            'payment_terms_days' => 14,
        ])->assertRedirect(route('vendor.purchasing.index', $vendorA));

        $vendorASupplier = Supplier::where('supplier_code', 'ALP-BEANS-1')->firstOrFail();
        $this->assertSame($vendorA->id, $vendorASupplier->vendor_id);

        $this->actingAs($ownerA)
            ->get(route('vendor.purchasing.suppliers.edit', [$vendorA, $vendorASupplier]))
            ->assertOk();

        // Cross-tenant blocks
        $this->actingAs($ownerA)
            ->get(route('vendor.purchasing.suppliers.edit', [$vendorA, $vendorBSupplier]))
            ->assertNotFound();
        $this->actingAs($ownerB)->get(route('vendor.purchasing.index', $vendorA))->assertForbidden();
        $this->actingAs($uniManager)->get(route('vendor.purchasing.index', $vendorA))->assertForbidden();

        // Vendor Staff views overview but cannot register suppliers
        $this->actingAs($staffA)->get(route('vendor.purchasing.index', $vendorA))->assertOk();
        $this->actingAs($staffA)->post(route('vendor.purchasing.suppliers.store', $vendorA), [
            'name' => 'Forbidden Vendor Staff Supplier',
        ])->assertForbidden();
    }

    public function test_counter_purchasing_end_to_end_http_workflow_posts_stock_only_on_receipt(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $suppliers = app(SupplierService::class);

        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $uniStaff = User::factory()->create(['email_verified_at' => now()]);
        $uniCounter = Counter::create(['name' => 'Uni Commissary', 'slug' => 'uni-commissary', 'status' => 'active']);
        $uniCounter->users()->attach($uniStaff->id, ['role' => 'staff']);

        $ownerB = User::factory()->create(['email_verified_at' => now()]);
        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $superAdmin, $ownerB);
        $vendorBCounter = Counter::create(['name' => 'Beta Stall', 'slug' => 'beta-stall', 'status' => 'active']);
        $vendorBCounter = $vendors->assignCounterToVendor($vendorBCounter, $vendorB);

        $flour = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'FLOUR-01',
            'name' => 'Bread Flour',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 2,
            'default_reorder_level' => 500,
        ], $uniManager);

        $supplier = $suppliers->createSupplier(CounterOwnershipType::UniversityOwned, null, [
            'supplier_code' => 'SUP-MILL',
            'name' => 'Phnom Penh Flour Mill',
            'payment_terms_days' => 30,
        ], $uniManager);

        // 1. Staff creates & submits Purchase Request (zero stock!)
        $this->actingAs($uniStaff)->get(route('counter.purchasing.index', $uniCounter))->assertOk();
        $this->actingAs($uniStaff)->post(route('counter.purchasing.requests.store', $uniCounter), [
            'supplier_id' => $supplier->id,
            'justification' => 'Weekly bread batch',
            'submit_immediately' => '1',
            'lines' => [
                ['ingredient_id' => $flour->id, 'quantity_requested' => 1000, 'estimated_unit_cost' => 3],
            ],
        ])->assertRedirect(route('counter.purchasing.index', $uniCounter));

        $pr = PurchaseRequest::where('counter_id', $uniCounter->id)->firstOrFail();
        $this->assertSame(PurchaseRequestStatus::Submitted, $pr->status);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $flour->id)->first());

        // Staff blocked from approving or converting PR
        $this->actingAs($uniStaff)->post(route('counter.purchasing.requests.approve', [$uniCounter, $pr]))->assertForbidden();
        $this->actingAs($uniStaff)->post(route('counter.purchasing.requests.convert', [$uniCounter, $pr]), [
            'supplier_id' => $supplier->id,
        ])->assertForbidden();

        // 2. Manager approves PR & converts to Issued PO (still zero stock!)
        $this->actingAs($uniManager)->post(route('counter.purchasing.requests.approve', [$uniCounter, $pr]))
            ->assertRedirect(route('counter.purchasing.index', $uniCounter));
        $this->assertSame(PurchaseRequestStatus::Approved, $pr->fresh()->status);

        $this->actingAs($uniManager)->post(route('counter.purchasing.requests.convert', [$uniCounter, $pr]), [
            'supplier_id' => $supplier->id,
            'tax_amount' => 300,
            'issue_immediately' => '1',
        ])->assertRedirect();

        $po = PurchaseOrder::where('counter_id', $uniCounter->id)->firstOrFail();
        $this->assertSame(PurchaseOrderStatus::Issued, $po->status);
        $this->assertSame(PurchaseRequestStatus::Converted, $pr->fresh()->status);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $flour->id)->first());

        $this->actingAs($uniStaff)->get(route('counter.purchasing.orders.show', [$uniCounter, $po]))->assertOk();

        // 3. Staff marks Supplier Delivery (still zero stock!)
        $this->actingAs($uniStaff)->post(route('counter.purchasing.orders.in-delivery', [$uniCounter, $po]), [
            'delivery_reference' => 'TRK-1102',
        ])->assertRedirect(route('counter.purchasing.orders.show', [$uniCounter, $po]));
        $this->assertSame(PurchaseOrderStatus::InDelivery, $po->fresh()->status);
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $flour->id)->first());

        $poItem = $po->items()->firstOrFail();

        // 4. Staff records partial Goods Receipt (600g), THEN final Goods Receipt (400g) -> Stock increases ONLY now!
        $this->actingAs($uniStaff)->post(route('counter.purchasing.orders.receive', [$uniCounter, $po]), [
            'delivery_note_number' => 'DN-901',
            'lines' => [
                ['purchase_order_item_id' => $poItem->id, 'quantity_received' => 600, 'unit_cost' => 3],
            ],
        ])->assertRedirect(route('counter.purchasing.orders.show', [$uniCounter, $po]));

        $this->assertSame(PurchaseOrderStatus::PartiallyReceived, $po->fresh()->status);
        $invItem = InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $flour->id)->firstOrFail();
        $this->assertEquals(600.0, (float) $invItem->quantity_on_hand);

        $this->actingAs($uniStaff)->post(route('counter.purchasing.orders.receive', [$uniCounter, $po]), [
            'delivery_note_number' => 'DN-902',
            'lines' => [
                ['purchase_order_item_id' => $poItem->id, 'quantity_received' => 400, 'unit_cost' => 3],
            ],
        ])->assertRedirect(route('counter.purchasing.orders.show', [$uniCounter, $po]));

        $this->assertSame(PurchaseOrderStatus::Received, $po->fresh()->status);
        $this->assertEquals(1000.0, (float) $invItem->fresh()->quantity_on_hand);

        // 5. Invoices & Payment Recording (Staff blocked, Manager records & settles)
        $this->actingAs($uniStaff)->post(route('counter.purchasing.invoices.store', $uniCounter), [
            'supplier_id' => $supplier->id,
            'purchase_order_id' => $po->id,
            'invoice_number' => 'STAFF-NO',
            'invoice_date' => today()->toDateString(),
            'subtotal_amount' => 3000,
        ])->assertForbidden();

        $this->actingAs($uniManager)->get(route('counter.purchasing.invoices.index', $uniCounter))->assertOk();
        $this->actingAs($uniManager)->post(route('counter.purchasing.invoices.store', $uniCounter), [
            'supplier_id' => $supplier->id,
            'purchase_order_id' => $po->id,
            'invoice_number' => 'MILL-2026-01',
            'invoice_date' => today()->toDateString(),
            'subtotal_amount' => 3000,
            'tax_amount' => 300,
        ])->assertRedirect();

        $invoice = SupplierInvoice::where('invoice_number', 'MILL-2026-01')->firstOrFail();
        $this->actingAs($uniManager)->get(route('counter.purchasing.invoices.show', [$uniCounter, $invoice]))->assertOk();

        $this->actingAs($uniManager)->post(route('counter.purchasing.invoices.pay', [$uniCounter, $invoice]), [
            'amount' => 3300,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
            'reference_no' => 'WIRE-3300',
        ])->assertRedirect(route('counter.purchasing.invoices.show', [$uniCounter, $invoice]));

        $this->assertSame(SupplierInvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(0, $invoice->fresh()->remainingBalanceCents());

        // Cross-tenant access checks
        $this->actingAs($ownerB)->get(route('counter.purchasing.index', $uniCounter))->assertForbidden();
        $this->actingAs($uniManager)->get(route('counter.purchasing.index', $vendorBCounter))->assertForbidden();
        $this->actingAs($ownerB)->get(route('counter.purchasing.orders.show', [$vendorBCounter, $po]))->assertNotFound();
    }
}
