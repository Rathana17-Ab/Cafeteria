<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\StockCountStatus;
use App\Enums\StockMovementType;
use App\Enums\VendorUserRole;
use App\Models\Category;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\StockCount;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage3DInventoryUiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_vendor_inventory_portals_enforce_ownership_boundaries(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);

        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);

        $ownerA = User::factory()->create(['email_verified_at' => now()]);
        $staffA = User::factory()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->create(['email_verified_at' => now()]);

        $vendorA = $vendors->createVendor(['name' => 'Alpha Coffee', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);

        $vendorB = $vendors->createVendor(['name' => 'Beta Bistro', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $vendorBIngredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorB->id, [
            'sku' => 'BET-BEEF',
            'name' => 'Wagyu Strips',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 15,
            'default_reorder_level' => 500,
        ], $ownerB);

        // Unauthorized users blocked from Admin inventory
        $this->actingAs($student)->get(route('admin.inventory.index'))->assertForbidden();
        $this->actingAs($ownerA)->get(route('admin.inventory.index'))->assertForbidden();

        // University Manager manages university ingredients cleanly
        $this->actingAs($uniManager)->get(route('admin.inventory.index'))->assertOk();
        $this->actingAs($uniManager)->get(route('admin.inventory.ingredients.create'))->assertOk();

        $this->actingAs($uniManager)->post(route('admin.inventory.ingredients.store'), [
            'ownership_type' => 'university_owned',
            'sku' => 'uni-rice-25kg',
            'name' => 'Jasmine Rice',
            'category' => 'dry-goods',
            'base_unit' => 'g',
            'standard_unit_cost' => 2,
            'default_reorder_level' => 2000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.inventory.index'));

        $uniIngredient = Ingredient::where('sku', 'UNI-RICE-25KG')->firstOrFail();
        $this->assertTrue($uniIngredient->isUniversityOwned());

        $this->actingAs($uniManager)->get(route('admin.inventory.ingredients.edit', $uniIngredient))->assertOk();
        $this->actingAs($uniManager)->put(route('admin.inventory.ingredients.update', $uniIngredient), [
            'sku' => 'UNI-RICE-25KG',
            'name' => 'Premium Jasmine Rice',
            'category' => 'dry-goods',
            'base_unit' => 'g',
            'standard_unit_cost' => 3,
            'default_reorder_level' => 2500,
            'is_active' => '1',
        ])->assertRedirect(route('admin.inventory.index'));

        $this->assertSame('Premium Jasmine Rice', $uniIngredient->fresh()->name);

        // University Manager blocked from creating vendor-owned ingredient
        $this->actingAs($uniManager)->post(route('admin.inventory.ingredients.store'), [
            'ownership_type' => 'vendor_operated',
            'vendor_id' => $vendorA->id,
            'sku' => 'CROSS-ATTEMPT',
            'name' => 'Blocked Cross Ownership',
            'base_unit' => 'g',
            'standard_unit_cost' => 1,
            'default_reorder_level' => 100,
        ])->assertForbidden();

        // University Manager does NOT see vendor ingredients even with ?ownership=vendor_operated
        $this->actingAs($uniManager)
            ->get(route('admin.inventory.index', ['ownership' => 'vendor_operated']))
            ->assertOk()
            ->assertDontSee('BET-BEEF');

        // SuperAdmin CAN audit vendor ingredients
        $this->actingAs($superAdmin)
            ->get(route('admin.inventory.index', ['ownership' => 'vendor_operated']))
            ->assertOk()
            ->assertSee('BET-BEEF');

        // Vendor A Portal Inventory Workflow & Isolation
        $this->actingAs($ownerA)->get(route('vendor.inventory.index', $vendorA))->assertOk();
        $this->actingAs($ownerA)->post(route('vendor.inventory.ingredients.store', $vendorA), [
            'sku' => 'alp-espresso',
            'name' => 'Espresso Roast',
            'base_unit' => 'g',
            'standard_unit_cost' => 4,
            'default_reorder_level' => 1000,
            'is_active' => '1',
        ])->assertRedirect(route('vendor.inventory.index', $vendorA));

        $vendorAIngredient = Ingredient::where('sku', 'ALP-ESPRESSO')->firstOrFail();
        $this->assertSame($vendorA->id, $vendorAIngredient->vendor_id);

        $this->actingAs($ownerA)
            ->get(route('vendor.inventory.ingredients.edit', [$vendorA, $vendorAIngredient]))
            ->assertOk();

        // Cross-tenant protections on vendor routes
        $this->actingAs($ownerA)
            ->get(route('vendor.inventory.ingredients.edit', [$vendorA, $vendorBIngredient]))
            ->assertNotFound();
        $this->actingAs($ownerB)->get(route('vendor.inventory.index', $vendorA))->assertForbidden();
        $this->actingAs($uniManager)->get(route('vendor.inventory.index', $vendorA))->assertForbidden();

        // Vendor Staff can view vendor inventory overview but cannot create or edit master ingredients
        $this->actingAs($staffA)->get(route('vendor.inventory.index', $vendorA))->assertOk();
        $this->actingAs($staffA)->post(route('vendor.inventory.ingredients.store', $vendorA), [
            'sku' => 'STAFF-SKU',
            'name' => 'Forbidden SKU',
            'base_unit' => 'g',
            'standard_unit_cost' => 1,
            'default_reorder_level' => 100,
        ])->assertForbidden();
    }

    public function test_counter_inventory_counts_transfers_and_recipe_routes_execute_end_to_end(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);

        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $uniStaff = User::factory()->create(['email_verified_at' => now()]);

        $ownerA = User::factory()->create(['email_verified_at' => now()]);
        $staffA = User::factory()->create(['email_verified_at' => now()]);

        $vendorA = $vendors->createVendor(['name' => 'Alpha Cafe', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);

        $uniCounter1 = Counter::create(['name' => 'Uni Counter 1', 'slug' => 'uni-counter-1', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni Counter 2', 'slug' => 'uni-counter-2', 'status' => 'active']);
        $uniCounter1->users()->attach($uniStaff->id, ['role' => 'staff']);

        $vendorCounter1 = Counter::create(['name' => 'Alpha Stall 1', 'slug' => 'alpha-stall-1', 'status' => 'active']);
        $vendorCounter1 = $vendors->assignCounterToVendor($vendorCounter1, $vendorA);
        $vendorCounter1->users()->attach($staffA->id, ['role' => 'staff']);

        $uniIngredient = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'UNI-NOODLE',
            'name' => 'Egg Noodles',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 1,
            'default_reorder_level' => 500,
        ], $uniManager);

        $vendorIngredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'sku' => 'ALP-SYRUP',
            'name' => 'Vanilla Syrup',
            'base_unit' => MeasurementUnit::Milliliter,
            'standard_unit_cost' => 2,
            'default_reorder_level' => 300,
        ], $ownerA);

        // University Counter Staff receives stock & logs wastage
        $this->actingAs($uniStaff)->get(route('counter.inventory.index', $uniCounter1))->assertOk();
        $this->actingAs($uniStaff)->post(route('counter.inventory.receive', $uniCounter1), [
            'ingredient_id' => $uniIngredient->id,
            'quantity' => 2000,
            'unit_cost' => 2,
            'reference' => 'PO-101',
            'reason' => 'Morning delivery',
        ])->assertRedirect(route('counter.inventory.index', $uniCounter1));

        $uniInvItem = InventoryItem::where('counter_id', $uniCounter1->id)
            ->where('ingredient_id', $uniIngredient->id)
            ->firstOrFail();
        $this->assertEquals(2000.0, (float) $uniInvItem->quantity_on_hand);

        $this->actingAs($uniStaff)->post(route('counter.inventory.adjust', $uniCounter1), [
            'ingredient_id' => $uniIngredient->id,
            'type' => StockMovementType::Wastage->value,
            'quantity' => 100,
            'reason' => 'Dropped tray',
        ])->assertRedirect(route('counter.inventory.index', $uniCounter1));

        $this->assertEquals(1900.0, (float) $uniInvItem->fresh()->quantity_on_hand);

        // Staff starts count sheet and enters physical quantities (1850), cannot self-approve
        $this->actingAs($uniStaff)->get(route('counter.inventory.counts.index', $uniCounter1))->assertOk();
        $this->actingAs($uniStaff)->post(route('counter.inventory.counts.store', $uniCounter1), [
            'notes' => 'Closing physical check',
        ])->assertRedirect();

        $sheet = StockCount::where('counter_id', $uniCounter1->id)->firstOrFail();

        $this->actingAs($uniStaff)->get(route('counter.inventory.counts.show', [$uniCounter1, $sheet]))->assertOk();
        $this->actingAs($uniStaff)->put(route('counter.inventory.counts.update', [$uniCounter1, $sheet]), [
            'quantities' => [$uniInvItem->id => 1850],
            'mark_completed' => '1',
            'notes' => 'Counted after prep',
        ])->assertRedirect(route('counter.inventory.counts.show', [$uniCounter1, $sheet]));

        $this->actingAs($uniStaff)
            ->post(route('counter.inventory.counts.approve', [$uniCounter1, $sheet]), [])
            ->assertForbidden();

        // University Manager approves count -> locks sheet & updates balance to 1850
        $this->actingAs($uniManager)
            ->post(route('counter.inventory.counts.approve', [$uniCounter1, $sheet]), ['notes' => 'Verified'])
            ->assertRedirect(route('counter.inventory.counts.show', [$uniCounter1, $sheet]));

        $this->assertSame(StockCountStatus::Approved, $sheet->fresh()->status);
        $this->assertEquals(1850.0, (float) $uniInvItem->fresh()->quantity_on_hand);

        // University Manager executes same-owner transfer to Uni Counter 2, blocked from Vendor Counter 1
        $this->actingAs($uniManager)->post(route('counter.inventory.transfer', $uniCounter1), [
            'to_counter_id' => $uniCounter2->id,
            'ingredient_id' => $uniIngredient->id,
            'quantity' => 350,
            'reason' => 'Rebalance',
        ])->assertRedirect(route('counter.inventory.index', $uniCounter1));

        $this->assertEquals(1500.0, (float) $uniInvItem->fresh()->quantity_on_hand);
        $uniInvItem2 = InventoryItem::where('counter_id', $uniCounter2->id)
            ->where('ingredient_id', $uniIngredient->id)
            ->firstOrFail();
        $this->assertEquals(350.0, (float) $uniInvItem2->quantity_on_hand);

        $this->actingAs($uniManager)->post(route('counter.inventory.transfer', $uniCounter1), [
            'to_counter_id' => $vendorCounter1->id,
            'ingredient_id' => $uniIngredient->id,
            'quantity' => 50,
            'reason' => 'Illegal cross-owner transfer',
        ])->assertForbidden();

        // Vendor Owner manages recipe BOM via routes; Vendor Staff can view but cannot upsert or delete
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee', 'is_active' => true]);
        $dish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $vendorCounter1->id,
            'name' => 'Vanilla Iced Latte',
            'slug' => 'vanilla-iced-latte',
            'price' => 450,
            'is_available' => true,
        ]);

        $inventory->receiveStock($vendorCounter1, $vendorIngredient, 1000, 2, $ownerA);

        $this->actingAs($staffA)->get(route('counter.recipes.index', $vendorCounter1))->assertOk();
        $this->actingAs($staffA)->put(route('counter.recipes.upsert', [$vendorCounter1, $dish]), [
            'yield_quantity' => 1,
            'ingredients' => [
                ['ingredient_id' => $vendorIngredient->id, 'quantity_required' => 30],
            ],
        ])->assertForbidden();

        $this->actingAs($ownerA)->get(route('counter.recipes.edit', [$vendorCounter1, $dish]))->assertOk();
        $this->actingAs($ownerA)->put(route('counter.recipes.upsert', [$vendorCounter1, $dish]), [
            'yield_quantity' => 1,
            'is_active' => '1',
            'enforce_stock' => '1',
            'auto_disable_menu_item' => '1',
            'ingredients' => [
                ['ingredient_id' => $vendorIngredient->id, 'quantity_required' => 25, 'notes' => '2 pumps'],
            ],
        ])->assertRedirect(route('counter.recipes.edit', [$vendorCounter1, $dish]));

        $recipe = Recipe::where('menu_item_id', $dish->id)->firstOrFail();
        $this->assertTrue($recipe->enforce_stock);
        $this->assertTrue($recipe->auto_disable_menu_item);
        $this->assertCount(1, $recipe->ingredients);

        // Vendor Staff cannot delete recipe, Vendor Owner can
        $this->actingAs($staffA)->delete(route('counter.recipes.destroy', [$vendorCounter1, $dish]))->assertForbidden();
        $this->actingAs($ownerA)->delete(route('counter.recipes.destroy', [$vendorCounter1, $dish]))
            ->assertRedirect(route('counter.recipes.index', $vendorCounter1));
        $this->assertNull(Recipe::where('menu_item_id', $dish->id)->first());
    }
}
