<?php

namespace Tests\Feature;

use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\RentCycle;
use App\Enums\VendorUserRole;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Payment;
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
use App\Services\SettlementService;
use App\Services\StockCountService;
use App\Services\SupplierService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemWideRenderAndSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_portal_get_route_renders_without_errors_across_student_counter_vendor_and_admin(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);
        $inventory = app(InventoryService::class);
        $recipes = app(RecipeService::class);
        $suppliers = app(SupplierService::class);
        $purchasing = app(PurchasingService::class);
        $cashier = app(CashierSessionService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $expenses = app(ExpenseService::class);
        $settlements = app(SettlementService::class);
        $stockCounts = app(StockCountService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $uniCounterAdmin = User::factory()->create();
        $vendorOwner = User::factory()->create();
        $vendorManager = User::factory()->create();
        $student = User::factory()->create();
        Wallet::create(['user_id' => $student->id, 'balance' => 50000]);

        $uniCounter = Counter::create(['name' => 'Uni Bistro', 'slug' => 'uni-bistro', 'status' => 'active']);
        $uniCounter->users()->attach($uniCounterAdmin->id, ['role' => 'admin']);

        $vendor = $vendors->createVendor(['name' => 'Bayon Bowls', 'contact_name' => 'Bayon'], $superAdmin, $vendorOwner);
        $vendors->assignUser($vendor, $vendorManager, VendorUserRole::Manager, $vendorOwner);
        $vendorCounter = $vendors->assignCounterToVendor(
            Counter::create(['name' => 'Bayon Counter', 'slug' => 'bayon-counter', 'status' => 'active']),
            $vendor,
        );
        $vendorCounter->users()->attach($vendorManager->id, ['role' => 'admin']);

        $agreement = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Bayon Concession 2026',
            'effective_from' => today()->subDays(5)->toDateString(),
            'fixed_rent_amount' => 1500,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Percentage->value,
            'commission_rate_bps' => 1000,
            'commission_fixed_amount' => 0,
        ], $superAdmin);
        $agreement = $agreements->submitForApproval($agreement, $superAdmin);
        $agreements->approveAndActivate($agreement, $superAdmin);

        $draftAgreement = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Bayon Renewal Draft',
            'effective_from' => today()->addMonths(6)->toDateString(),
            'fixed_rent_amount' => 2000,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::None->value,
            'commission_rate_bps' => 0,
            'commission_fixed_amount' => 0,
        ], $superAdmin);

        $category = Category::create(['name' => 'Bowls', 'slug' => 'bowls', 'is_active' => true]);
        $uniDish = MenuItem::create([
            'category_id' => $category->id, 'counter_id' => $uniCounter->id, 'name' => 'Uni Grill Dish', 'slug' => 'uni-grill-dish', 'price' => 1000, 'is_available' => true,
        ]);
        $vendorDish = MenuItem::create([
            'category_id' => $category->id, 'counter_id' => $vendorCounter->id, 'name' => 'Bayon Beef Bowl', 'slug' => 'bayon-beef-bowl', 'price' => 1200, 'is_available' => true,
        ]);

        $uniIng = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'U-RICE', 'name' => 'Jasmine Rice', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 5, 'default_reorder_level' => 100,
        ], $uniManager);
        $vendorIng = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendor->id, [
            'sku' => 'V-NOOD', 'name' => 'Rice Noodles', 'base_unit' => MeasurementUnit::Gram, 'standard_unit_cost' => 8, 'default_reorder_level' => 100,
        ], $vendorOwner);

        $inventory->receiveStock($uniCounter, $uniIng, 500, 5, $uniCounterAdmin);
        $inventory->receiveStock($vendorCounter, $vendorIng, 500, 8, $vendorManager);
        $recipes->upsertRecipe($uniDish, ['yield_quantity' => 1, 'enforce_stock' => true], [['ingredient_id' => $uniIng->id, 'quantity_required' => 50]], $uniCounterAdmin);

        $stockCount = $stockCounts->createCountSheet($uniCounter, $uniCounterAdmin, 'Daily Check');
        $uniSupplier = $suppliers->createSupplier(CounterOwnershipType::UniversityOwned, null, ['name' => 'Uni Farms', 'contact_name' => 'Farm'], $uniManager);
        $vendorSupplier = $suppliers->createSupplier(CounterOwnershipType::VendorOperated, $vendor->id, ['name' => 'Bayon Supply', 'contact_name' => 'Supply'], $vendorOwner);

        $pr = $purchasing->createRequest($uniCounter, [['ingredient_id' => $uniIng->id, 'quantity_requested' => 200, 'estimated_unit_cost' => 5]], $uniCounterAdmin, $uniSupplier, submitImmediately: true);
        $pr = $purchasing->approveRequest($pr, $uniManager);
        $po = $purchasing->createOrderFromRequest($pr, $uniSupplier, $uniManager, issueImmediately: true);
        $invoice = $purchasing->recordInvoice($uniCounter, $uniSupplier, ['invoice_number' => 'INV-900', 'subtotal_amount' => 1000], $uniManager, po: $po);

        $cashSession = $cashier->openSession($uniCounter, $uniCounterAdmin, 5000, 'AM Shift');
        $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned);
        $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id);

        $walletOrder = $orders->place($student, [$uniDish->id => 1], options: ['payment_method' => 'campus_wallet']);
        $khqrOrder = $orders->place($student, [$vendorDish->id => 1], options: ['payment_method' => 'khqr_demo']);
        $payments->markKhqrPaid(Payment::findOrFail($khqrOrder->payment_id), bankHash: 'BAKONG-AUDIT-1');
        $settlement = $settlements->generateSettlement($vendorCounter, CarbonImmutable::today(), CarbonImmutable::today(), $uniManager, finalizeImmediately: true);

        // 1. Public & Student Portal routes
        $this->actingAs($student)->post(route('cart.add', $uniDish), ['quantity' => 1])->assertRedirect();

        foreach ([
            route('menu.index'),
            route('menu.show', $category),
            route('menu.counter', $vendorCounter),
            route('orders.pickup-board'),
            route('help.index'),
            route('cart.index'),
            route('checkout'),
            route('wallet.index'),
            route('orders.index'),
            route('orders.show', $walletOrder),
            route('orders.live', $walletOrder),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }

        // 2. SuperAdmin routes (every screen)
        foreach ([
            route('admin.dashboard'),
            route('admin.reports'),
            route('admin.categories.index'),
            route('admin.categories.create'),
            route('admin.categories.edit', $category),
            route('admin.menu-items.index'),
            route('admin.menu-items.create'),
            route('admin.menu-items.edit', $uniDish),
            route('admin.orders.index'),
            route('admin.orders.show', $walletOrder),
            route('admin.users.index'),
            route('admin.users.show', $student),
            route('admin.counters.index'),
            route('admin.counters.create'),
            route('admin.counters.show', $vendorCounter),
            route('admin.counters.edit', $vendorCounter),
            route('admin.announcements.index'),
            route('admin.vendors.index'),
            route('admin.vendors.create'),
            route('admin.vendors.show', $vendor),
            route('admin.vendors.edit', $vendor),
            route('admin.agreements.index'),
            route('admin.agreements.create'),
            route('admin.agreements.show', $agreement),
            route('admin.agreements.edit', $draftAgreement),
            route('admin.inventory.index'),
            route('admin.inventory.ingredients.create'),
            route('admin.inventory.ingredients.edit', $uniIng),
            route('admin.purchasing.index'),
            route('admin.purchasing.suppliers.create'),
            route('admin.purchasing.suppliers.edit', $uniSupplier),
            route('admin.finance.index'),
            route('admin.finance.settlements.index'),
            route('admin.finance.settlements.show', $settlement),
        ] as $url) {
            $this->actingAs($superAdmin)->get($url)->assertOk();
        }

        // 3. University Manager routes (shared university management access)
        foreach ([
            route('admin.vendors.index'),
            route('admin.agreements.index'),
            route('admin.inventory.index'),
            route('admin.purchasing.index'),
            route('admin.finance.index'),
            route('admin.finance.settlements.index'),
        ] as $url) {
            $this->actingAs($uniManager)->get($url)->assertOk();
        }

        // 4. Counter Admin routes
        foreach ([
            route('counter.dashboard', $uniCounter),
            route('counter.menu-items.index', $uniCounter),
            route('counter.menu-items.create', $uniCounter),
            route('counter.menu-items.edit', [$uniCounter, $uniDish]),
            route('counter.orders.index', $uniCounter),
            route('counter.orders.show', [$uniCounter, $walletOrder]),
            route('counter.cash-sessions.index', $uniCounter),
            route('counter.cash-sessions.show', [$uniCounter, $cashSession]),
            route('counter.inventory.index', $uniCounter),
            route('counter.inventory.counts.index', $uniCounter),
            route('counter.inventory.counts.show', [$uniCounter, $stockCount]),
            route('counter.recipes.index', $uniCounter),
            route('counter.recipes.edit', [$uniCounter, $uniDish]),
            route('counter.purchasing.index', $uniCounter),
            route('counter.purchasing.orders.show', [$uniCounter, $po]),
            route('counter.purchasing.invoices.index', $uniCounter),
            route('counter.purchasing.invoices.show', [$uniCounter, $invoice]),
            route('counter.finance.index', $uniCounter),
            route('counter.users.index', $uniCounter),
        ] as $url) {
            $this->actingAs($uniCounterAdmin)->get($url)->assertOk();
        }

        // 5. Vendor Owner & Vendor Manager routes
        foreach ([
            route('vendor.dashboard', $vendor),
            route('vendor.inventory.index', $vendor),
            route('vendor.inventory.ingredients.edit', [$vendor, $vendorIng]),
            route('vendor.purchasing.index', $vendor),
            route('vendor.purchasing.suppliers.edit', [$vendor, $vendorSupplier]),
            route('vendor.finance.index', $vendor),
            route('vendor.finance.settlements.show', [$vendor, $settlement]),
            route('vendor.agreements.index', $vendor),
            route('vendor.agreements.show', [$vendor, $agreement]),
            route('vendor.users.index', $vendor),
        ] as $url) {
            $this->actingAs($vendorOwner)->get($url)->assertOk();
        }

        $this->actingAs($vendorManager)->get(route('vendor.dashboard', $vendor))->assertOk();
        $this->actingAs($vendorManager)->get(route('vendor.inventory.index', $vendor))->assertOk();
        $this->actingAs($vendorManager)->get(route('vendor.purchasing.index', $vendor))->assertOk();
        $this->actingAs($vendorManager)->get(route('vendor.finance.index', $vendor))->assertForbidden();
        $this->actingAs($vendorManager)->get(route('vendor.users.index', $vendor))->assertForbidden();
    }
}
