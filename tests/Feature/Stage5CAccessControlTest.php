<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\FinancialDirection;
use App\Enums\FinancialTransactionCategory;
use App\Enums\SettlementStatus;
use App\Enums\SupplierPaymentMethod;
use App\Enums\VendorUserRole;
use App\Http\Requests\Finance\GenerateSettlementRequest;
use App\Http\Requests\Finance\RecordSettlementPaymentRequest;
use App\Http\Requests\Finance\StoreExpenseCategoryRequest;
use App\Http\Requests\Finance\StoreExpenseRequest;
use App\Http\Requests\Finance\VoidExpenseRequest;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ExpenseService;
use App\Services\SettlementService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Stage5CAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_policies_enforce_strict_role_and_tenant_boundaries(): void
    {
        $vendors = app(VendorService::class);
        $expenses = app(ExpenseService::class);
        $settlements = app(SettlementService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $uniAdmin = User::factory()->create();
        $uniStaff = User::factory()->create();
        $student = User::factory()->create();

        $ownerA = User::factory()->create();
        $managerA = User::factory()->create();
        $staffA = User::factory()->create();
        $ownerB = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Alpha Tea', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $managerA, VendorUserRole::Manager, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);
        $vendorB = $vendors->createVendor(['name' => 'Beta Bento', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $uniCounter = Counter::create(['name' => 'Uni Main', 'slug' => 'uni-main', 'status' => 'active']);
        $uniCounter->users()->attach($uniAdmin->id, ['role' => 'admin']);
        $uniCounter->users()->attach($uniStaff->id, ['role' => 'staff']);

        $vendorACounter1 = Counter::create(['name' => 'Alpha 1', 'slug' => 'alpha-1', 'status' => 'active']);
        $vendorACounter1 = $vendors->assignCounterToVendor($vendorACounter1, $vendorA);
        $vendorACounter2 = Counter::create(['name' => 'Alpha 2', 'slug' => 'alpha-2', 'status' => 'active']);
        $vendorACounter2 = $vendors->assignCounterToVendor($vendorACounter2, $vendorA);
        $vendorACounter1->users()->attach($managerA->id, ['role' => 'admin']);
        $vendorACounter1->users()->attach($staffA->id, ['role' => 'staff']);

        $vendorBCounter = Counter::create(['name' => 'Beta 1', 'slug' => 'beta-1', 'status' => 'active']);
        $vendorBCounter = $vendors->assignCounterToVendor($vendorBCounter, $vendorB);

        $uniCat = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned)->firstOrFail();
        $vendorACat = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendorA->id)->firstOrFail();
        $vendorBCat = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendorB->id)->firstOrFail();

        $uniExp = $expenses->recordDirectExpense($uniCounter, $uniCat, ['title' => 'Power', 'amount' => 500], $uniAdmin);
        $vendorAExp = $expenses->recordDirectExpense($vendorACounter1, $vendorACat, ['title' => 'Ice', 'amount' => 300], $managerA);
        $vendorBExp = $expenses->recordDirectExpense($vendorBCounter, $vendorBCat, ['title' => 'Gas', 'amount' => 400], $ownerB);

        $settlementA = $settlements->generateSettlement($vendorACounter1, CarbonImmutable::today(), CarbonImmutable::today(), $uniManager, adjustmentsCents: 1000);
        $settlementB = $settlements->generateSettlement($vendorBCounter, CarbonImmutable::today(), CarbonImmutable::today(), $uniManager, adjustmentsCents: 500);

        $vendorATx = FinancialTransaction::where('expense_id', $vendorAExp->id)->firstOrFail();
        $uniTx = FinancialTransaction::where('expense_id', $uniExp->id)->firstOrFail();

        // SuperAdmin full access
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-university-finance'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('createAllocated', [Expense::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('finalize', $settlementA));

        // University Manager: university finance & platform settlements allowed; vendor expenses & vendor counter books blocked
        $this->assertTrue(Gate::forUser($uniManager)->allows('manage-university-finance'));
        $this->assertTrue(Gate::forUser($uniManager)->allows('create', [ExpenseCategory::class, CounterOwnershipType::UniversityOwned, null]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('approve', $uniExp));
        $this->assertTrue(Gate::forUser($uniManager)->allows('generate', [CounterSettlement::class, $vendorACounter1]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('finalize', $settlementA));
        $this->assertTrue(Gate::forUser($uniManager)->allows('viewAnyPlatform', FinancialTransaction::class));
        $this->assertFalse(Gate::forUser($uniManager)->allows('create', [ExpenseCategory::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAExp));
        $this->assertFalse(Gate::forUser($uniManager)->allows('viewAnyCounter', [FinancialTransaction::class, $vendorACounter1]));

        // Counter Admin vs Staff
        $this->assertTrue(Gate::forUser($uniAdmin)->allows('manage-counter-finance', $uniCounter));
        $this->assertTrue(Gate::forUser($uniAdmin)->allows('approve', $uniExp));
        $this->assertFalse(Gate::forUser($uniStaff)->allows('viewAny', [Expense::class, $uniCounter]));
        $this->assertFalse(Gate::forUser($uniStaff)->allows('viewAnyCounter', [FinancialTransaction::class, $uniCounter]));

        // Vendor A Owner: own categories/expenses/transactions & READ-ONLY settlements; blocked from Vendor B & self-settling
        $this->assertFalse(Gate::forUser($ownerA)->allows('manage-university-finance'));
        $this->assertTrue(Gate::forUser($ownerA)->allows('create', [ExpenseCategory::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertTrue(Gate::forUser($ownerA)->allows('createAllocated', [Expense::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertTrue(Gate::forUser($ownerA)->allows('approve', $vendorAExp));
        $this->assertTrue(Gate::forUser($ownerA)->allows('viewAny', [CounterSettlement::class, $vendorA]));
        $this->assertTrue(Gate::forUser($ownerA)->allows('view', $settlementA));
        $this->assertTrue(Gate::forUser($ownerA)->allows('view', $vendorATx));
        $this->assertFalse(Gate::forUser($ownerA)->allows('generate', [CounterSettlement::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($ownerA)->allows('finalize', $settlementA));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $settlementB));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $vendorBExp));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $uniTx));

        // Vendor A Manager: assigned counter expenses/transactions OK, unassigned & vendor settlements blocked
        $this->assertTrue(Gate::forUser($managerA)->allows('viewAny', [Expense::class, $vendorACounter1]));
        $this->assertTrue(Gate::forUser($managerA)->allows('view', $vendorATx));
        $this->assertFalse(Gate::forUser($managerA)->allows('viewAny', [Expense::class, $vendorACounter2]));
        $this->assertFalse(Gate::forUser($managerA)->allows('view', $settlementA));

        // Vendor A Staff, Vendor B Owner & Student
        $this->assertFalse(Gate::forUser($staffA)->allows('viewAny', [Expense::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('viewAnyCounter', [FinancialTransaction::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('view', $settlementA));
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $settlementA));
        $this->assertFalse(Gate::forUser($student)->allows('viewAnyPlatform', FinancialTransaction::class));
    }

    public function test_financial_form_requests_enforce_authorization_ownership_and_limits(): void
    {
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::post('/_test/admin/expense-categories', fn (StoreExpenseCategoryRequest $r) => response()->json($r->validated()));
            Route::post('/_test/vendor/{vendor:slug}/expense-categories', fn (StoreExpenseCategoryRequest $r, Vendor $vendor) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/expenses', fn (StoreExpenseRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/admin/expenses', fn (StoreExpenseRequest $r) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/expenses/{expense}/void', fn (VoidExpenseRequest $r, Counter $counter, Expense $expense) => response()->json($r->validated()));
            Route::post('/_test/admin/settlements', fn (GenerateSettlementRequest $r) => response()->json($r->validated()));
            Route::post('/_test/admin/settlements/{settlement}/pay', fn (RecordSettlementPaymentRequest $r, CounterSettlement $settlement) => response()->json($r->validated()));
        });

        $vendors = app(VendorService::class);
        $expenses = app(ExpenseService::class);
        $settlements = app(SettlementService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $ownerA = User::factory()->create();
        $staffA = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Alpha', 'contact_name' => 'A'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);

        $uniCounter1 = Counter::create(['name' => 'Uni 1', 'slug' => 'uni-1', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni 2', 'slug' => 'uni-2', 'status' => 'active']);
        $vendorACounter = Counter::create(['name' => 'Alpha 1', 'slug' => 'alpha-1', 'status' => 'active']);
        $vendorACounter = $vendors->assignCounterToVendor($vendorACounter, $vendorA);
        $vendorACounter->users()->attach($staffA->id, ['role' => 'staff']);

        $uniCat = $expenses->createCategory(CounterOwnershipType::UniversityOwned, null, ['code' => 'UTIL', 'name' => 'Utilities']);
        $vendorCat = $expenses->createCategory(CounterOwnershipType::VendorOperated, $vendorA->id, ['code' => 'PACK', 'name' => 'Packaging']);

        // Categories: UniManager OK for uni, blocked for vendor, duplicate code -> 422
        $this->actingAs($uniManager)->postJson('/_test/admin/expense-categories', [
            'ownership_type' => 'university_owned',
            'code' => 'CLEAN',
            'name' => 'Cleaning',
        ])->assertOk();

        $this->actingAs($uniManager)->postJson('/_test/admin/expense-categories', [
            'ownership_type' => 'vendor_operated',
            'vendor_id' => $vendorA->id,
            'code' => 'HACK',
            'name' => 'Blocked',
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/vendor/{$vendorA->slug}/expense-categories", [
            'code' => 'pack',
            'name' => 'Duplicate Packaging',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        // Direct & Allocated expenses: cross-owner category -> 422, Staff -> 403, valid allocated -> 200
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/expenses", [
            'expense_category_id' => $vendorCat->id,
            'title' => 'Staff Unauthorized',
            'amount' => 100,
            'incurred_on' => today()->toDateString(),
            'payment_method' => 'cash',
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/expenses", [
            'expense_category_id' => $uniCat->id,
            'title' => 'Wrong Category',
            'amount' => 100,
            'incurred_on' => today()->toDateString(),
            'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors('expense_category_id');

        $this->actingAs($uniManager)->postJson('/_test/admin/expenses', [
            'ownership_type' => 'university_owned',
            'allocation_method' => ExpenseAllocationMethod::EqualSplit->value,
            'counter_ids' => [$uniCounter1->id, $uniCounter2->id],
            'expense_category_id' => $uniCat->id,
            'title' => 'Campus Power',
            'amount' => 1000,
            'incurred_on' => today()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertOk();

        $vendorExp = $expenses->recordDirectExpense($vendorACounter, $vendorCat, ['title' => 'Ice', 'amount' => 250], $ownerA);
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter->slug}/expenses/{$vendorExp->id}/void", [
            'reason' => 'No access',
        ])->assertForbidden();
        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter->slug}/expenses/{$vendorExp->id}/void", [
            'reason' => 'Entered twice',
        ])->assertOk();

        // Settlement generation & payment: VendorOwner blocked (403), uni counter -> 422, duplicate period -> 422, overpayment -> 422
        $this->actingAs($ownerA)->postJson('/_test/admin/settlements', [
            'counter_id' => $vendorACounter->id,
            'period_start' => today()->toDateString(),
            'period_end' => today()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($uniManager)->postJson('/_test/admin/settlements', [
            'counter_id' => $uniCounter1->id,
            'period_start' => today()->toDateString(),
            'period_end' => today()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('counter_id');

        $this->actingAs($uniManager)->postJson('/_test/admin/settlements', [
            'counter_id' => $vendorACounter->id,
            'period_start' => today()->toDateString(),
            'period_end' => today()->toDateString(),
            'adjustments_amount' => 500,
        ])->assertOk();

        $settlement = $settlements->generateSettlement(
            $vendorACounter,
            CarbonImmutable::today(),
            CarbonImmutable::today(),
            $uniManager,
            adjustmentsCents: 1200,
            finalizeImmediately: true,
        );

        $this->actingAs($uniManager)->postJson('/_test/admin/settlements', [
            'counter_id' => $vendorACounter->id,
            'period_start' => today()->toDateString(),
            'period_end' => today()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('period_start');

        $this->actingAs($ownerA)->postJson("/_test/admin/settlements/{$settlement->id}/pay", [
            'amount' => 600,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
        ])->assertForbidden();

        $this->actingAs($uniManager)->postJson("/_test/admin/settlements/{$settlement->id}/pay", [
            'amount' => 1300,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('amount');

        $this->actingAs($uniManager)->postJson("/_test/admin/settlements/{$settlement->id}/pay", [
            'amount' => 1200,
            'payment_method' => SupplierPaymentMethod::BankTransfer->value,
            'reference_no' => 'SET-PAID',
        ])->assertOk();

        // Keep Enum imports used/asserted cleanly
        $this->assertSame(SettlementStatus::Finalized, $settlement->status);
        $this->assertSame(FinancialDirection::Outflow->value, 'outflow');
        $this->assertSame(FinancialTransactionCategory::OperatingExpense->value, 'operating_expense');
    }
}
