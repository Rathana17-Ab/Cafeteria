<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Enums\StockMovementType;
use App\Enums\VendorUserRole;
use App\Http\Requests\Counter\ApproveStockCountRequest;
use App\Http\Requests\Counter\ReceiveStockRequest;
use App\Http\Requests\Counter\StoreStockAdjustmentRequest;
use App\Http\Requests\Counter\StoreStockCountRequest;
use App\Http\Requests\Counter\StoreStockTransferRequest;
use App\Http\Requests\Counter\UpdateStockCountRequest;
use App\Http\Requests\Counter\UpsertRecipeRequest;
use App\Http\Requests\Inventory\StoreIngredientRequest;
use App\Http\Requests\Inventory\UpdateIngredientRequest;
use App\Models\Category;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\StockCount;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Vendor;
use App\Services\InventoryService;
use App\Services\RecipeService;
use App\Services\StockCountService;
use App\Services\StockTransferService;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Stage3CAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_and_recipe_policies_enforce_role_hierarchy_and_ownership_isolation(): void
    {
        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $recipes = app(RecipeService::class);
        $transfers = app(StockTransferService::class);
        $counts = app(StockCountService::class);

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

        $uniCounter1 = Counter::create(['name' => 'Uni Kitchen 1', 'slug' => 'uni-kitchen-1', 'status' => 'active']);
        $uniCounter2 = Counter::create(['name' => 'Uni Kitchen 2', 'slug' => 'uni-kitchen-2', 'status' => 'active']);
        $uniCounter1->users()->attach($uniCounterAdmin->id, ['role' => 'admin']);
        $uniCounter1->users()->attach($uniCounterStaff->id, ['role' => 'staff']);

        $vendorACounter1 = Counter::create(['name' => 'Alpha Main', 'slug' => 'alpha-main', 'status' => 'active']);
        $vendorACounter1 = $vendors->assignCounterToVendor($vendorACounter1, $vendorA);
        $vendorACounter2 = Counter::create(['name' => 'Alpha Kiosk', 'slug' => 'alpha-kiosk', 'status' => 'active']);
        $vendorACounter2 = $vendors->assignCounterToVendor($vendorACounter2, $vendorA);

        $vendorACounter1->users()->attach($managerA->id, ['role' => 'admin']);
        $vendorACounter1->users()->attach($staffA->id, ['role' => 'staff']);

        $vendorBCounter = Counter::create(['name' => 'Beta Stall', 'slug' => 'beta-stall', 'status' => 'active']);
        $vendorBCounter = $vendors->assignCounterToVendor($vendorBCounter, $vendorB);

        $uniIngredient = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'UNI-RICE',
            'name' => 'University Rice',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 1,
            'default_reorder_level' => 1000,
        ], $uniManager);

        $vendorAIngredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'sku' => 'ALP-BEAN',
            'name' => 'Alpha Coffee Bean',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 3,
            'default_reorder_level' => 500,
        ], $ownerA);

        $vendorBIngredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorB->id, [
            'sku' => 'BET-TEA',
            'name' => 'Beta Tea Leaf',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 2,
            'default_reorder_level' => 500,
        ], $ownerB);

        $uniInvItem = $inventory->receiveStock($uniCounter1, $uniIngredient, 2000, 1, $uniCounterAdmin)->inventoryItem;
        $vendorAInvItem = $inventory->receiveStock($vendorACounter1, $vendorAIngredient, 1500, 3, $managerA)->inventoryItem;
        $vendorBInvItem = $inventory->receiveStock($vendorBCounter, $vendorBIngredient, 1000, 2, $ownerB)->inventoryItem;

        $category = Category::create(['name' => 'Drinks', 'slug' => 'drinks', 'is_active' => true]);
        $uniMenuItem = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $uniCounter1->id,
            'name' => 'Rice Bowl',
            'slug' => 'rice-bowl',
            'price' => 500,
            'is_available' => true,
        ]);
        $vendorAMenuItem = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $vendorACounter1->id,
            'name' => 'Alpha Espresso',
            'slug' => 'alpha-espresso',
            'price' => 350,
            'is_available' => true,
        ]);

        $uniRecipe = $recipes->upsertRecipe($uniMenuItem, ['yield_quantity' => 1], [
            ['ingredient_id' => $uniIngredient->id, 'quantity_required' => 150],
        ], $uniManager);
        $vendorARecipe = $recipes->upsertRecipe($vendorAMenuItem, ['yield_quantity' => 1], [
            ['ingredient_id' => $vendorAIngredient->id, 'quantity_required' => 18],
        ], $ownerA);

        $uniTransfer = $transfers->transfer($uniCounter1, $uniCounter2, $uniIngredient, 200, 'Rebalance', $uniManager);
        $vendorATransfer = $transfers->transfer($vendorACounter1, $vendorACounter2, $vendorAIngredient, 100, 'Rebalance', $ownerA);

        $uniCount = $counts->createCountSheet($uniCounter1, $uniCounterStaff);
        $vendorACount = $counts->createCountSheet($vendorACounter1, $staffA);
        $vendorBCount = $counts->createCountSheet($vendorBCounter, $ownerB);

        // SuperAdmin manages all single-owner models, but cross-ownership transfers remain blocked
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $uniIngredient));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $vendorAIngredient));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage', [Recipe::class, $vendorBCounter]));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('approve', $vendorBCount));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', [StockTransfer::class, $uniCounter1, $uniCounter2]));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('create', [StockTransfer::class, $uniCounter1, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('create', [StockTransfer::class, $vendorACounter1, $vendorBCounter]));

        // University Manager: full university inventory access, strictly blocked from vendor inventory
        $this->assertTrue(Gate::forUser($uniManager)->allows('manage-university-inventory'));
        $this->assertTrue(Gate::forUser($uniManager)->allows('create', [Ingredient::class, CounterOwnershipType::UniversityOwned, null]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('receive', [InventoryItem::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('adjust', [InventoryItem::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('manage', [Recipe::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('create', [StockTransfer::class, $uniCounter1, $uniCounter2]));
        $this->assertTrue(Gate::forUser($uniManager)->allows('approve', $uniCount));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAIngredient));
        $this->assertFalse(Gate::forUser($uniManager)->allows('create', [Ingredient::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorAInvItem));
        $this->assertFalse(Gate::forUser($uniManager)->allows('receive', [InventoryItem::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorARecipe));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorATransfer));
        $this->assertFalse(Gate::forUser($uniManager)->allows('view', $vendorACount));

        // University Staff: assigned counter access, receiving/loss/count allowed, count approval restricted to counter admin
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('view', $uniIngredient));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('create', [Ingredient::class, CounterOwnershipType::UniversityOwned, null]));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('view', $uniInvItem));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('receive', [InventoryItem::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('recordLoss', [InventoryItem::class, $uniCounter1]));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('adjust', [InventoryItem::class, $uniCounter1]));
        $this->assertTrue(Gate::forUser($uniCounterStaff)->allows('recordCounts', $uniCount));
        $this->assertFalse(Gate::forUser($uniCounterStaff)->allows('approve', $uniCount));
        $this->assertTrue(Gate::forUser($uniCounterAdmin)->allows('approve', $uniCount));
        $this->assertFalse(Gate::forUser($uniCounterAdmin)->allows('receive', [InventoryItem::class, $uniCounter2]));

        // Vendor A Owner: full access across all Vendor A counters/ingredients/recipes/transfers/counts, zero access elsewhere
        $this->assertFalse(Gate::forUser($ownerA)->allows('manage-university-inventory'));
        $this->assertTrue(Gate::forUser($ownerA)->allows('create', [Ingredient::class, CounterOwnershipType::VendorOperated, $vendorA]));
        $this->assertTrue(Gate::forUser($ownerA)->allows('create', [StockTransfer::class, $vendorACounter1, $vendorACounter2]));
        $this->assertTrue(Gate::forUser($ownerA)->allows('approve', $vendorACount));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $uniIngredient));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $vendorBIngredient));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $vendorBInvItem));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $vendorBCount));
        $this->assertFalse(Gate::forUser($ownerA)->allows('view', $uniTransfer));

        // Vendor A Manager: assigned counter inventory & vendor catalog OK, unassigned Vendor A counter blocked
        $this->assertTrue(Gate::forUser($managerA)->allows('update', $vendorAIngredient));
        $this->assertTrue(Gate::forUser($managerA)->allows('receive', [InventoryItem::class, $vendorACounter1]));
        $this->assertTrue(Gate::forUser($managerA)->allows('adjust', [InventoryItem::class, $vendorACounter1]));
        $this->assertTrue(Gate::forUser($managerA)->allows('manage-counter-recipes', $vendorACounter1));
        $this->assertTrue(Gate::forUser($managerA)->allows('approve', $vendorACount));
        $this->assertFalse(Gate::forUser($managerA)->allows('receive', [InventoryItem::class, $vendorACounter2]));
        $this->assertFalse(Gate::forUser($managerA)->allows('create', [StockTransfer::class, $vendorACounter1, $vendorACounter2]));

        // Vendor A Staff: read stock + record counts & wastage on assigned counter only; no approve, transfer, adjust, receive, or recipe edit
        $this->assertTrue(Gate::forUser($staffA)->allows('view', $vendorAIngredient));
        $this->assertFalse(Gate::forUser($staffA)->allows('update', $vendorAIngredient));
        $this->assertTrue(Gate::forUser($staffA)->allows('viewAny', [InventoryItem::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('viewAny', [InventoryItem::class, $vendorACounter2]));
        $this->assertTrue(Gate::forUser($staffA)->allows('recordLoss', [InventoryItem::class, $vendorACounter1]));
        $this->assertTrue(Gate::forUser($staffA)->allows('recordCounts', $vendorACount));
        $this->assertFalse(Gate::forUser($staffA)->allows('receive', [InventoryItem::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('adjust', [InventoryItem::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('manage', [Recipe::class, $vendorACounter1]));
        $this->assertFalse(Gate::forUser($staffA)->allows('approve', $vendorACount));
        $this->assertFalse(Gate::forUser($staffA)->allows('create', [StockTransfer::class, $vendorACounter1, $vendorACounter2]));
        $this->assertTrue(Gate::forUser($staffA)->allows('view', $uniRecipe) === false);

        // Rival Vendor B Owner & Student: zero access to Vendor A or University
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $vendorAIngredient));
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $vendorAInvItem));
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $vendorARecipe));
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $vendorACount));
        $this->assertFalse(Gate::forUser($student)->allows('viewAny', [InventoryItem::class, $uniCounter1]));
        $this->assertFalse(Gate::forUser($student)->allows('view', $uniIngredient));
    }

    public function test_inventory_form_requests_enforce_authorization_ownership_and_post_approval_locks(): void
    {
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::post('/_test/admin/ingredients', fn (StoreIngredientRequest $r) => response()->json($r->validated()));
            Route::post('/_test/vendor/{vendor:slug}/ingredients', fn (StoreIngredientRequest $r, Vendor $vendor) => response()->json($r->validated()));
            Route::put('/_test/vendor/{vendor:slug}/ingredients/{ingredient}', fn (UpdateIngredientRequest $r, Vendor $vendor, Ingredient $ingredient) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/receive', fn (ReceiveStockRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/adjust', fn (StoreStockAdjustmentRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/transfer', fn (StoreStockTransferRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/menu/{menuItem}/recipe', fn (UpsertRecipeRequest $r, Counter $counter, MenuItem $menuItem) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/counts', fn (StoreStockCountRequest $r, Counter $counter) => response()->json($r->validated()));
            Route::put('/_test/counter/{counter:slug}/counts/{stockCount}', fn (UpdateStockCountRequest $r, Counter $counter, StockCount $stockCount) => response()->json($r->validated()));
            Route::post('/_test/counter/{counter:slug}/counts/{stockCount}/approve', fn (ApproveStockCountRequest $r, Counter $counter, StockCount $stockCount) => response()->json($r->validated()));
        });

        $vendors = app(VendorService::class);
        $inventory = app(InventoryService::class);
        $counts = app(StockCountService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $uniStaff = User::factory()->create();
        $ownerA = User::factory()->create();
        $staffA = User::factory()->create();
        $ownerB = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);
        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $uniCounter = Counter::create(['name' => 'Uni Bistro', 'slug' => 'uni-bistro', 'status' => 'active']);
        $uniCounter->users()->attach($uniStaff->id, ['role' => 'staff']);

        $vendorACounter1 = Counter::create(['name' => 'Alpha Bar', 'slug' => 'alpha-bar', 'status' => 'active']);
        $vendorACounter1 = $vendors->assignCounterToVendor($vendorACounter1, $vendorA);
        $vendorACounter1->users()->attach($staffA->id, ['role' => 'staff']);

        $vendorACounter2 = Counter::create(['name' => 'Alpha Tea', 'slug' => 'alpha-tea', 'status' => 'active']);
        $vendorACounter2 = $vendors->assignCounterToVendor($vendorACounter2, $vendorA);

        $vendorBCounter = Counter::create(['name' => 'Beta Grill', 'slug' => 'beta-grill', 'status' => 'active']);
        $vendorBCounter = $vendors->assignCounterToVendor($vendorBCounter, $vendorB);

        $uniIngredient = $inventory->createIngredient(CounterOwnershipType::UniversityOwned, null, [
            'sku' => 'SUGAR-1KG',
            'name' => 'White Sugar',
            'base_unit' => MeasurementUnit::Gram,
            'standard_unit_cost' => 1,
            'default_reorder_level' => 500,
        ], $uniManager);

        $vendorAIngredient = $inventory->createIngredient(CounterOwnershipType::VendorOperated, $vendorA->id, [
            'sku' => 'ALP-MILK',
            'name' => 'Oat Milk',
            'base_unit' => MeasurementUnit::Milliliter,
            'standard_unit_cost' => 2,
            'default_reorder_level' => 1000,
        ], $ownerA);

        $invItemA = $inventory->receiveStock($vendorACounter1, $vendorAIngredient, 2000, 2, $ownerA)->inventoryItem;

        $category = Category::create(['name' => 'Latte', 'slug' => 'latte', 'is_active' => true]);
        $vendorAMenuItem = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $vendorACounter1->id,
            'name' => 'Oat Latte',
            'slug' => 'oat-latte',
            'price' => 450,
            'is_available' => true,
        ]);

        // StoreIngredientRequest & UpdateIngredientRequest
        $this->actingAs($uniManager)->postJson('/_test/admin/ingredients', [
            'ownership_type' => 'university_owned',
            'sku' => 'NEW-FLOUR',
            'name' => 'Cake Flour',
            'base_unit' => 'g',
            'standard_unit_cost' => 2,
            'default_reorder_level' => 1000,
        ])->assertOk();

        $this->actingAs($uniManager)->postJson('/_test/admin/ingredients', [
            'ownership_type' => 'vendor_operated',
            'vendor_id' => $vendorA->id,
            'sku' => 'HACK-01',
            'name' => 'Blocked Cross Tenant',
            'base_unit' => 'g',
            'standard_unit_cost' => 2,
            'default_reorder_level' => 100,
        ])->assertForbidden();

        $this->actingAs($staffA)->postJson("/_test/vendor/{$vendorA->slug}/ingredients", [
            'sku' => 'STAFF-NO',
            'name' => 'Staff Cannot Add',
            'base_unit' => 'pcs',
            'standard_unit_cost' => 10,
            'default_reorder_level' => 5,
        ])->assertForbidden();

        // Duplicate SKU rejected with 422
        $this->actingAs($ownerA)->postJson("/_test/vendor/{$vendorA->slug}/ingredients", [
            'sku' => 'alp-milk',
            'name' => 'Duplicate Milk',
            'base_unit' => 'ml',
            'standard_unit_cost' => 2,
            'default_reorder_level' => 500,
        ])->assertUnprocessable()->assertJsonValidationErrors('sku');

        // Vendor B Owner blocked from Vendor A update even with valid SKU
        $this->actingAs($ownerB)->putJson("/_test/vendor/{$vendorA->slug}/ingredients/{$vendorAIngredient->id}", [
            'sku' => 'ALP-MILK',
            'name' => 'Hijacked',
            'base_unit' => 'ml',
            'standard_unit_cost' => 2,
            'default_reorder_level' => 500,
        ])->assertForbidden();

        // Owner A can update own ingredient while keeping same SKU
        $this->actingAs($ownerA)->putJson("/_test/vendor/{$vendorA->slug}/ingredients/{$vendorAIngredient->id}", [
            'sku' => 'ALP-MILK',
            'name' => 'Barista Oat Milk',
            'base_unit' => 'ml',
            'standard_unit_cost' => 3,
            'default_reorder_level' => 1000,
        ])->assertOk();

        // ReceiveStockRequest: UniStaff OK on uni counter, VendorStaff blocked on vendor counter, cross-ownership ingredient returns 422
        $this->actingAs($uniStaff)->postJson("/_test/counter/{$uniCounter->slug}/receive", [
            'ingredient_id' => $uniIngredient->id,
            'quantity' => 500,
        ])->assertOk();

        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter1->slug}/receive", [
            'ingredient_id' => $vendorAIngredient->id,
            'quantity' => 500,
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter1->slug}/receive", [
            'ingredient_id' => $uniIngredient->id,
            'quantity' => 500,
        ])->assertUnprocessable()->assertJsonValidationErrors('ingredient_id');

        // StoreStockAdjustmentRequest: VendorStaff allowed wastage, blocked adjustment_in
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter1->slug}/adjust", [
            'ingredient_id' => $vendorAIngredient->id,
            'type' => StockMovementType::Wastage->value,
            'quantity' => 50,
            'reason' => 'Spilled carton',
        ])->assertOk();

        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter1->slug}/adjust", [
            'ingredient_id' => $vendorAIngredient->id,
            'type' => StockMovementType::AdjustmentIn->value,
            'quantity' => 50,
            'reason' => 'Unauthorized stock add',
        ])->assertForbidden();

        // StoreStockTransferRequest: same-vendor Owner OK, cross-vendor blocked even for SuperAdmin
        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter1->slug}/transfer", [
            'to_counter_id' => $vendorACounter2->id,
            'ingredient_id' => $vendorAIngredient->id,
            'quantity' => 100,
            'reason' => 'Shift prep',
        ])->assertOk();

        $this->actingAs($superAdmin)->postJson("/_test/counter/{$vendorACounter1->slug}/transfer", [
            'to_counter_id' => $vendorBCounter->id,
            'ingredient_id' => $vendorAIngredient->id,
            'quantity' => 100,
            'reason' => 'Cross vendor disallowed',
        ])->assertForbidden();

        // UpsertRecipeRequest: VendorStaff forbidden, cross-ownership ingredient 422, VendorOwner OK
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter1->slug}/menu/{$vendorAMenuItem->id}/recipe", [
            'yield_quantity' => 1,
            'ingredients' => [
                ['ingredient_id' => $vendorAIngredient->id, 'quantity_required' => 200],
            ],
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter1->slug}/menu/{$vendorAMenuItem->id}/recipe", [
            'yield_quantity' => 1,
            'ingredients' => [
                ['ingredient_id' => $uniIngredient->id, 'quantity_required' => 200],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('ingredients.0.ingredient_id');

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter1->slug}/menu/{$vendorAMenuItem->id}/recipe", [
            'yield_quantity' => 1,
            'ingredients' => [
                ['ingredient_id' => $vendorAIngredient->id, 'quantity_required' => 200],
            ],
        ])->assertOk();

        // StockCount workflow requests: Staff can create & submit quantities, CANNOT approve; once approved, locked (403)
        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter1->slug}/counts", [
            'notes' => 'Closing count',
        ])->assertOk();

        $sheet = $counts->createCountSheet($vendorACounter1, $staffA, 'Shift count');

        $this->actingAs($staffA)->putJson("/_test/counter/{$vendorACounter1->slug}/counts/{$sheet->id}", [
            'quantities' => [$invItemA->id => 1900],
        ])->assertOk();

        $this->actingAs($staffA)->postJson("/_test/counter/{$vendorACounter1->slug}/counts/{$sheet->id}/approve", [
            'notes' => 'Self approve attempt',
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter1->slug}/counts/{$sheet->id}/approve", [
            'notes' => 'Owner approved',
        ])->assertOk();

        $counts->approveAndPost($sheet, $ownerA, 'Approved via service');

        $this->actingAs($ownerA)->putJson("/_test/counter/{$vendorACounter1->slug}/counts/{$sheet->id}", [
            'quantities' => [$invItemA->id => 1500],
        ])->assertForbidden();

        $this->actingAs($ownerA)->postJson("/_test/counter/{$vendorACounter1->slug}/counts/{$sheet->id}/approve", [
            'notes' => 'Re-approve attempt',
        ])->assertForbidden();
    }
}
