<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\InventoryState;
use App\Enums\MeasurementUnit;
use App\Enums\OrderStatus;
use App\Enums\StockCountStatus;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\IngredientLowStockNotification;
use App\Notifications\MenuItemStockAlertNotification;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RecipeService;
use App\Services\StockCountService;
use App\Services\StockTransferService;
use App\Services\VendorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage3BInventoryServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_receiving_adjustments_wastage_transfers_and_counts_work_within_ownership_boundaries(): void
    {
        $inventory = app(InventoryService::class);
        $transfers = app(StockTransferService::class);
        $counts = app(StockCountService::class);
        $vendors = app(VendorService::class);

        $admin = User::factory()->superAdmin()->create();
        $uniAdmin = User::factory()->create();
        $uniCounter1 = Counter::create(['name' => 'Uni Main', 'slug' => 'uni-main', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni Annex', 'slug' => 'uni-annex', 'status' => 'active']);
        $uniCounter1->users()->attach($uniAdmin->id, ['role' => 'admin']);

        $vendor = $vendors->createVendor(['name' => 'Beta Cafe', 'contact_name' => 'Beta'], $admin);
        $vendorCounter = Counter::create(['name' => 'Beta Express', 'slug' => 'beta-express', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $milk = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'MILK-1L',
            'name' => 'Fresh Milk',
            'category' => 'dairy',
            'base_unit' => MeasurementUnit::Milliliter,
            'standard_unit_cost' => 1,
            'default_reorder_level' => 1500,
        ], $admin);

        // Receive 2000 ml @ 2 cents/ml then 1000 ml @ 5 cents/ml -> weighted avg = (4000 + 5000) / 3000 = 3 cents/ml
        $inventory->receiveStock($uniCounter1, $milk, 2000, 2, $uniAdmin, 'Morning delivery');
        $inventory->receiveStock($uniCounter1, $milk, 1000, 5, $uniAdmin, 'Afternoon delivery');

        $item1 = InventoryItem::where('counter_id', $uniCounter1->id)->where('ingredient_id', $milk->id)->firstOrFail();
        $this->assertSame(3000.0, (float) $item1->quantity_on_hand);
        $this->assertSame(3, (int) round((float) $item1->average_unit_cost));
        $this->assertFalse($item1->is_low_stock);

        // Wastage of 2000 ml drops balance to 1000 <= 1500 reorder_level -> triggers low-stock notification
        $inventory->recordAdjustment($uniCounter1, $milk, StockMovementType::Wastage, 2000, 'Spoiled batch', $uniAdmin);
        $item1->refresh();
        $this->assertSame(1000.0, (float) $item1->quantity_on_hand);
        $this->assertTrue($item1->is_low_stock);
        $this->assertTrue($uniAdmin->notifications()->where('type', IngredientLowStockNotification::class)->exists());

        // Cannot write off more than on hand
        $overWastageBlocked = false;
        try {
            $inventory->recordAdjustment($uniCounter1, $milk, StockMovementType::Damaged, 5000, 'Impossible drop', $uniAdmin);
        } catch (DomainException) {
            $overWastageBlocked = true;
        }
        $this->assertTrue($overWastageBlocked);

        // Same-ownership transfer: 400 ml from Uni Main -> Uni Annex
        $transfer = $transfers->transfer($uniCounter1, $uniCounter2, $milk, 400, 'Branch restock', $uniAdmin);
        $this->assertSame(600.0, (float) $item1->fresh()->quantity_on_hand);
        $item2 = InventoryItem::where('counter_id', $uniCounter2->id)->where('ingredient_id', $milk->id)->firstOrFail();
        $this->assertSame(400.0, (float) $item2->quantity_on_hand);
        $this->assertSame(2, $transfer->movements()->count());

        // Cross-ownership transfer blocked
        $crossBlocked = false;
        try {
            $transfers->transfer($uniCounter1, $vendorCounter, $milk, 50, 'Illegal cross transfer', $admin);
        } catch (DomainException) {
            $crossBlocked = true;
        }
        $this->assertTrue($crossBlocked);

        // Physical stock count records variance and posts CountVariance movement on manager approval
        $sheet = $counts->createCountSheet($uniCounter1, $uniAdmin);
        $sheet = $counts->recordCounts($sheet, [$item1->id => 550], $uniAdmin, true, 'End of day count');
        $sheet = $counts->approveAndPost($sheet, $uniAdmin, 'Approved shrinkage');

        $this->assertSame(StockCountStatus::Approved, $sheet->status);
        $this->assertSame(550.0, (float) $item1->fresh()->quantity_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'stock_count_id' => $sheet->id,
            'type' => StockMovementType::CountVariance->value,
        ]);
    }

    public function test_order_deduction_timing_stock_enforcement_and_prepared_cancellation_rules(): void
    {
        $inventory = app(InventoryService::class);
        $recipes = app(RecipeService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);

        $staff = User::factory()->create();
        $student = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $student->id, 'balance' => 100000]);

        $counter = Counter::create(['name' => 'Burger Lab', 'slug' => 'burger-lab', 'status' => 'active']);
        $counter->users()->attach($staff->id, ['role' => 'admin']);
        $category = Category::create(['name' => 'Burgers', 'slug' => 'burgers']);

        $patty = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'PATTY-01',
            'name' => 'Wagyu Patty',
            'base_unit' => MeasurementUnit::Piece,
            'standard_unit_cost' => 200,
            'default_reorder_level' => 2,
        ], $staff);
        $inventory->receiveStock($counter, $patty, 5, 200, $staff, 'Opening stock');

        $burger = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Signature Burger',
            'price' => 1500,
            'is_available' => true,
        ]);
        $recipe = $recipes->upsertRecipe($burger, [
            'yield_quantity' => 1,
            'is_active' => true,
            'enforce_stock' => true,
            'auto_disable_menu_item' => true,
        ], [
            ['ingredient_id' => $patty->id, 'quantity_required' => 1],
        ], $staff);

        $this->assertSame(5, $recipes->maxProducibleServings($recipe));

        // 1. KHQR order does NOT deduct while awaiting payment
        $khqrOrder = $orders->place($student, [$burger->id => 2], null, 'asap', ['payment_method' => 'khqr_demo']);
        $pattyItem = InventoryItem::where('counter_id', $counter->id)->where('ingredient_id', $patty->id)->firstOrFail();
        $this->assertSame(5.0, (float) $pattyItem->quantity_on_hand);
        $this->assertSame(InventoryState::None, $khqrOrder->inventory_state);

        // Deducts atomically upon KHQR payment confirmation (5 -> 3)
        $khqrPayment = Payment::findOrFail($khqrOrder->payment_id);
        $payments->markKhqrPaid($khqrPayment, 'BAKONG-999', 'Student Bakong', $staff);
        $this->assertSame(3.0, (float) $pattyItem->fresh()->quantity_on_hand);
        $this->assertSame(InventoryState::Deducted, $khqrOrder->fresh()->inventory_state);

        // 2. Pending cancellation BEFORE kitchen prep restores stock (3 -> 5)
        $this->assertTrue($orders->transition($khqrOrder->fresh(), OrderStatus::Cancelled));
        $this->assertSame(5.0, (float) $pattyItem->fresh()->quantity_on_hand);
        $this->assertSame(InventoryState::Restocked, $khqrOrder->fresh()->inventory_state);

        // 3. Wallet order deducts immediately (5 -> 2), enters Preparing, and cancelling NEVER returns prepared food to stock!
        $walletOrder = $orders->place($student, [$burger->id => 3], null, 'asap', ['payment_method' => 'campus_wallet']);
        $this->assertSame(2.0, (float) $pattyItem->fresh()->quantity_on_hand);
        $this->assertSame(InventoryState::Deducted, $walletOrder->inventory_state);

        $this->assertTrue($orders->transition($walletOrder->fresh(), OrderStatus::Preparing));
        $this->assertTrue($orders->transition($walletOrder->fresh(), OrderStatus::Cancelled));

        $this->assertSame(2.0, (float) $pattyItem->fresh()->quantity_on_hand);
        $this->assertSame(InventoryState::WastageLogged, $walletOrder->fresh()->inventory_state);
        $this->assertSame(0, StockMovement::where('order_id', $walletOrder->id)->where('type', StockMovementType::SaleReversalRestock->value)->count());

        // 4. Attempting to order 3 more when enforce_stock=true and only 2 remain is rejected cleanly
        $insufficientBlocked = false;
        try {
            $orders->place($student, [$burger->id => 3], null, 'asap', ['payment_method' => 'campus_wallet']);
        } catch (DomainException) {
            $insufficientBlocked = true;
        }
        $this->assertTrue($insufficientBlocked);
        $this->assertSame(2.0, (float) $pattyItem->fresh()->quantity_on_hand);

        // 5. Ordering the remaining 2 brings stock to 0 and triggers auto_disable_menu_item + out-of-stock alert
        $lastOrder = $orders->place($student, [$burger->id => 2], null, 'asap', ['payment_method' => 'counter_cash']);
        $this->assertSame(0.0, (float) $pattyItem->fresh()->quantity_on_hand);
        $this->assertFalse($burger->fresh()->is_available);
        $this->assertSame(InventoryState::Deducted, $lastOrder->inventory_state);
        $this->assertTrue($staff->notifications()->where('type', MenuItemStockAlertNotification::class)->exists());
    }
}
