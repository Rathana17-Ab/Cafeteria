<?php

namespace Tests\Feature;

use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\ExpenseStatus;
use App\Enums\RentCycle;
use App\Enums\SettlementStatus;
use App\Enums\SupplierPaymentMethod;
use App\Enums\VendorUserRole;
use App\Models\Category;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AgreementService;
use App\Services\ExpenseService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SettlementService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage5DFinanceUiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_finance_hub_separates_university_and_vendor_books_and_manages_settlement_lifecycle(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $expenses = app(ExpenseService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 100000]);

        $uniCounter1 = Counter::create(['name' => 'Uni Grill', 'slug' => 'uni-grill', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni Drinks', 'slug' => 'uni-drinks', 'status' => 'active']);

        $owner = User::factory()->create();
        $vendor = $vendors->createVendor(['name' => 'Lotus Pho', 'contact_name' => 'Lotus'], $superAdmin, $owner);
        $vendorCounter = Counter::create(['name' => 'Lotus Stall', 'slug' => 'lotus-stall', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $agreement = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Lotus Hybrid 2026',
            'effective_from' => today()->subDays(5)->toDateString(),
            'fixed_rent_amount' => 1500,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Percentage->value,
            'commission_rate_bps' => 1000, // 10%
            'commission_fixed_amount' => 0,
        ], $superAdmin);
        $agreement = $agreements->submitForApproval($agreement, $superAdmin);
        $agreements->approveAndActivate($agreement, $superAdmin);

        $foodCat = Category::create(['name' => 'Mains', 'slug' => 'mains', 'is_active' => true]);
        $uniBurger = MenuItem::create([
            'category_id' => $foodCat->id, 'counter_id' => $uniCounter1->id, 'name' => 'Uni Burger', 'slug' => 'uni-burger', 'price' => 500, 'is_available' => true,
        ]);
        $vendorPho = MenuItem::create([
            'category_id' => $foodCat->id, 'counter_id' => $vendorCounter->id, 'name' => 'Beef Pho', 'slug' => 'beef-pho', 'price' => 2000, 'is_available' => true,
        ]);

        // University Wallet sale: $5.00
        $orders->place($student, [$uniBurger->id => 1], options: ['payment_method' => 'campus_wallet']);

        // Vendor Real KHQR sale ($20.00 -> commission $2.00) + Sandbox KHQR sale ($20.00 -> commission $2.00)
        $realOrder = $orders->place($student, [$vendorPho->id => 1], options: ['payment_method' => 'khqr_demo']);
        $payments->markKhqrPaid(Payment::findOrFail($realOrder->payment_id), bankHash: 'BAKONG-REAL-1234');

        $sandboxOrder = $orders->place($student, [$vendorPho->id => 1], options: ['payment_method' => 'khqr_demo']);
        $payments->markKhqrPaid(Payment::findOrFail($sandboxOrder->payment_id), bankHash: 'SANDBOX-TEST-5678');

        $uniCategories = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned);
        $utilCat = $uniCategories->firstWhere('code', 'UTILITIES') ?? $uniCategories->firstOrFail();

        // Admin views Finance Hub
        $this->actingAs($uniManager)
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Financial Overview')
            ->assertSee('Vendor Net Sales (Not Uni Revenue)')
            ->assertSee('$5.00')
            ->assertSee('$40.00')
            ->assertSee('Real Bakong KHQR')
            ->assertSee('$20.00')
            ->assertSee('Sandbox KHQR (Simulated)');

        // Create custom university expense category
        $this->actingAs($uniManager)
            ->post(route('admin.finance.categories.store'), [
                'ownership_type' => CounterOwnershipType::UniversityOwned->value,
                'code' => 'CLEANING',
                'name' => 'Deep Cleaning',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $this->assertDatabaseHas('expense_categories', [
            'ownership_type' => CounterOwnershipType::UniversityOwned->value,
            'vendor_id' => null,
            'code' => 'CLEANING',
        ]);

        // Record equal-split expense across two university counters ($6.00 -> $3.00 each)
        $this->actingAs($uniManager)
            ->post(route('admin.finance.expenses.store'), [
                'ownership_type' => CounterOwnershipType::UniversityOwned->value,
                'allocation_method' => ExpenseAllocationMethod::EqualSplit->value,
                'counter_ids' => [$uniCounter1->id, $uniCounter2->id],
                'expense_category_id' => $utilCat->id,
                'title' => 'Shared Campus Water',
                'amount' => 600,
                'incurred_on' => today()->toDateString(),
                'payment_method' => 'bank_transfer',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $parentExpense = Expense::where('title', 'Shared Campus Water')->whereNull('counter_id')->firstOrFail();
        $this->assertCount(2, $parentExpense->allocations);
        $this->assertSame(300, (int) $parentExpense->allocations->sum('amount') / 2);

        // Record & approve/void direct expense
        $this->actingAs($uniManager)
            ->post(route('admin.finance.expenses.store'), [
                'ownership_type' => CounterOwnershipType::UniversityOwned->value,
                'allocation_method' => ExpenseAllocationMethod::Direct->value,
                'counter_id' => $uniCounter1->id,
                'expense_category_id' => $utilCat->id,
                'title' => 'Grill Replacement',
                'amount' => 400,
                'incurred_on' => today()->toDateString(),
                'payment_method' => 'cash',
                'auto_approve' => 0,
            ])
            ->assertRedirect(route('admin.finance.index'));

        $directExpense = Expense::where('title', 'Grill Replacement')->firstOrFail();
        $this->assertSame(ExpenseStatus::Recorded, $directExpense->status);

        $this->actingAs($uniManager)
            ->post(route('admin.finance.expenses.approve', $directExpense))
            ->assertRedirect();
        $this->assertSame(ExpenseStatus::Approved, $directExpense->fresh()->status);

        $this->actingAs($uniManager)
            ->post(route('admin.finance.expenses.void', $directExpense), ['reason' => 'Duplicate entry'])
            ->assertRedirect();
        $this->assertSame(ExpenseStatus::Void, $directExpense->fresh()->status);

        // Settlements index + generate + finalize + record payout
        // Vendor platform collected = $40.00 (4000c); Commission 10% = 400c; Rent = 1500c -> Net Settlement = 2100c payable to vendor
        $this->actingAs($uniManager)
            ->get(route('admin.finance.settlements.index'))
            ->assertOk()
            ->assertSee('Vendor Counter Settlements');

        $this->actingAs($uniManager)
            ->post(route('admin.finance.settlements.generate'), [
                'counter_id' => $vendorCounter->id,
                'period_start' => today()->toDateString(),
                'period_end' => today()->toDateString(),
                'notes' => 'Weekly Lotus Pho run',
            ])
            ->assertRedirect();

        $settlement = CounterSettlement::where('counter_id', $vendorCounter->id)->firstOrFail();
        $this->assertSame(SettlementStatus::Draft, $settlement->status);
        $this->assertSame(4000, $settlement->net_sales_amount);
        $this->assertSame(2000, $settlement->khqr_real_collected_amount);
        $this->assertSame(2000, $settlement->khqr_sandbox_collected_amount);
        $this->assertSame(2100, $settlement->net_settlement_amount);

        $this->actingAs($uniManager)
            ->get(route('admin.finance.settlements.show', $settlement))
            ->assertOk()
            ->assertSee($settlement->settlement_code)
            ->assertSee('$21.00');

        $this->actingAs($uniManager)
            ->post(route('admin.finance.settlements.finalize', $settlement))
            ->assertRedirect(route('admin.finance.settlements.show', $settlement));
        $this->assertSame(SettlementStatus::Finalized, $settlement->fresh()->status);

        $this->actingAs($uniManager)
            ->post(route('admin.finance.settlements.payments.store', $settlement), [
                'amount' => 1100,
                'payment_method' => SupplierPaymentMethod::BankTransfer->value,
                'reference_no' => 'FT-001',
            ])
            ->assertRedirect(route('admin.finance.settlements.show', $settlement));

        $this->assertSame(SettlementStatus::PartiallySettled, $settlement->fresh()->status);
        $this->assertSame(1100, $settlement->fresh()->amount_settled);

        $this->actingAs($uniManager)
            ->post(route('admin.finance.settlements.payments.store', $settlement), [
                'amount' => 1000,
                'payment_method' => SupplierPaymentMethod::BankTransfer->value,
                'reference_no' => 'FT-002',
            ])
            ->assertRedirect(route('admin.finance.settlements.show', $settlement));

        $this->assertSame(SettlementStatus::Settled, $settlement->fresh()->status);
        $this->assertSame(0, $settlement->fresh()->remainingSettlementBalanceCents());

        // Student cannot access Admin Finance routes
        $this->actingAs($student)->get(route('admin.finance.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.finance.settlements.index'))->assertForbidden();
    }

    public function test_vendor_finance_portal_enforces_strict_owner_isolation_and_renders_statements(): void
    {
        $vendors = app(VendorService::class);
        $settlements = app(SettlementService::class);
        $expenses = app(ExpenseService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $ownerA = User::factory()->create();
        $managerA = User::factory()->create();
        $staffA = User::factory()->create();
        $ownerB = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Alpha Tea', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $managerA, VendorUserRole::Manager, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);

        $vendorB = $vendors->createVendor(['name' => 'Beta Tacos', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $counterA = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Alpha Stall', 'slug' => 'alpha-stall', 'status' => 'active']),
            $vendorA,
        );
        $counterB = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Beta Stall', 'slug' => 'beta-stall', 'status' => 'active']),
            $vendorB,
        );

        $settlementA = $settlements->generateSettlement($counterA, CarbonImmutable::today(), CarbonImmutable::today(), $uniManager, adjustmentsCents: 1200, finalizeImmediately: true);
        $settlementB = $settlements->generateSettlement($counterB, CarbonImmutable::today(), CarbonImmutable::today(), $uniManager, adjustmentsCents: 900, finalizeImmediately: true);

        // Vendor Owner A accesses own finance hub and statement
        $this->actingAs($ownerA)
            ->get(route('vendor.finance.index', $vendorA))
            ->assertOk()
            ->assertSee($vendorA->name . ' Financials')
            ->assertSee($settlementA->settlement_code)
            ->assertSee('$12.00')
            ->assertDontSee($settlementB->settlement_code);

        $this->actingAs($ownerA)
            ->get(route('vendor.finance.settlements.show', [$vendorA, $settlementA]))
            ->assertOk()
            ->assertSee($settlementA->settlement_code);

        // Cross-tenant settlement lookup on Vendor A route returns 404
        $this->actingAs($ownerA)
            ->get(route('vendor.finance.settlements.show', [$vendorA, $settlementB]))
            ->assertNotFound();

        // Owner A adds category, records & voids vendor expense
        $this->actingAs($ownerA)
            ->post(route('vendor.finance.categories.store', $vendorA), [
                'code' => 'ICE_BAG',
                'name' => 'Bagged Ice',
            ])
            ->assertRedirect(route('vendor.finance.index', $vendorA));

        $vendorCat = ExpenseCategory::where('vendor_id', $vendorA->id)->where('code', 'ICE_BAG')->firstOrFail();

        $this->actingAs($ownerA)
            ->post(route('vendor.finance.expenses.store', $vendorA), [
                'ownership_type' => CounterOwnershipType::VendorOperated->value,
                'vendor_id' => $vendorA->id,
                'allocation_method' => ExpenseAllocationMethod::Direct->value,
                'counter_id' => $counterA->id,
                'expense_category_id' => $vendorCat->id,
                'title' => 'Morning Ice',
                'amount' => 350,
                'incurred_on' => today()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('vendor.finance.index', $vendorA));

        $vendorExpense = Expense::where('title', 'Morning Ice')->firstOrFail();
        $this->assertSame($vendorA->id, $vendorExpense->vendor_id);

        $this->actingAs($ownerA)
            ->post(route('vendor.finance.expenses.void', [$vendorA, $vendorExpense]), ['reason' => 'Wrong date'])
            ->assertRedirect(route('vendor.finance.index', $vendorA));
        $this->assertSame(ExpenseStatus::Void, $vendorExpense->fresh()->status);

        // Non-owners & other tenants blocked with 403
        $this->actingAs($managerA)->get(route('vendor.finance.index', $vendorA))->assertForbidden();
        $this->actingAs($staffA)->get(route('vendor.finance.index', $vendorA))->assertForbidden();
        $this->actingAs($ownerB)->get(route('vendor.finance.index', $vendorA))->assertForbidden();
        $this->actingAs($uniManager)->get(route('vendor.finance.index', $vendorA))->assertForbidden();
    }

    public function test_counter_finance_hub_renders_pnl_records_direct_expenses_and_blocks_unauthorized_roles(): void
    {
        $vendors = app(VendorService::class);
        $expenses = app(ExpenseService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniCounterAdmin = User::factory()->create();
        $uniStaff = User::factory()->create();
        $otherCounterAdmin = User::factory()->create();

        $uniCounter = Counter::create(['name' => 'Uni Noodle', 'slug' => 'uni-noodle', 'status' => 'active']);
        $uniCounter->users()->attach($uniCounterAdmin->id, ['role' => 'admin']);
        $uniCounter->users()->attach($uniStaff->id, ['role' => 'staff']);

        $otherCounter = Counter::create(['name' => 'Other Counter', 'slug' => 'other-counter', 'status' => 'active']);
        $otherCounter->users()->attach($otherCounterAdmin->id, ['role' => 'admin']);

        $owner = User::factory()->create();
        $vendorManager = User::factory()->create();
        $vendor = $vendors->createVendor(['name' => 'Green Smoothies', 'contact_name' => 'Green'], $superAdmin, $owner);
        $vendors->assignUser($vendor, $vendorManager, VendorUserRole::Manager, $owner);
        $vendorCounter = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Smoothie Bar', 'slug' => 'smoothie-bar', 'status' => 'active']),
            $vendor,
        );
        $vendorCounter->users()->attach($vendorManager->id, ['role' => 'staff']);

        $uniCat = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned)->firstOrFail();
        $vendorCat = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id)->firstOrFail();

        // Counter Admin can view and record direct expense on assigned university counter
        $this->actingAs($uniCounterAdmin)
            ->get(route('counter.finance.index', $uniCounter))
            ->assertOk()
            ->assertSee($uniCounter->name . ' Financials');

        $this->actingAs($uniCounterAdmin)
            ->post(route('counter.finance.expenses.store', $uniCounter), [
                'expense_category_id' => $uniCat->id,
                'title' => 'Broth Pot',
                'amount' => 450,
                'incurred_on' => today()->toDateString(),
                'payment_method' => 'cash',
                'auto_approve' => 0,
            ])
            ->assertRedirect(route('counter.finance.index', $uniCounter));

        $counterExp = Expense::where('title', 'Broth Pot')->firstOrFail();
        $this->actingAs($uniCounterAdmin)
            ->post(route('counter.finance.expenses.approve', [$uniCounter, $counterExp]))
            ->assertRedirect(route('counter.finance.index', $uniCounter));
        $this->assertSame(ExpenseStatus::Approved, $counterExp->fresh()->status);

        // Vendor Manager can access counter finance for their own vendor's counter
        $this->actingAs($vendorManager)
            ->get(route('counter.finance.index', $vendorCounter))
            ->assertOk()
            ->assertSee('Vendor-Operated Counter');

        $this->actingAs($vendorManager)
            ->post(route('counter.finance.expenses.store', $vendorCounter), [
                'expense_category_id' => $vendorCat->id,
                'title' => 'Blender Blades',
                'amount' => 750,
                'incurred_on' => today()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('counter.finance.index', $vendorCounter));
        $this->assertDatabaseHas('expenses', [
            'counter_id' => $vendorCounter->id,
            'vendor_id' => $vendor->id,
            'title' => 'Blender Blades',
        ]);

        // Plain staff, cross-counter admins, and cross-tenant users are blocked
        $this->actingAs($uniStaff)->get(route('counter.finance.index', $uniCounter))->assertForbidden();
        $this->actingAs($otherCounterAdmin)->get(route('counter.finance.index', $uniCounter))->assertForbidden();
        $this->actingAs($vendorManager)->get(route('counter.finance.index', $uniCounter))->assertForbidden();
        $this->actingAs($uniCounterAdmin)->get(route('counter.finance.index', $vendorCounter))->assertForbidden();
    }
}
