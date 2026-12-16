<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\InventoryState;
use App\Enums\MeasurementUnit;
use App\Enums\StockCountStatus;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\VendorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Stage3AInventoryFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingredients_inventory_recipes_and_transfers_enforce_strict_ownership_boundaries(): void
    {
        $vendors = app(VendorService::class);
        $admin = User::factory()->superAdmin()->create();
        $vendorA = $vendors->createVendor(['name' => 'Alpha Food Co', 'contact_name' => 'Alpha'], $admin);
        $vendorB = $vendors->createVendor(['name' => 'Beta Food Co', 'contact_name' => 'Beta'], $admin);

        $uniCounter = Counter::create(['name' => 'Uni Hall 1', 'slug' => 'uni-hall-1', 'status' => 'active']);
        $vendorCounterA1 = Counter::create(['name' => 'Alpha Stall 1', 'slug' => 'alpha-stall-1', 'status' => 'active']);
        $vendorCounterA2 = Counter::create(['name' => 'Alpha Stall 2', 'slug' => 'alpha-stall-2', 'status' => 'active']);
        $vendorCounterB = Counter::create(['name' => 'Beta Stall 1', 'slug' => 'beta-stall-1', 'status' => 'active']);

        $vendorCounterA1 = $vendors->assignCounterToVendor($vendorCounterA1, $vendorA);
        $vendorCounterA2 = $vendors->assignCounterToVendor($vendorCounterA2, $vendorA);
        $vendorCounterB = $vendors->assignCounterToVendor($vendorCounterB, $vendorB);

        $uniFlour = Ingredient::create([
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'sku' => 'ing-flour',
            'name' => 'Jasmine Rice',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 2,
            'default_reorder_level' => 5000,
        ]);
        $this->assertSame('ING-FLOUR', $uniFlour->sku);
        $this->assertNull($uniFlour->vendor_id);

        $vendorARice = Ingredient::create([
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendorA->id,
            'sku' => 'ING-FLOUR', // Same SKU allowed under different owner
            'name' => 'Alpha Rice',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 3,
            'default_reorder_level' => 2000,
        ]);

        // Duplicate SKU under same owner is rejected
        $duplicateBlocked = false;
        try {
            Ingredient::create([
                'ownership_type' => CounterOwnershipType::UniversityOwned,
                'sku' => 'ING-FLOUR',
                'name' => 'Duplicate Uni Rice',
                'base_unit' => MeasurementUnit::Gram,
            ]);
        } catch (DomainException) {
            $duplicateBlocked = true;
        }
        $this->assertTrue($duplicateBlocked);

        // InventoryItem enforces counter & ingredient ownership match
        $crossInvBlocked = false;
        try {
            InventoryItem::create([
                'counter_id' => $vendorCounterA1->id,
                'ingredient_id' => $uniFlour->id,
                'quantity_on_hand' => 1000,
            ]);
        } catch (DomainException) {
            $crossInvBlocked = true;
        }
        $this->assertTrue($crossInvBlocked);

        $alphaInventory = InventoryItem::create([
            'counter_id' => $vendorCounterA1->id,
            'ingredient_id' => $vendorARice->id,
            'quantity_on_hand' => 1500,
            'reorder_level' => 2000,
            'average_unit_cost' => 3,
        ]);
        $this->assertTrue($alphaInventory->is_low_stock);
        $this->assertSame($vendorA->id, $alphaInventory->vendor_id);
        $this->assertSame(4500, $alphaInventory->totalValuationCents());

        // RecipeIngredient refuses mixing university ingredient into vendor menu recipe
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains']);
        $alphaDish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $vendorCounterA1->id,
            'name' => 'Alpha Rice Bowl',
            'price' => 1200,
            'is_available' => true,
        ]);
        $recipe = Recipe::create([
            'menu_item_id' => $alphaDish->id,
            'counter_id' => $vendorCounterA1->id,
            'yield_quantity' => 1,
        ]);

        $crossRecipeBlocked = false;
        try {
            RecipeIngredient::create([
                'recipe_id' => $recipe->id,
                'ingredient_id' => $uniFlour->id,
                'quantity_required' => 200,
            ]);
        } catch (DomainException) {
            $crossRecipeBlocked = true;
        }
        $this->assertTrue($crossRecipeBlocked);

        RecipeIngredient::create([
            'recipe_id' => $recipe->id,
            'ingredient_id' => $vendorARice->id,
            'quantity_required' => 200,
        ]);
        $this->assertSame(600, $recipe->estimatedUnitCostCents());

        // StockTransfer allows same-vendor transfers (A1 -> A2) and blocks cross-vendor (A1 -> B) and cross-ownership (A1 -> Uni)
        $validTransfer = StockTransfer::create([
            'transfer_code' => 'TRF-2026-0001',
            'from_counter_id' => $vendorCounterA1->id,
            'to_counter_id' => $vendorCounterA2->id,
            'ingredient_id' => $vendorARice->id,
            'quantity' => 500,
            'unit_cost' => 3,
            'reason' => 'Midday rebalance',
            'initiated_by' => $admin->id,
        ]);
        $this->assertSame($vendorA->id, $validTransfer->vendor_id);

        $crossTransferBlocked = false;
        try {
            StockTransfer::create([
                'transfer_code' => 'TRF-2026-0002',
                'from_counter_id' => $vendorCounterA1->id,
                'to_counter_id' => $vendorCounterB->id,
                'ingredient_id' => $vendorARice->id,
                'quantity' => 100,
                'reason' => 'Illegal cross-vendor transfer',
            ]);
        } catch (DomainException) {
            $crossTransferBlocked = true;
        }
        $this->assertTrue($crossTransferBlocked);

        $uniTransferBlocked = false;
        try {
            StockTransfer::create([
                'transfer_code' => 'TRF-2026-0003',
                'from_counter_id' => $vendorCounterA1->id,
                'to_counter_id' => $uniCounter->id,
                'ingredient_id' => $vendorARice->id,
                'quantity' => 100,
                'reason' => 'Illegal vendor-to-uni transfer',
            ]);
        } catch (DomainException) {
            $uniTransferBlocked = true;
        }
        $this->assertTrue($uniTransferBlocked);
    }

    public function test_stock_movements_and_approved_stock_counts_are_immutable_and_orders_default_cleanly(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $counter = Counter::create(['name' => 'Uni Grill', 'slug' => 'uni-grill', 'status' => 'active']);
        $ingredient = Ingredient::create([
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'sku' => 'BEEF-01',
            'name' => 'Beef Patty',
            'base_unit' => MeasurementUnit::Piece,
            'standard_unit_cost' => 150,
            'default_reorder_level' => 20,
        ]);
        $inventory = InventoryItem::create([
            'counter_id' => $counter->id,
            'ingredient_id' => $ingredient->id,
            'quantity_on_hand' => 50,
            'reorder_level' => 20,
            'average_unit_cost' => 150,
        ]);

        $movement = StockMovement::create([
            'movement_code' => 'STK-2026-000001',
            'inventory_item_id' => $inventory->id,
            'counter_id' => $counter->id,
            'ingredient_id' => $ingredient->id,
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'type' => StockMovementType::Receiving,
            'quantity_delta' => 50,
            'quantity_before' => 0,
            'quantity_after' => 50,
            'unit_cost' => 150,
            'total_cost' => 7500,
            'reason' => 'Initial stock',
            'recorded_by' => $admin->id,
        ]);

        $movementUpdateBlocked = false;
        try {
            $movement->update(['reason' => 'Tampered']);
        } catch (LogicException) {
            $movementUpdateBlocked = true;
        }
        $this->assertTrue($movementUpdateBlocked);

        $stockCount = StockCount::create([
            'count_code' => 'CNT-2026-0001',
            'counter_id' => $counter->id,
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'status' => StockCountStatus::Completed,
            'counted_by' => $admin->id,
        ]);

        $countLine = StockCountItem::create([
            'stock_count_id' => $stockCount->id,
            'inventory_item_id' => $inventory->id,
            'ingredient_id' => $ingredient->id,
            'system_quantity' => 50,
            'counted_quantity' => 48,
            'unit_cost' => 150,
        ]);
        $this->assertSame(-2.0, (float) $countLine->variance_quantity);
        $this->assertSame(-300.0, (float) $countLine->variance_cost);

        $stockCount->update([
            'status' => StockCountStatus::Approved,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $countLockEnforced = false;
        try {
            $stockCount->update(['notes' => 'Post approval edit']);
        } catch (LogicException) {
            $countLockEnforced = true;
        }
        $this->assertTrue($countLockEnforced);

        $student = User::factory()->create();
        $order = Order::create([
            'user_id' => $student->id,
            'counter_id' => $counter->id,
            'total_amount' => 1200,
            'status' => 'pending',
        ])->fresh();
        $this->assertSame(InventoryState::None, $order->inventory_state);
    }
}
