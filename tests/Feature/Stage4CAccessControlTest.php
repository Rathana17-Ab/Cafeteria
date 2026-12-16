<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\SupplierPaymentMethod;
use App\Enums\SupplierStatus;
use App\Enums\VendorUserRole;
use App\Http\Requests\Counter\ConvertPurchaseRequestRequest;
use App\Http\Requests\Counter\ReceiveGoodsRequest;
use App\Http\Requests\Counter\RecordSupplierPaymentRequest;
use App\Http\Requests\Counter\RejectPurchaseRequestRequest;
use App\Http\Requests\Counter\StorePurchaseOrderRequest;
use App\Http\Requests\Counter\StorePurchaseRequestRequest;
use App\Http\Requests\Counter\StoreSupplierInvoiceRequest;
use App\Http\Requests\Purchasing\StoreSupplierRequest;
use App\Http\Requests\Purchasing\UpdateSupplierRequest;
use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Vendor;
use App\Services\InventoryService;
use App\Services\PurchasingService;
use App\Services\SupplierService;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Stage4CAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchasing_policies_enforce_role_hierarchy_and_ownership_isolation(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $suppliers = app(SupplierService::class);
        $purchasing = app(PurchasingService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $uniCounterAdmin = User::factory()->create();
        $uniCounterStaff = User::factory()->create();
        $student = User::factory()->create();

        $ownerA = User::factory()->create();
        $managerA = User::factory()->create();
        $staffA = User::factory()->create();
        $ownerB = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $managerA, VendorUserRole::Manager, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);
        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $uniCounter1 = Counter::create(['name' => 'Uni Main', 'slug' => 'uni-main', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni Annex', 'slug' => 'uni-annex', 'status' => 'active']);
        $uniCounter1->users()->attach($uniCounterAdmin->id, ['role' => 'admin']);
        $uniCounter1->users()->attach($uniCounterStaff->id, ['role' => 'staff']);

        $vendorACounter1 = Counter::create(['name' => 'Alpha Bar', 'slug' => 'alpha-bar', 'status' => 'active']);
        $vendorACounter1 = $vendors->assignCounterToVendor($vendorACounter1, $vendorA);
        $vendorACounter2 = Counter::create(['name' => 'Alpha Kiosk', 'slug' => 'alpha-kiosk', 'status' => 'active']);
        $vendorACounter2 = $vendors->assignCounterToVendor($vendorACounter2, $vendorA);
        $vendorACounter1->users()->attach($managerA->id, ['role' => 'admin']);
        $vendorACounter1->users()->attach($staffA->id, ['role' => 'staff']);

        $vendorBCounter = Counter::create(['name' => 'Beta Grill', 'slug' => 'beta-grill', 'status' => 'active']);
        $vendorBCounter = $vendors->assignCounterToVendor($vendorBCounter, $vendorB);

        $uniSupplier = $suppliers->createSupplier(CounterOwnershipType::UniversityOwned, null, ['name' => 'Uni Supply'], $uniManager);
        $vendorASupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendorA->id, ['name' => 'Alpha Supply'], $ownerA);
        $vendorBSupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendorB->id, ['name' => 'Beta Supply'], $ownerB);

        $uniIng = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'UNI-SUGAR', 'name' => 'Sugar', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 1, 'default_reorder_level' => 100,
        ], $uniManager);
        $vendorAIng = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'sku' => 'ALP-COFFEE', 'name' => 'Coffee', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 3, 'default_reorder_level' => 100,
        ], $ownerA);
        $vendorBIng = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorB->id, [
            'sku' => 'BET-TEA', 'name' => 'Tea', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 2, 'default_reorder_level' => 100,
        ], $ownerB);

        $uniPr = $purchasing->createRequest($uniCounter1, [['ingredient_id' => $uniIng->id, 'quantity_requested' => 500]], $uniCounterStaff, $uniSupplier, submitImmediately: true);
        $vendorAPr = $purchasing->createRequest($vendorACounter1, [['ingredient_id' => $vendorAIng->id, 'quantity_requested' => 500]], $staffA, $vendorASupplier, submitImmediately: true);

        $uniPo = $purchasing->createOrder($uniCounter1, $uniSupplier, [['ingredient_id' => $uniIng->id, 'quantity_ordered' => 500, 'unit_cost' => 1]], $uniManager);
        $vendorAPo = $purchasing->createOrder($vendorACounter1, $vendorASupplier, [['ingredient_id' => $vendorAIng->id, 'quantity_ordered' => 500, 'unit_cost' => 3]], $ownerA);
        $vendorBPo = $purchasing->createOrder($vendorBCounter, $vendorBSupplier, [['ingredient_id' => $vendorBIng->id, 'quantity_ordered' => 500, 'unit_cost' => 2]], $ownerB);

        $uniPoItem = $uniPo->items()->firstOrFail();
        $uniReceipt = $purchasing->receiveGoods($uniPo, [['purchase_order_item_id' => $uniPoItem->id, 'quantity_received' => 250]], $uniCounterStaff);
        $vendorAPoItem = $vendorAPo->items()->firstOrFail();
        $vendorAReceipt = $purchasing->receiveGoods($vendorAPo, [['purchase_order_item_id' => $vendorAPoItem->id, 'quantity_received' => 250]], $staffA);

        $uniInvoice = $purchasing->recordInvoice($uniCounter1, $uniSupplier, ['invoice_number' => 'U-INV-1', 'subtotal_amount' => 250], $uniManager, $uniPo, $uniReceipt);
        $vendorAInvoice = $purchasing->recordInvoice($vendorACounter1, $vendorASupplier, ['invoice_number' => 'A-INV-1', 'subtotal_amount' => 750], $ownerA, $vendorAPo, $vendorAReceipt);

        // SuperAdmin full purchasing visibility & approval
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-university-purchasing'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $vendorASupplier));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('approve', $vendorAPr));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('recordPayment', $vendorAInvoice));

        // University Manager: university purchasing only, blocked from vendors
        $this->assertTrue(Gate::forUser($uniManager)->allows('manage-university-purchasing'));
        $this->assertTrue(Gate::forUser($uniManager)->allows('manage-counter-purchasing', $uniCounter1));
        $this->assertTrue(Gate::forUser($uniManager)->allows('create', [Supplier::class, CounterOwnershipType::UniversityOwned, null]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('approve', $uniPr));
        $this->assertTrue(Gate::forUser($uniManager)->allows('recordPayment', $uniInvoice));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorASupplier));
        $this->assertFalse(Gate::forUser($uniManager)->allows('create', [Supplier::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAPr));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAPo));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAReceipt));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAInvoice));

        // University Staff vs Counter Admin on assigned counter
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('view', $uniSupplier));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('create', [Supplier::class, CounterOwnershipType::UniversityOwned, null]));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('create', [PurchaseRequest::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('receiveGoods', $uniPo));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('create', [GoodsReceipt::class, $uniCounter1]));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('approve', $uniPr));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('create', [PurchaseOrder::class, $uniCounter1]));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('recordPayment', $uniInvoice));
        $this->assertTrue(Gate::forUser($uniCounterAdmin)->allows('approve', $uniPr));
        $this->assertTrue(Gate::forUser($uniCounterAdmin)->allows('create', [PurchaseOrder::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniCounterAdmin)->allows('recordPayment', $uniInvoice));
        $this->assertFalse(Gate::forUser($uniCounterAdmin)->allows('create', [PurchaseRequest::class, $uniCounter2]));

        // Vendor A Owner & Manager vs Staff vs Vendor B
        $this->assertFalse(Gate::forUser($ownerA)->allows('manage-university-purchasing'));
        $this->assertTrue(Gate::forUser($ownerA)->allows('create', [Supplier::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertTrue(Gate::forUser($ownerA)->allows('approve', $vendorAPr));
        $this->assertTrue(Gate::forUser($ownerA)->allows('recordPayment', $vendorAInvoice));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $uniSupplier));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $vendorBSupplier));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $vendorBPo));

        $this->assertTrue(Gate::forUser($managerA)->allows('update', $vendorASupplier));
        $this->assertTrue(Gate::forUser($managerA)->allows('approve', $vendorAPr));
        $this->assertTrue(Gate::forUser($managerA)->allows('recordPayment', $vendorAInvoice));
        $this->assertFalse(Gate::forUser($managerA)->allows('create', [PurchaseOrder::class, $vendorACounter2]));

        $this->assertTrue(Gate::forUser($staffA)->allows('view', $vendorASupplier));
        $this->assertFalse(Gate::forUser($staffA)->allows('create', [Supplier::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertTrue(Gate::forUser($staffA)->allows('create', [PurchaseRequest::class, $vendorACounter1]));
        $this->assertTrue(Gate::forUser($staffA)->allows('receiveGoods', $vendorAPo));
        $this->assertFalse(Gate::forUser($staffA)->allows('approve', $vendorAPr));
        $this->assertFalse(Gate::forUser($staffA)->allows('create', [PurchaseOrder::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('create', [SupplierInvoice::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('recordPayment', $vendorAInvoice));

        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $vendorAInvoice));
        $this->assertFalse(Gate::forUser($student)->allows('view', $uniSupplier));
        $this->assertFalse(Gate::forUser($student)->allows('viewAny', [PurchaseRequest::class, $uniCounter1]));
    }

    public function test_purchasing_form_requests_enforce_authorization_ownership_and_financial_limits(): void
    {
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::post('/_test/admin/suppliers', fn (StoreSupplierRequest $r) => response()->json($r->validated()));
            Route::post('/_test/vendor/{vendor:slug}/suppliers', fn (StoreSupplierRequest $r, Vendor $vendor) => response()->json($r->validated()));
            Route::put('/_test/vendor/{vendor:slug}/suppliers/{supplier}', fn (UpdateSupplierRequest $r, Vendor $vendor, Supplier $supplier) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/pr', fn (StorePurchaseRequestRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/pr/{purchaseRequest}/reject', fn (RejectPurchaseRequestRequest $r, Counter $counter, PurchaseRequest $purchaseRequest) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/pr/{purchaseRequest}/convert', fn (ConvertPurchaseRequestRequest $r, Counter $counter, PurchaseRequest $purchaseRequest) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/po', fn (StorePurchaseOrderRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/po/{purchaseOrder}/receive', fn (ReceiveGoodsRequest $r, Counter $counter, PurchaseOrder $purchaseOrder) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/invoices', fn (StoreSupplierInvoiceRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/invoices/{supplierInvoice}/pay', fn (RecordSupplierPaymentRequest $r, Counter $counter, SupplierInvoice $supplierInvoice) => response()->json($r->validated()));
        });

        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $suppliers = app(SupplierService::class);
        $purchasing = app(PurchasingService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $ownerA = User::factory()->create();
        $staffA = User::factory()->create();
        $ownerB = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);
        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $vendorACounter = Counter::create(['name' => 'Alpha Stall', 'slug' => 'alpha-stall', 'status' => 'active']);
        $vendorACounter = $vendors->assignCounterToVendor($vendorACounter, $vendorA);
        $vendorACounter->users()->attach($staffA->id, ['role' => 'staff']);

        $uniSupplier = $suppliers->createSupplier(CounterOwnershipType::UniversityOwned, null, [
            'supplier_code' => 'UNI-SUP-1',
            'name' => 'Uni Supply',
        ], $uniManager);
        $vendorASupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'supplier_code' => 'ALP-SUP-1',
            'name' => 'Alpha Supply',
        ], $ownerA);
        $inactiveSupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'supplier_code' => 'ALP-OLD-1',
            'name' => 'Paused Supply',
            'status' => SupplierStatus::Inactive,
        ], $ownerA);

        $uniIng = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'UNI-OIL', 'name' => 'Cooking Oil', 'base_unit' => MeasurementUnit::Milliliter, 'standard_unit_cost' => 1, 'default_reorder_level' => 100,
        ], $uniManager);
        $vendorAIng = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'sku' => 'ALP-BEAN', 'name' => 'Arabica Bean', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 5, 'default_reorder_level' => 200,
        ], $ownerA);

        // Supplier requests: UniManager OK for uni, blocked for vendor; duplicate code -> 422
        $this->actingAs($uniManager)->postJson('/_test/admin/suppliers', [
            'ownership_type' => 'university_owned',
            'name' => 'New Uni Farm',
        ])->assertOk();

        $this->actingAs($uniManager)->postJson('/_test/admin/suppliers', [
            'ownership_type' => 'vendor_operated',
            'vendor_id' => $vendorA->id,
            'name' => 'Blocked Vendor Farm',
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/vendor/{$vendorA->slug}/suppliers", [
            'supplier_code' => 'alp-sup-1',
            'name' => 'Duplicate Code',
        ])->assertUnprocessable()->assertJsonValidationErrors('supplier_code');

        $this->actingAs($ownerB)->putJson("/_test/vendor/{$vendorA->slug}/suppliers/{$vendorASupplier->id}", [
            'supplier_code' => 'ALP-SUP-1',
            'name' => 'Hijack Attempt',
            'status' => 'active',
        ])->assertForbidden();

        // PR request: Staff OK for own counter ingredient, cross-owner ingredient -> 422
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/pr", [
            'supplier_id' => $vendorASupplier->id,
            'lines' => [
                ['ingredient_id' => $vendorAIng->id, 'quantity_requested' => 200],
            ],
        ])->assertOk();

        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/pr", [
            'lines' => [
                ['ingredient_id' => $uniIng->id, 'quantity_requested' => 100],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('lines.0.ingredient_id');

        $submittedPr = $purchasing->createRequest($vendorACounter, [['ingredient_id' => $vendorAIng->id, 'quantity_requested' => 200]], $staffA, $vendorASupplier, submitImmediately: true);

        // Reject & Convert: Staff blocked (403); Owner inactive supplier -> 422
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/pr/{$submittedPr->id}/reject", [
            'reason' => 'Not authorized',
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/pr/{$submittedPr->id}/convert", [
            'supplier_id' => $inactiveSupplier->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('supplier_id');

        // Direct PO: Staff blocked (403), Owner cross-owner supplier -> 422
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/po", [
            'supplier_id' => $vendorASupplier->id,
            'lines' => [['ingredient_id' => $vendorAIng->id, 'quantity_ordered' => 100, 'unit_cost' => 5]],
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/po", [
            'supplier_id' => $uniSupplier->id,
            'lines' => [['ingredient_id' => $vendorAIng->id, 'quantity_ordered' => 100, 'unit_cost' => 5]],
        ])->assertUnprocessable()->assertJsonValidationErrors('supplier_id');

        $po = $purchasing->createOrder($vendorACounter, $vendorASupplier, [
            ['ingredient_id' => $vendorAIng->id, 'quantity_ordered' => 100, 'unit_cost' => 5],
        ], $ownerA);
        $poItem = $po->items()->firstOrFail();

        // ReceiveGoodsRequest: Staff OK up to remaining, over-receipt -> 422
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/po/{$po->id}/receive", [
            'lines' => [['purchase_order_item_id' => $poItem->id, 'quantity_received' => 101]],
        ])->assertUnprocessable()->assertJsonValidationErrors('lines.0.quantity_received');

        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/po/{$po->id}/receive", [
            'delivery_note_number' => 'DN-20',
            'lines' => [['purchase_order_item_id' => $poItem->id, 'quantity_received' => 60]],
        ])->assertOk();

        // Invoices & Payments: Staff blocked (403); duplicate invoice & overpayment -> 422
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/invoices", [
            'supplier_id' => $vendorASupplier->id,
            'invoice_number' => 'STAFF-NO',
            'invoice_date' => now()->toDateString(),
            'subtotal_amount' => 300,
        ])->assertForbidden();

        $invoice = $purchasing->recordInvoice($vendorACounter, $vendorASupplier, [
            'invoice_number' => 'ALP-100',
            'subtotal_amount' => 500,
        ], $ownerA, $po);

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/invoices", [
            'supplier_id' => $vendorASupplier->id,
            'invoice_number' => 'ALP-100',
            'invoice_date' => now()->toDateString(),
            'subtotal_amount' => 500,
        ])->assertUnprocessable()->assertJsonValidationErrors('invoice_number');

        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/invoices/{$invoice->id}/pay", [
            'amount' => 200,
            'payment_method' => SupplierPaymentMethod::Cash->value,
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/invoices/{$invoice->id}/pay", [
            'amount' => 501,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('amount');

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/invoices/{$invoice->id}/pay", [
            'amount' => 500,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
            'reference_no' => 'WIRE-500',
        ])->assertOk();
    }
}
