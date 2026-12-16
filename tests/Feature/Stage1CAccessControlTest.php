<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\RentCycle;
use App\Enums\VendorUserRole;
use App\Models\BusinessAgreement;
use App\Models\Counter;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AgreementService;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Stage1CAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_and_university_middlewares_enforce_roles_and_tenant_isolation(): void
    {
        Route::middleware(['web', 'auth', 'vendor:staff'])->get('/_test/vendor/{vendor:slug}/staff', fn (Vendor $vendor) => response($vendor->slug));
        Route::middleware(['web', 'auth', 'vendor:manager'])->get('/_test/vendor/{vendor:slug}/manager', fn (Vendor $vendor) => response('ok'));
        Route::middleware(['web', 'auth', 'vendor:owner'])->get('/_test/vendor/{vendor:slug}/owner', fn (Vendor $vendor) => response('ok'));
        Route::middleware(['web', 'auth', 'university'])->get('/_test/university/console', fn () => response('ok'));

        $vendors = app(VendorService::class);

        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);

        $ownerA = User::factory()->create(['email_verified_at' => now()]);
        $managerA = User::factory()->create(['email_verified_at' => now()]);
        $staffA = User::factory()->create(['email_verified_at' => now()]);
        $inactiveA = User::factory()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->create(['email_verified_at' => now()]);

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $managerA, VendorUserRole::Manager, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);
        $vendors->assignUser($vendorA, $inactiveA, VendorUserRole::Staff, $ownerA, isActive: false);

        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        // Vendor A role hierarchy on own vendor routes
        $this->actingAs($ownerA)->get("/_test/vendor/{$vendorA->slug}/owner")->assertOk();
        $this->actingAs($managerA)->get("/_test/vendor/{$vendorA->slug}/manager")->assertOk();
        $this->actingAs($managerA)->get("/_test/vendor/{$vendorA->slug}/owner")->assertForbidden();
        $this->actingAs($staffA)->get("/_test/vendor/{$vendorA->slug}/staff")->assertOk();
        $this->actingAs($staffA)->get("/_test/vendor/{$vendorA->slug}/manager")->assertForbidden();
        $this->actingAs($staffA)->get("/_test/vendor/{$vendorA->slug}/owner")->assertForbidden();
        $this->actingAs($inactiveA)->get("/_test/vendor/{$vendorA->slug}/staff")->assertForbidden();

        // Cross-vendor isolation: Vendor B Owner cannot touch Vendor A (even staff routes), and vice versa
        $this->actingAs($ownerB)->get("/_test/vendor/{$vendorA->slug}/staff")->assertForbidden();
        $this->actingAs($ownerA)->get("/_test/vendor/{$vendorB->slug}/staff")->assertForbidden();

        // Unknown vendor slug returns 404
        $this->actingAs($ownerA)->get('/_test/vendor/nonexistent-vendor/staff')->assertNotFound();

        // University middleware permits SuperAdmin & UniversityManager, excludes Student & Vendor Owner
        $this->actingAs($superAdmin)->get('/_test/university/console')->assertOk();
        $this->actingAs($uniManager)->get('/_test/university/console')->assertOk();
        $this->actingAs($student)->get('/_test/university/console')->assertForbidden();
        $this->actingAs($ownerA)->get('/_test/university/console')->assertForbidden();

        // Super-admin-only existing endpoints remain blocked for University Manager
        $this->actingAs($uniManager)
            ->post(route('admin.users.toggle-admin', $student))
            ->assertForbidden();
    }

    public function test_vendor_agreement_and_counter_policies_enforce_role_boundaries(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);

        $superAdmin = User::factory()->superAdmin()->create();
        $uniManager = User::factory()->universityManager()->create();
        $ownerA = User::factory()->create();
        $managerA = User::factory()->create();
        $staffA = User::factory()->create();
        $ownerB = User::factory()->create();

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $managerA, VendorUserRole::Manager, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);

        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $superAdmin, $ownerB);

        $uniCounter = Counter::create(['name' => 'Uni Hall', 'slug' => 'uni-hall', 'status' => 'active']);
        $vendorCounterA1 = Counter::create(['name' => 'Alpha 1', 'slug' => 'alpha-1', 'status' => 'active']);
        $vendorCounterA2 = Counter::create(['name' => 'Alpha 2', 'slug' => 'alpha-2', 'status' => 'active']);
        $vendorCounterB = Counter::create(['name' => 'Beta 1', 'slug' => 'beta-1', 'status' => 'active']);

        $vendorCounterA1 = $vendors->assignCounterToVendor($vendorCounterA1, $vendorA);
        $vendorCounterA2 = $vendors->assignCounterToVendor($vendorCounterA2, $vendorA);
        $vendorCounterB = $vendors->assignCounterToVendor($vendorCounterB, $vendorB);
        $vendors->assignUserToCounter($vendorCounterA1, $staffA);

        $draft = $agreements->createDraft($vendorCounterA1, $vendorA, [
            'title' => 'Alpha Contract',
            'effective_from' => '2026-01-01',
            'fixed_rent_amount' => 20000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::None,
        ], $uniManager);

        // VendorPolicy checks
        $this->assertTrue(Gate::forUser($uniManager)->allows('viewAny', Vendor::class));
        $this->assertTrue(Gate::forUser($ownerA)->allows('manageUsers', $vendorA));
        $this->assertTrue(Gate::forUser($ownerA)->allows('viewFinancials', $vendorA));
        $this->assertFalse(Gate::forUser($managerA)->allows('viewFinancials', $vendorA));
        $this->assertFalse(Gate::forUser($ownerA)->allows('update', $vendorA));
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $vendorA));

        // BusinessAgreementPolicy: University Manager can draft/submit, ONLY Super Admin approves/terminates
        $this->assertTrue(Gate::forUser($uniManager)->allows('update', $draft));
        $this->assertTrue(Gate::forUser($uniManager)->allows('submit', $draft));
        $this->assertFalse(Gate::forUser($uniManager)->allows('approve', $draft));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('approve', $draft));
        $this->assertTrue(Gate::forUser($ownerA)->allows('view', $draft));
        $this->assertFalse(Gate::forUser($ownerA)->allows('approve', $draft));
        $this->assertFalse(Gate::forUser($staffA)->allows('view', $draft));
        $this->assertFalse(Gate::forUser($ownerB)->allows('view', $draft));

        $active = $agreements->approveAndActivate($draft, $superAdmin);
        $this->assertSame(AgreementStatus::Active, $active->status);
        $this->assertFalse(Gate::forUser($uniManager)->allows('update', $active));
        $this->assertFalse(Gate::forUser($uniManager)->allows('terminate', $active));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('terminate', $active));

        // CounterPolicy: University Manager manages uni counters ONLY; Vendor Owner manages ALL own vendor counters
        $this->assertTrue(Gate::forUser($uniManager)->allows('manageUsers', $uniCounter));
        $this->assertFalse(Gate::forUser($uniManager)->allows('manageUsers', $vendorCounterA1));
        $this->assertFalse(Gate::forUser($uniManager)->allows('manageOwnership', $uniCounter));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manageOwnership', $uniCounter));

        $this->assertTrue(Gate::forUser($ownerA)->allows('manageUsers', $vendorCounterA1));
        $this->assertTrue(Gate::forUser($ownerA)->allows('manageUsers', $vendorCounterA2));
        $this->assertFalse(Gate::forUser($ownerA)->allows('manageUsers', $uniCounter));
        $this->assertFalse(Gate::forUser($ownerA)->allows('manageUsers', $vendorCounterB));

        // Vendor Staff scoped strictly to assigned counter A1, never unassigned A2, and never counter admin
        $this->assertTrue(Gate::forUser($staffA)->allows('manageOrders', $vendorCounterA1));
        $this->assertFalse(Gate::forUser($staffA)->allows('manageOrders', $vendorCounterA2));
        $this->assertFalse(Gate::forUser($staffA)->allows('manageUsers', $vendorCounterA1));
    }

    public function test_counter_user_controller_prevents_cross_vendor_user_listing_attachment_and_stale_access(): void
    {
        $vendors = app(VendorService::class);
        $admin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $ownerA = User::factory()->create(['name' => 'Owner Alpha', 'email_verified_at' => now()]);
        $eligibleStaffA = User::factory()->create(['name' => 'Eligible Alpha Staff', 'email_verified_at' => now()]);
        $rivalStaffB = User::factory()->create(['name' => 'Rival Beta Staff', 'email_verified_at' => now()]);
        $student = User::factory()->create(['name' => 'Campus Student', 'email_verified_at' => now()]);

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha'], $admin, $ownerA);
        $vendors->assignUser($vendorA, $eligibleStaffA, VendorUserRole::Staff, $ownerA);

        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta'], $admin);
        $vendors->assignUser($vendorB, $rivalStaffB, VendorUserRole::Staff, $admin);

        $counterA = Counter::create([
            'name' => 'Alpha Stall',
            'slug' => 'alpha-stall',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::UniversityOwned,
        ]);
        $counterA = $vendors->assignCounterToVendor($counterA, $vendorA);

        // Vendor A Owner visits counter users index: sees eligible Vendor A staff, never Rival B or Student
        $this->actingAs($ownerA)
            ->get(route('counter.users.index', $counterA))
            ->assertOk()
            ->assertSee('Eligible Alpha Staff')
            ->assertDontSee('Rival Beta Staff')
            ->assertDontSee('Campus Student');

        // Direct POST attempting to attach rival Vendor B user or outsider student fails validation
        $this->actingAs($ownerA)
            ->post(route('counter.users.store', $counterA), [
                'user_id' => $rivalStaffB->id,
                'role' => 'staff',
            ])
            ->assertSessionHasErrors('user_id');

        $this->actingAs($ownerA)
            ->post(route('counter.users.store', $counterA), [
                'user_id' => $student->id,
                'role' => 'staff',
            ])
            ->assertSessionHasErrors('user_id');

        // Promoting Vendor Staff directly to counter admin is rejected
        $this->actingAs($ownerA)
            ->post(route('counter.users.store', $counterA), [
                'user_id' => $eligibleStaffA->id,
                'role' => 'admin',
            ])
            ->assertSessionHasErrors('role');

        // Attaching eligible Vendor A staff as counter staff succeeds
        $this->actingAs($ownerA)
            ->post(route('counter.users.store', $counterA), [
                'user_id' => $eligibleStaffA->id,
                'role' => 'staff',
            ])
            ->assertRedirect();

        $this->assertTrue($eligibleStaffA->hasCounterAccess($counterA));

        // Manipulated route user ID not belonging to counter returns 404
        $this->actingAs($ownerA)
            ->delete(route('counter.users.destroy', [$counterA, $rivalStaffB]))
            ->assertNotFound();

        // Even if a stale counter_users row were manually inserted for rival B user, middleware/access rejects them (403)
        $counterA->users()->attach($rivalStaffB->id, ['role' => 'admin']);
        $this->assertFalse($rivalStaffB->hasCounterAccess($counterA));
        $this->assertFalse($rivalStaffB->isCounterAdmin($counterA));
        $this->actingAs($rivalStaffB)
            ->get(route('counter.dashboard', $counterA))
            ->assertForbidden();
    }
}
