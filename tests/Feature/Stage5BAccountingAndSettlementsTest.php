<?php

namespace Tests\Feature;

use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\FinancialTransactionCategory;
use App\Enums\MeasurementUnit;
use App\Enums\OrderStatus;
use App\Enums\RentCycle;
use App\Enums\SettlementDirection;
use App\Enums\SettlementStatus;
use App\Enums\SupplierPaymentMethod;
use App\Models\Category;
use App\Models\Counter;
use App\Models\FinancialTransaction;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AgreementService;
use App\Services\ExpenseService;
use App\Services\FinancialSummaryService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RecipeService;
use App\Services\SettlementService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage5BAccountingAndSettlementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_university_and_vendor_counter_accounting_cogs_and_platform_separation_are_accurate(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);
        $inventory = app(InventoryService::class);
        $recipes = app(RecipeService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $expenses = app(ExpenseService::class);
        $summaries = app(FinancialSummaryService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 100000]);

        $uniCounter1 = Counter::create(['name' => 'Uni Main', 'slug' => 'uni-main', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni Annex', 'slug' => 'uni-annex', 'status' => 'active']);

        $vendor = $vendors->createVendor(['name' => 'Kopi Craft', 'contact_name' => 'Kopi'], $superAdmin);
        $vendorCounter = Counter::create(['name' => 'Kopi Stall', 'slug' => 'kopi-stall', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $agreement = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Kopi Hybrid 2026',
            'effective_from' => today()->subDays(10)->toDateString(),
            'fixed_rent_amount' => 2000,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Hybrid->value,
            'commission_rate_bps' => 1000,
            'commission_fixed_amount' => 50,
        ], $superAdmin);
        $agreement = $agreements->submitForApproval($agreement, $superAdmin);
        $agreements->approveAndActivate($agreement, $superAdmin);

        $cat = Category::create(['name' => 'Drinks', 'slug' => 'drinks', 'is_active' => true]);

        // University Latte dish: 500c selling price, COGS 150c per cup
        $uniBeans = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'U-BEAN', 'name' => 'Uni Bean', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 15, 'default_reorder_level' => 50,
        ], $uniManager);
        $inventory->receiveStock($uniCounter1, $uniBeans, 1000, 15, $uniManager);

        $uniDish = MenuItem::create([
            'category_id' => $cat->id, 'counter_id' => $uniCounter1->id, 'name' => 'Uni Latte', 'slug' => 'uni-latte', 'price' => 500, 'is_available' => true,
        ]);
        $recipes->upsertRecipe($uniDish, ['yield_quantity' => 1, 'enforce_stock' => true], [
            ['ingredient_id' => $uniBeans->id, 'quantity_required' => 10],
        ], $uniManager);

        PromoCode::create([
            'code' => 'SAVE100', 'title' => 'Save $1.00', 'discount_type' => 'fixed', 'discount_value' => 100, 'is_active' => true,
        ]);

        // 2 Uni Lattes @ 500c - 100c promo = 900c net sales, COGS = 2 * 150c = 300c
        $orders->place($student, [$uniDish->id => 2], options: [
            'payment_method' => 'campus_wallet',
            'promo_code' => 'SAVE100',
        ]);

        // University direct expense (200c) + shared equal-split expense (1000c -> 500c each)
        $uniCategories = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned);
        $utilCat = $uniCategories->firstWhere('code', 'UTILITIES');
        $this->assertNotNull($utilCat);

        $expenses->recordDirectExpense($uniCounter1, $utilCat, [
            'title' => 'Espresso Machine Repair', 'amount' => 200, 'incurred_on' => today()->toDateString(),
        ], $uniManager, autoApprove: true);

        $expenses->recordAllocatedExpense(
            CounterOwnershipType::UniversityOwned,
            null,
            $utilCat,
            ExpenseAllocationMethod::EqualSplit,
            [$uniCounter1->id, $uniCounter2->id],
            ['title' => 'Campus Utility Bill', 'amount' => 1000, 'incurred_on' => today()->toDateString()],
            $uniManager,
        );

        // Vendor Matcha dish: COGS = 150c per unit
        $vendorMatcha = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendor->id, [
            'sku' => 'V-MATCHA', 'name' => 'Matcha Powder', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 15, 'default_reorder_level' => 50,
        ], $superAdmin);
        $inventory->receiveStock($vendorCounter, $vendorMatcha, 1000, 15, $superAdmin);

        $vendorDish500 = MenuItem::create([
            'category_id' => $cat->id, 'counter_id' => $vendorCounter->id, 'name' => 'Matcha 500', 'slug' => 'matcha-500', 'price' => 500, 'is_available' => true,
        ]);
        $recipes->upsertRecipe($vendorDish500, ['yield_quantity' => 1, 'enforce_stock' => true], [
            ['ingredient_id' => $vendorMatcha->id, 'quantity_required' => 10],
        ], $superAdmin);

        // Order V1: Wallet 1000c (qty 2, COGS 300c, comm = 100 + 50 = 150c)
        $orders->place($student, [$vendorDish500->id => 2], options: ['payment_method' => 'campus_wallet']);

        // Order V2: Real KHQR 1000c (qty 2, COGS 300c, comm = 150c)
        $khqrRealOrder = $orders->place($student, [$vendorDish500->id => 2], options: ['payment_method' => 'khqr_demo']);
        $realPayment = Payment::findOrFail($khqrRealOrder->payment_id);
        $payments->markKhqrPaid($realPayment, bankHash: 'BAKONG-LIVE-8881');

        // Order V3: Sandbox KHQR 500c (qty 1, COGS 150c, comm = 50 + 50 = 100c)
        $khqrSandOrder = $orders->place($student, [$vendorDish500->id => 1], options: ['payment_method' => 'khqr_demo']);
        $sandPayment = Payment::findOrFail($khqrSandOrder->payment_id);
        $payments->markKhqrPaid($sandPayment, bankHash: 'SANDBOX-9911ABCD');

        // Order V4: Cash 500c confirmed (qty 1, COGS 150c, comm = 50 + 50 = 100c)
        $cashOrder = $orders->place($student, [$vendorDish500->id => 1], options: ['payment_method' => 'counter_cash']);
        $payments->confirmCashPayment($cashOrder, $superAdmin);

        // Order V5: Wallet 500c placed & immediately cancelled while pending -> refunded 500c, stock reversed!
        $cancelOrder = $orders->place($student, [$vendorDish500->id => 1], options: ['payment_method' => 'campus_wallet']);
        $orders->transition($cancelOrder->fresh(), OrderStatus::Cancelled);

        // Vendor direct expense: 300c
        $vendorCategories = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id);
        $vendorStaffCat = $vendorCategories->firstOrFail();
        $expenses->recordDirectExpense($vendorCounter, $vendorStaffCat, [
            'title' => 'Extra Ice Supply', 'amount' => 300, 'incurred_on' => today()->toDateString(),
        ], $superAdmin, autoApprove: true);

        $from = CarbonImmutable::today();
        $to = CarbonImmutable::today();

        // Check University Counter 1 P&L: Net Sales 900 - COGS 300 - OpEx 700 = -100c
        $uniSummary = $summaries->summarizeCounter($uniCounter1, $from, $to);
        $this->assertSame(1000, $uniSummary['gross_sales_cents']);
        $this->assertSame(100, $uniSummary['discounts_cents']);
        $this->assertSame(900, $uniSummary['net_sales_cents']);
        $this->assertSame(300, $uniSummary['cogs_cents']);
        $this->assertSame(700, $uniSummary['operating_expenses_cents']);
        $this->assertSame(-100, $uniSummary['operating_profit_cents']);

        // Check Vendor Counter P&L:
        // Active sales = 1000 + 1000 + 500 + 500 = 3000c, Cancelled refund = 500c, Gross = 3500c
        // COGS = 6 * 150c = 900c (7 deducted - 1 pending-cancel reversed!)
        // Commission = 150 + 150 + 100 + 100 = 500c; Fixed Rent = 2000c; OpEx = 300c
        // Vendor Remaining Income = 3000 - 900 - 300 - 2000 - 500 = -700c
        $vendorSummary = $summaries->summarizeCounter($vendorCounter, $from, $to);
        $this->assertSame(3500, $vendorSummary['gross_sales_cents']);
        $this->assertSame(500, $vendorSummary['refunds_cents']);
        $this->assertSame(3000, $vendorSummary['net_sales_cents']);
        $this->assertSame(1000, $vendorSummary['wallet_collected_cents']);
        $this->assertSame(1000, $vendorSummary['khqr_real_collected_cents']);
        $this->assertSame(500, $vendorSummary['khqr_sandbox_collected_cents']);
        $this->assertSame(500, $vendorSummary['cash_collected_cents']);
        $this->assertSame(2500, $vendorSummary['platform_collected_cents']);
        $this->assertSame(900, $vendorSummary['cogs_cents']);
        $this->assertSame(300, $vendorSummary['operating_expenses_cents']);
        $this->assertSame(500, $vendorSummary['commission_cents']);
        $this->assertSame(2000, $vendorSummary['fixed_rent_cents']);
        $this->assertSame(-700, $vendorSummary['vendor_remaining_income_cents']);
        $this->assertSame(0, $vendorSummary['net_platform_settlement_cents']);

        // Check Platform Summary: ZERO double-counting of vendor sales into university sales!
        $platform = $summaries->summarizePlatform($from, $to);
        $this->assertSame(900, $platform['university_net_sales_cents']);
        $this->assertSame(3000, $platform['vendor_net_sales_cents']);
        $this->assertSame(500, $platform['university_commission_income_cents']);
        $this->assertSame(2000, $platform['university_rent_income_cents']);
        // Uni Counter 1 profit (-100) + Uni Counter 2 profit (-500) + Commission (500) + Rent (2000) = 1900c
        $this->assertSame(1900, $platform['university_total_operating_profit_cents']);
        $this->assertSame(1000, $platform['real_khqr_collected_cents']);
        $this->assertSame(500, $platform['sandbox_khqr_collected_cents']);

        // Financial ledger explicitly flagged only the sandbox KHQR transaction as is_sandbox = true
        $this->assertSame(1, FinancialTransaction::where('is_sandbox', true)->count());
        $this->assertSame(500, (int) FinancialTransaction::where('is_sandbox', true)->sum('amount'));
        $this->assertSame(1, FinancialTransaction::where('category', FinancialTransactionCategory::OrderRefund->value)->count());
    }

    public function test_vendor_settlement_payout_receivable_collection_and_pro_rata_allocation_work(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $expenses = app(ExpenseService::class);
        $settlements = app(SettlementService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 100000]);

        $vendor = $vendors->createVendor(['name' => 'Boba Group', 'contact_name' => 'Boba'], $superAdmin);
        $vendorCounter1 = Counter::create(['name' => 'Boba One', 'slug' => 'boba-one', 'status' => 'active']);
        $vendorCounter1 = $vendors->assignCounterToVendor($vendorCounter1, $vendor);
        $vendorCounter2 = Counter::create(['name' => 'Boba Two', 'slug' => 'boba-two', 'status' => 'active']);
        $vendorCounter2 = $vendors->assignCounterToVendor($vendorCounter2, $vendor);

        // Counter 1 Agreement: 10% commission, 500c fixed rent
        $agr1 = $agreements->createDraft($vendorCounter1, $vendor, [
            'title' => 'Boba 1 Lease', 'effective_from' => today()->subDays(5)->toDateString(), 'fixed_rent_amount' => 500, 'commission_type' => CommissionType::Percentage->value, 'commission_rate_bps' => 1000,
        ], $superAdmin);
        $agr1 = $agreements->submitForApproval($agr1, $superAdmin);
        $agreements->approveAndActivate($agr1, $superAdmin);

        // Counter 2 Agreement: 0% commission, 2000c fixed rent
        $agr2 = $agreements->createDraft($vendorCounter2, $vendor, [
            'title' => 'Boba 2 Lease', 'effective_from' => today()->subDays(5)->toDateString(), 'fixed_rent_amount' => 2000, 'commission_type' => CommissionType::None->value,
        ], $superAdmin);
        $agr2 = $agreements->submitForApproval($agr2, $superAdmin);
        $agreements->approveAndActivate($agr2, $superAdmin);

        $cat = Category::create(['name' => 'Tea', 'slug' => 'tea', 'is_active' => true]);
        $item1 = MenuItem::create(['category_id' => $cat->id, 'counter_id' => $vendorCounter1->id, 'name' => 'Tea 1', 'slug' => 'tea-1', 'price' => 3000, 'is_available' => true]);
        $item2 = MenuItem::create(['category_id' => $cat->id, 'counter_id' => $vendorCounter2->id, 'name' => 'Tea 2', 'slug' => 'tea-2', 'price' => 1000, 'is_available' => true]);

        // Counter 1: 3000c wallet (platform holds 3000c, Uni charges 300c comm + 500c rent = 800c -> net owed to vendor = +2200c)
        $orders->place($student, [$item1->id => 1], options: ['payment_method' => 'campus_wallet']);
        // Counter 2: 1000c cash (vendor holds 1000c, platform holds 0c, Uni charges 2000c rent -> vendor owes Uni -2000c)
        $cashOrder = $orders->place($student, [$item2->id => 1], options: ['payment_method' => 'counter_cash']);
        $payments->confirmCashPayment($cashOrder, $superAdmin);

        // Sales pro-rata allocation (3000c vs 1000c = 75% / 25%): 1000c shared bill -> 750c on Counter 1, 250c on Counter 2
        $vCats = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id);
        $shared = $expenses->recordAllocatedExpense(
            CounterOwnershipType::VendorOperated,
            $vendor->id,
            $vCats->firstOrFail(),
            ExpenseAllocationMethod::SalesProRata,
            [$vendorCounter1->id, $vendorCounter2->id],
            ['title' => 'Vendor Marketing', 'amount' => 1000, 'incurred_on' => today()->toDateString()],
            $superAdmin,
        );
        $alloc1 = $shared->allocations->firstWhere('counter_id', $vendorCounter1->id);
        $alloc2 = $shared->allocations->firstWhere('counter_id', $vendorCounter2->id);
        $this->assertSame(750, $alloc1?->amount);
        $this->assertSame(250, $alloc2?->amount);

        // Generate & Finalize Settlement 1 (Payable TO Vendor: +2200c)
        $from = CarbonImmutable::today()->subDay();
        $to = CarbonImmutable::today();
        $s1 = $settlements->generateSettlement($vendorCounter1, $from, $to, $uniManager, finalizeImmediately: true);
        $this->assertSame(2200, $s1->net_settlement_amount);
        $this->assertSame(SettlementDirection::ToVendor, $s1->expectedDirection());
        $this->assertSame(SettlementStatus::Finalized, $s1->status);

        // Generate & Finalize Settlement 2 (Receivable FROM Vendor: -2000c)
        $s2 = $settlements->generateSettlement($vendorCounter2, $from, $to, $uniManager, finalizeImmediately: true);
        $this->assertSame(-2000, $s2->net_settlement_amount);
        $this->assertSame(SettlementDirection::FromVendor, $s2->expectedDirection());

        // Check outstanding vendor balances (2200 payable, 2000 receivable, +200 net)
        $balances = $settlements->outstandingBalanceForVendor($vendor);
        $this->assertSame(2200, $balances['payable_to_vendor_cents']);
        $this->assertSame(2000, $balances['receivable_from_vendor_cents']);
        $this->assertSame(200, $balances['net_balance_cents']);

        // Record partial & full payout on Settlement 1
        $settlements->recordPayment($s1, 1000, SupplierPaymentMethod::BankTransfer, $uniManager, 'PAY-1');
        $this->assertSame(SettlementStatus::PartiallySettled, $s1->fresh()->status);

        try {
            $settlements->recordPayment($s1->fresh(), 1300, SupplierPaymentMethod::BankTransfer, $uniManager);
            $this->fail('Expected DomainException on settlement overpayment.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $settlements->recordPayment($s1->fresh(), 1200, SupplierPaymentMethod::BankTransfer, $uniManager, 'PAY-2');
        $this->assertSame(SettlementStatus::Settled, $s1->fresh()->status);

        // Record collection on Settlement 2
        $settlements->recordPayment($s2, 2000, SupplierPaymentMethod::Khqr, $uniManager, 'COL-1');
        $this->assertSame(SettlementStatus::Settled, $s2->fresh()->status);

        $afterBalances = $settlements->outstandingBalanceForVendor($vendor);
        $this->assertSame(0, $afterBalances['payable_to_vendor_cents']);
        $this->assertSame(0, $afterBalances['receivable_from_vendor_cents']);

        // Duplicate period prevented
        try {
            $settlements->generateSettlement($vendorCounter1, $from, $to, $uniManager);
            $this->fail('Expected DomainException on duplicate settlement period.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }
    }
}
