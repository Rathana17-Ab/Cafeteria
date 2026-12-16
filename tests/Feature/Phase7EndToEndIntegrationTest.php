<?php

namespace Tests\Feature;

use App\Enums\CashierSessionStatus;
use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\FinancialTransactionCategory;
use App\Enums\MeasurementUnit;
use App\Enums\OrderStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\RentCycle;
use App\Enums\SettlementStatus;
use App\Enums\StockMovementType;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Enums\VendorUserRole;
use App\Models\Category;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\FinancialTransaction;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AgreementService;
use App\Services\CashierSessionService;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PurchasingService;
use App\Services\RecipeService;
use App\Services\ReportService;
use App\Services\SupplierService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase7EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_hybrid_cafeteria_business_lifecycle_from_purchasing_to_student_checkout_settlement_and_reporting(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);
        $suppliers = app(SupplierService::class);
        $purchasing = app(PurchasingService::class);
        $inventory = app(InventoryService::class);
        $recipes = app(RecipeService::class);
        $ordersService = app(OrderService::class);
        $payments = app(PaymentService::class);
        $cashier = app(CashierSessionService::class);
        $expenses = app(ExpenseService::class);
        $reports = app(ReportService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $uniStaff = User::factory()->create();
        $vendorOwner = User::factory()->create();
        $vendorManager = User::factory()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 50000]);

        // 1. Hybrid Counters & Vendor Onboarding
        $uniCounter = Counter::create(['name' => 'Uni Grill', 'slug' => 'uni-grill', 'status' => 'active']);
        $uniCounter->users()->attach($uniStaff->id, ['role' => 'admin']);

        $vendor = $vendors->createVendor(['name' => 'Sakura Sushi', 'contact_name' => 'Sakura'], $superAdmin, $vendorOwner);
        $vendors->assignUser($vendor, $vendorManager, VendorUserRole::Manager, $vendorOwner);
        $vendorCounter = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Sakura Stall', 'slug' => 'sakura-stall', 'status' => 'active']),
            $vendor,
        );
        $vendorCounter->users()->attach($vendorManager->id, ['role' => 'admin']);

        // Agreement v1: Hybrid (10% + $0.50/order) + $10.00 monthly fixed rent
        $agreementV1 = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Sakura 2026 Terms',
            'effective_from' => today()->subDays(5)->toDateString(),
            'fixed_rent_amount' => 1000,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Hybrid->value,
            'commission_rate_bps' => 1000,
            'commission_fixed_amount' => 50,
        ], $superAdmin);
        $agreementV1 = $agreements->submitForApproval($agreementV1, $superAdmin);
        $agreements->approveAndActivate($agreementV1, $superAdmin);

        // 2. Purchasing & Stock Receiving Workflow (University Counter via PR -> PO -> Receipt -> Invoice -> AP Payment)
        $uniSupplier = $suppliers->createSupplier(CounterOwnershipType::UniversityOwned, null, [
            'name' => 'Phnom Fresh Supply', 'contact_name' => 'Supplier A',
        ], $uniManager);
        $uniSalmon = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'UNI-SALMON', 'name' => 'Fresh Salmon', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 10, 'default_reorder_level' => 150,
        ], $uniManager);

        $pr = $purchasing->createRequest(
            counter: $uniCounter,
            lines: [
                ['ingredient_id' => $uniSalmon->id, 'quantity_requested' => 500, 'estimated_unit_cost' => 10],
            ],
            actor: $uniStaff,
            supplier: $uniSupplier,
            meta: ['justification' => 'Daily salmon order'],
            submitImmediately: true,
        );
        $this->assertSame(PurchaseRequestStatus::Submitted, $pr->status);
        $pr = $purchasing->approveRequest($pr, $uniManager);
        $po = $purchasing->createOrderFromRequest($pr, $uniSupplier, $uniManager, issueImmediately: true);
        $po = $purchasing->markInDelivery($po, 'TRK-SAL-1');

        // Before goods receipt, stock is still 0!
        $this->assertNull(InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $uniSalmon->id)->first());

        $poLine = $po->items()->firstOrFail();
        $receipt = $purchasing->receiveGoods($po, [
            ['purchase_order_item_id' => $poLine->id, 'quantity_received' => 500, 'unit_cost' => 10],
        ], $uniStaff, 'DN-SAL-1');
        $this->assertSame(PurchaseOrderStatus::Received, $po->fresh()->status);

        $invItemUni = InventoryItem::where('counter_id', $uniCounter->id)->where('ingredient_id', $uniSalmon->id)->firstOrFail();
        $this->assertEquals(500.0, (float) $invItemUni->quantity_on_hand);

        $invoice = $purchasing->recordInvoice(
            counter: $uniCounter,
            supplier: $uniSupplier,
            data: [
                'invoice_number' => 'INV-SAL-100',
                'subtotal_amount' => 5000,
                'tax_amount' => 0,
            ],
            actor: $uniManager,
            po: $po,
            receipt: $receipt,
        );
        $purchasing->recordPayment($invoice, 5000, SupplierPaymentMethod::BankTransfer, $uniManager, 'PAY-SAL-100');
        $this->assertSame(SupplierInvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertTrue(FinancialTransaction::where('category', FinancialTransactionCategory::SupplierPayment->value)->exists());

        // Vendor stock receiving (direct)
        $sushiRice = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendor->id, [
            'sku' => 'SAK-RICE', 'name' => 'Sushi Rice', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 5, 'default_reorder_level' => 100,
        ], $vendorOwner);
        $inventory->receiveStock($vendorCounter, $sushiRice, 1000, 5, $vendorManager);

        $cat = Category::create(['name' => 'Entrees', 'slug' => 'entrees', 'is_active' => true]);
        $uniDish = MenuItem::create([
            'category_id' => $cat->id, 'counter_id' => $uniCounter->id, 'name' => 'Salmon Plate', 'slug' => 'salmon-plate', 'price' => 1500, 'is_available' => true,
        ]);
        $recipes->upsertRecipe($uniDish, ['yield_quantity' => 1, 'enforce_stock' => true], [
            ['ingredient_id' => $uniSalmon->id, 'quantity_required' => 100], // 100g @ 10c = 1000c COGS
        ], $uniManager);

        $vendorDish = MenuItem::create([
            'category_id' => $cat->id, 'counter_id' => $vendorCounter->id, 'name' => 'Sakura Roll', 'slug' => 'sakura-roll', 'price' => 1000, 'is_available' => true,
        ]);
        $recipes->upsertRecipe($vendorDish, ['yield_quantity' => 1, 'enforce_stock' => true], [
            ['ingredient_id' => $sushiRice->id, 'quantity_required' => 50], // 50g @ 5c = 250c COGS
        ], $vendorOwner);

        // 3. Student HTTP Mixed Multi-Counter Cart Checkout (Campus Wallet)
        $this->actingAs($student)->post(route('cart.add', $uniDish), ['quantity' => 1])->assertRedirect();
        $this->actingAs($student)->post(route('cart.add', $vendorDish), ['quantity' => 2])->assertRedirect();
        $this->actingAs($student)->get(route('checkout'))->assertOk()->assertSee('Salmon Plate')->assertSee('Sakura Roll');

        $this->actingAs($student)->post(route('orders.store'), [
            'payment_method' => 'campus_wallet',
            'service_mode' => 'pickup',
        ])->assertRedirect();

        $uniOrder = Order::where('counter_id', $uniCounter->id)->firstOrFail();
        $vendorWalletOrder = Order::where('counter_id', $vendorCounter->id)->firstOrFail();

        $this->assertSame(CounterOwnershipType::UniversityOwned, $uniOrder->ownership_type);
        $this->assertNull($uniOrder->vendor_id);
        $this->assertSame(CounterOwnershipType::VendorOperated, $vendorWalletOrder->ownership_type);
        $this->assertSame($vendor->id, $vendorWalletOrder->vendor_id);
        $this->assertSame($agreementV1->id, $vendorWalletOrder->business_agreement_id);

        // Stock deducted atomically on placement (500 - 100 = 400g; 1000 - 100 = 900g)
        $this->assertEquals(400.0, (float) $invItemUni->fresh()->quantity_on_hand);
        $invItemVendor = InventoryItem::where('counter_id', $vendorCounter->id)->where('ingredient_id', $sushiRice->id)->firstOrFail();
        $this->assertEquals(900.0, (float) $invItemVendor->quantity_on_hand);

        // Activating Agreement v2 later NEVER mutates historical Order ownership/agreement snapshot
        $agreementV2 = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Sakura Revised Higher Rate',
            'effective_from' => today()->toDateString(),
            'fixed_rent_amount' => 3000,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Percentage->value,
            'commission_rate_bps' => 2500,
            'commission_fixed_amount' => 0,
        ], $superAdmin);
        $agreementV2 = $agreements->submitForApproval($agreementV2, $superAdmin);
        $agreements->approveAndActivate($agreementV2, $superAdmin, 'Superseded V1', supersedeOverlapping: true);
        $this->assertSame($agreementV1->id, $vendorWalletOrder->fresh()->business_agreement_id);

        // 4. Prepared Food Rule: Once kitchen starts Preparing UniOrder, cancelling refunds wallet BUT does NOT return prepared salmon to stock!
        $ordersService->transition($uniOrder->fresh(), OrderStatus::Preparing);
        $ordersService->transition($uniOrder->fresh(), OrderStatus::Cancelled);
        $this->assertEquals(400.0, (float) $invItemUni->fresh()->quantity_on_hand);
        $this->assertSame(0, StockMovement::where('order_id', $uniOrder->id)->where('type', StockMovementType::SaleReversalRestock->value)->count());

        // Complete the vendor wallet order (2000c, comm = 200 + 50 = 250c under V1)
        $ordersService->transition($vendorWalletOrder->fresh(), OrderStatus::Completed);

        // 5. Cashier Session & Cash + Real KHQR Payments on Vendor Counter
        $session = $cashier->openSession($vendorCounter, $vendorManager, 2000, 'Lunch');
        $cashOrder = $ordersService->place($student, [$vendorDish->id => 1], options: ['payment_method' => 'counter_cash']); // 1000c, comm = 100c + 0? Under V2 (25% -> 250c!)
        $payments->confirmCashPayment($cashOrder, $vendorManager);
        $ordersService->transition($cashOrder->fresh(), OrderStatus::Completed);
        $closedSession = $cashier->closeSession($session->fresh(), $vendorManager, 2900, 'Short $1.00 coin'); // Expected 3000 -> -100c discrepancy
        $this->assertSame(CashierSessionStatus::Flagged, $closedSession->status);
        $cashier->approveSession($closedSession, $vendorOwner, 'Approved shortage');

        $khqrOrder = $ordersService->place($student, [$vendorDish->id => 1], options: ['payment_method' => 'khqr_demo']); // 1000c, comm under V2 = 250c
        $payments->markKhqrPaid(Payment::findOrFail($khqrOrder->payment_id), bankHash: 'BAKONG-REAL-999');
        $ordersService->transition($khqrOrder->fresh(), OrderStatus::Completed);

        // 6. Expenses, Vendor Settlement Payout & Executive Verification
        $uniCat = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned)->firstOrFail();
        $vendorCat = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id)->firstOrFail();
        $expenses->recordDirectExpense($uniCounter, $uniCat, ['title' => 'Grill Oil', 'amount' => 200, 'incurred_on' => today()->toDateString()], $uniManager);
        $expenses->recordDirectExpense($vendorCounter, $vendorCat, ['title' => 'Soy Sauce', 'amount' => 150, 'incurred_on' => today()->toDateString()], $vendorOwner);

        // Generate & finalize Sakura settlement: platform collected = 2000c (wallet) + 1000c (real khqr) = 3000c
        // Commission = 250c (v1 order) + 250c (v2 cash) + 250c (v2 khqr) = 750c; Rent (governing active V2) = 3000c
        // Net settlement = 3000c - 3750c = -750c (Receivable from Vendor!)
        $this->actingAs($uniManager)->post(route('admin.finance.settlements.generate'), [
            'counter_id' => $vendorCounter->id,
            'period_start' => today()->toDateString(),
            'period_end' => today()->toDateString(),
            'finalize_immediately' => 1,
        ])->assertRedirect();

        $settlement = CounterSettlement::where('counter_id', $vendorCounter->id)->firstOrFail();
        $this->assertSame(SettlementStatus::Finalized, $settlement->status);
        $this->assertSame(-750, $settlement->net_settlement_amount);

        // Collect full receivable from vendor -> settlement becomes Settled ($0.00 remaining)
        $this->actingAs($uniManager)->post(route('admin.finance.settlements.payments.store', $settlement), [
            'amount' => 750,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
            'reference_no' => 'VEND-REMIT-750',
        ])->assertRedirect(route('admin.finance.settlements.show', $settlement));
        $this->assertSame(SettlementStatus::Settled, $settlement->fresh()->status);

        // Vendor Owner views settled statement in tenant-isolated portal
        $this->actingAs($vendorOwner)
            ->get(route('vendor.finance.settlements.show', [$vendor, $settlement]))
            ->assertOk()
            ->assertSee($settlement->settlement_code)
            ->assertSee('$7.50');

        // Executive reports reflect full integration accurately
        $exec = $reports->executiveReportData(CarbonImmutable::today()->startOfDay(), CarbonImmutable::today()->endOfDay());
        $h = $exec['hybrid'];
        $this->assertSame(4, $h['total_orders']);
        $this->assertSame(3, $h['completed_orders']);
        $this->assertSame(1, $h['cancelled_orders']);
        $this->assertSame(1500, $h['refunds_cents']); // uniOrder cancelled
        $this->assertSame(4000, $h['vendor_net_sales_cents']); // 2000 + 1000 + 1000
        $this->assertSame(0, $h['university_net_sales_cents']); // uniOrder cancelled!
        $this->assertSame(750, $h['university_commission_income_cents']);
        $this->assertSame(3000, $h['university_rental_income_cents']);
        $this->assertSame(1, $h['cash_discrepancy_count']);
        $this->assertSame(-100, $h['cash_discrepancy_net_cents']);
        $this->assertSame(0, $h['outstanding_payable_cents']);
        $this->assertSame(0, $h['outstanding_receivable_cents']);
    }

    public function test_cross_tenant_and_role_security_envelope_across_all_phases(): void
    {
        $vendors = app(VendorService::class);
        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 1000]);

        $vendorA = $vendors->createVendor(['name' => 'Vendor One', 'contact_name' => 'V1'], $superAdmin, $ownerA);
        $vendorB = $vendors->createVendor(['name' => 'Vendor Two', 'contact_name' => 'V2'], $superAdmin, $ownerB);

        $counterA = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Counter One', 'slug' => 'counter-one', 'status' => 'active']),
            $vendorA,
        );

        // Phase 0 Security: Arbitrary student wallet topup via API stays rejected
        Sanctum::actingAs($student);
        $this->postJson('/api/v1/wallet/topup', ['amount' => 50000])->assertForbidden();
        $this->assertSame(1000, (int) $student->wallet->fresh()->balance);

        // Phase 1-5 Cross-Tenant Isolation: Vendor B Owner cannot touch Vendor A portal or Counter A
        $this->actingAs($ownerB)->get(route('vendor.dashboard', $vendorA))->assertForbidden();
        $this->actingAs($ownerB)->get(route('vendor.inventory.index', $vendorA))->assertForbidden();
        $this->actingAs($ownerB)->get(route('vendor.purchasing.index', $vendorA))->assertForbidden();
        $this->actingAs($ownerB)->get(route('vendor.finance.index', $vendorA))->assertForbidden();
        $this->actingAs($ownerB)->get(route('counter.dashboard', $counterA))->assertForbidden();

        // Phase 1-6 Admin & University Boundaries
        $this->actingAs($uniManager)->get(route('vendor.finance.index', $vendorA))->assertForbidden();
        $this->actingAs($uniManager)->post(route('admin.users.toggle-admin', $student))->assertForbidden();
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.finance.index'))->assertForbidden();
    }
}
