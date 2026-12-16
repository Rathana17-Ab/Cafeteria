<?php

namespace Tests\Feature;

use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\OrderStatus;
use App\Enums\RentCycle;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AgreementService;
use App\Services\CashierSessionService;
use App\Services\ExpenseService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RecipeService;
use App\Services\ReportService;
use App\Services\SettlementService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6ReportingAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_executive_reports_compute_all_hybrid_financial_inventory_settlement_and_cash_metrics(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);
        $inventory = app(InventoryService::class);
        $recipes = app(RecipeService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $expenses = app(ExpenseService::class);
        $cashier = app(CashierSessionService::class);
        $settlements = app(SettlementService::class);
        $reports = app(ReportService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 100000]);

        $uniCounter = Counter::create(['name' => 'Uni Bistro', 'slug' => 'uni-bistro', 'status' => 'active']);
        $owner = User::factory()->create();
        $vendor = $vendors->createVendor(['name' => 'Koi Craft', 'contact_name' => 'Koi'], $superAdmin, $owner);
        $vendorCounter = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Koi Counter', 'slug' => 'koi-counter', 'status' => 'active']),
            $vendor,
        );

        // Agreement: 10% commission + $12.00 fixed rent (1200c)
        $agreement = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Koi 2026',
            'effective_from' => today()->subDays(5)->toDateString(),
            'fixed_rent_amount' => 1200,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Percentage->value,
            'commission_rate_bps' => 1000,
            'commission_fixed_amount' => 0,
        ], $superAdmin);
        $agreement = $agreements->submitForApproval($agreement, $superAdmin);
        $agreements->approveAndActivate($agreement, $superAdmin);

        $cat = Category::create(['name' => 'Mains', 'slug' => 'mains', 'is_active' => true]);

        // University inventory + low-stock trigger (reorder 50g; receive 60g; deduct 20g -> 40g <= 50g alert!)
        $uniBeef = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'U-BEEF', 'name' => 'Beef', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 10, 'default_reorder_level' => 50,
        ], $uniManager);
        $inventory->receiveStock($uniCounter, $uniBeef, 60, 10, $uniManager); // unit cost 10c

        $uniDish = MenuItem::create([
            'category_id' => $cat->id, 'counter_id' => $uniCounter->id, 'name' => 'Beef Bowl', 'slug' => 'beef-bowl', 'price' => 1000, 'is_available' => true,
        ]);
        $recipes->upsertRecipe($uniDish, ['yield_quantity' => 1, 'enforce_stock' => true], [
            ['ingredient_id' => $uniBeef->id, 'quantity_required' => 20], // 200c COGS per dish
        ], $uniManager);

        $vendorTea = MenuItem::create([
            'category_id' => $cat->id, 'counter_id' => $vendorCounter->id, 'name' => 'Milk Tea', 'slug' => 'milk-tea', 'price' => 1000, 'is_available' => true,
        ]);

        PromoCode::create([
            'code' => 'UNI100', 'title' => '$1 off', 'discount_type' => 'fixed', 'discount_value' => 100, 'is_active' => true,
        ]);

        // University Order 1 (Wallet, Completed): 1000c gross - 100c promo = 900c net; COGS = 200c (leaving 40g -> low stock alert!)
        $uniOrder1 = $orders->place($student, [$uniDish->id => 1], options: ['payment_method' => 'campus_wallet', 'promo_code' => 'UNI100']);
        $orders->transition($uniOrder1->fresh(), OrderStatus::Completed);

        // University Order 2 (Cash): 1000c gross, paid & completed via open cash drawer
        $session = $cashier->openSession($uniCounter, $superAdmin, 5000, 'Morning');
        $uniCashOrder = $orders->place($student, [$uniDish->id => 1], options: ['payment_method' => 'counter_cash']);
        $payments->confirmCashPayment($uniCashOrder, $superAdmin);
        $orders->transition($uniCashOrder->fresh(), OrderStatus::Completed);

        // University Cash Register discrepancy (-150c shortage)
        $cashier->closeSession($session->fresh(), $superAdmin, 5850, 'Missing $1.50 bill'); // Expected 6000 -> -150c discrepancy!

        // Vendor Order 1 (Real KHQR, Completed): 1000c -> 100c commission
        $vOrderReal = $orders->place($student, [$vendorTea->id => 1], options: ['payment_method' => 'khqr_demo']);
        $payments->markKhqrPaid(Payment::findOrFail($vOrderReal->payment_id), bankHash: 'BAKONG-LIVE-101');
        $orders->transition($vOrderReal->fresh(), OrderStatus::Completed);

        // Vendor Order 2 (Sandbox KHQR, Completed): 1000c -> 100c commission
        $vOrderSand = $orders->place($student, [$vendorTea->id => 1], options: ['payment_method' => 'khqr_demo']);
        $payments->markKhqrPaid(Payment::findOrFail($vOrderSand->payment_id), bankHash: 'SANDBOX-DEMO-102');
        $orders->transition($vOrderSand->fresh(), OrderStatus::Completed);

        // Vendor Order 3 (Wallet Cancelled -> refunded): 1000c
        $vOrderCancel = $orders->place($student, [$vendorTea->id => 1], options: ['payment_method' => 'campus_wallet']);
        $orders->transition($vOrderCancel->fresh(), OrderStatus::Cancelled);

        // University Operating Expense: 300c; Vendor Operating Expense: 250c
        $uniExpCat = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned)->firstOrFail();
        $vendorExpCat = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id)->firstOrFail();
        $expenses->recordDirectExpense($uniCounter, $uniExpCat, ['title' => 'Power', 'amount' => 300, 'incurred_on' => today()->toDateString()], $uniManager);
        $expenses->recordDirectExpense($vendorCounter, $vendorExpCat, ['title' => 'Cups', 'amount' => 250, 'incurred_on' => today()->toDateString()], $owner);

        // Finalize vendor settlement (platform collected 2000c - 200c comm - 1200c rent = 600c payable)
        $settlements->generateSettlement($vendorCounter, CarbonImmutable::today(), CarbonImmutable::today(), $uniManager, finalizeImmediately: true);

        $from = CarbonImmutable::today()->startOfDay();
        $to = CarbonImmutable::today()->endOfDay();

        $exec = $reports->executiveReportData($from, $to);
        $h = $exec['hybrid'];

        $this->assertSame(5, $h['total_orders']);
        $this->assertSame(4, $h['completed_orders']);
        $this->assertSame(1, $h['cancelled_orders']);
        $this->assertSame(5000, $h['gross_sales_cents']); // 1000*5
        $this->assertSame(100, $h['discounts_cents']);
        $this->assertSame(1000, $h['refunds_cents']);
        $this->assertSame(3900, $h['net_sales_cents']); // 5000 - 100 - 1000
        $this->assertSame(900, $h['wallet_collected_cents']);
        $this->assertSame(1000, $h['khqr_real_collected_cents']);
        $this->assertSame(1000, $h['khqr_sandbox_collected_cents']);
        $this->assertSame(1000, $h['cash_collected_cents']);

        // University accounting: 1900c net sales - 400c COGS - 300c opex = 1200c counter profit + 200c comm + 1200c rent = 2600c
        $this->assertSame(1900, $h['university_net_sales_cents']);
        $this->assertSame(400, $h['university_cogs_cents']);
        $this->assertSame(300, $h['university_expenses_cents']);
        $this->assertSame(1200, $h['university_counter_profit_cents']);
        $this->assertSame(200, $h['university_commission_income_cents']);
        $this->assertSame(1200, $h['university_rental_income_cents']);
        $this->assertSame(2600, $h['university_total_operating_profit_cents']);

        // Vendor accounting (tracked separately!): 2000c net sales - 0 COGS - 250c opex - 200c comm - 1200c rent = 350c
        $this->assertSame(2000, $h['vendor_net_sales_cents']);
        $this->assertSame(250, $h['vendor_expenses_cents']);
        $this->assertSame(350, $h['vendor_remaining_income_cents']);
        $this->assertSame(600, $h['outstanding_payable_cents']);

        // Stock alerts & cash discrepancies
        $this->assertSame(1, $h['stock_alerts_count']);
        $this->assertSame(1, $h['cash_discrepancy_count']);
        $this->assertSame(-150, $h['cash_discrepancy_net_cents']);

        // Admin Reports UI renders all Phase 6 filters, metrics, and Dashboard separates university vs vendor revenue
        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('University-Owned Revenue')
            ->assertSee('$19.00')
            ->assertSee('Vendor Sales (Separate Book)')
            ->assertSee('$20.00');

        $this->actingAs($superAdmin)
            ->get(route('admin.reports', ['range' => 'today']))
            ->assertOk()
            ->assertSee('Sales Reconciliation')
            ->assertSee('$26.00')
            ->assertSee('Open Settlements')
            ->assertSee('1 items')
            ->assertSee('1 shifts');

        // Filter by ownership_type = university_owned hides vendor sales cleanly
        $this->actingAs($superAdmin)
            ->get(route('admin.reports', [
                'range' => 'today',
                'ownership_type' => CounterOwnershipType::UniversityOwned->value,
            ]))
            ->assertOk()
            ->assertSee('Beef Bowl')
            ->assertDontSee('Milk Tea');

        // Filter by vendor_id + status = cancelled isolates Koi Counter's cancelled order and CSV/XLSX/PDF exports honor it
        $csv = $this->actingAs($superAdmin)
            ->get(route('admin.reports.export', [
                'format' => 'csv',
                'range' => 'today',
                'vendor_id' => $vendor->id,
                'status' => OrderStatus::Cancelled->value,
            ]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Milk Tea', $csv);
        $this->assertStringContainsString('Koi Craft', $csv);
        $this->assertStringContainsString('Cancelled', $csv);
        $this->assertStringNotContainsString('Beef Bowl', $csv);

        $this->actingAs($superAdmin)
            ->get(route('admin.reports.export', [
                'format' => 'xlsx',
                'range' => 'today',
                'vendor_id' => $vendor->id,
            ]))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('admin.reports.export', [
                'format' => 'pdf',
                'range' => 'today',
                'ownership_type' => CounterOwnershipType::VendorOperated->value,
            ]))
            ->assertOk();
    }
}
