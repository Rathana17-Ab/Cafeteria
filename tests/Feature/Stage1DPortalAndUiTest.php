<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\RentCycle;
use App\Enums\UniversityRole;
use App\Enums\VendorStatus;
use App\Enums\VendorUserRole;
use App\Models\BusinessAgreement;
use App\Models\Counter;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AgreementService;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage1DPortalAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_redirects_roles_to_their_appropriate_workspace(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $vendorOwner = User::factory()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);

        $vendor = app(VendorService::class)->createVendor([
            'name' => 'Red Lotus Kitchen',
            'contact_name' => 'Chenda',
        ], $superAdmin, $vendorOwner);

        $this->actingAs($superAdmin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($uniManager)->get(route('dashboard'))->assertRedirect(route('admin.vendors.index'));
        $this->actingAs($vendorOwner)->get(route('dashboard'))->assertRedirect(route('vendor.dashboard', $vendor));
        $this->actingAs($student)->get(route('dashboard'))->assertRedirect(route('menu.index'));
    }

    public function test_university_manager_and_super_admin_vendor_and_agreement_workflows(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $uniManager = User::factory()->universityManager()->create(['email_verified_at' => now()]);
        $ownerCandidate = User::factory()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);

        // University Manager can open vendor directory and register a vendor with an initial owner
        $this->actingAs($uniManager)->get(route('admin.vendors.index'))->assertOk();
        $this->actingAs($uniManager)->get(route('admin.vendors.create'))->assertOk();

        $this->actingAs($uniManager)->post(route('admin.vendors.store'), [
            'name' => 'Khemarak Eats',
            'contact_name' => 'Bora Tep',
            'contact_email' => 'bora@khemarak.test',
            'status' => VendorStatus::Active->value,
            'owner_user_id' => $ownerCandidate->id,
        ])->assertRedirect();

        $vendor = Vendor::where('name', 'Khemarak Eats')->firstOrFail();
        $this->assertTrue($ownerCandidate->fresh()->isVendorOwner($vendor));

        $this->actingAs($uniManager)->get(route('admin.vendors.show', $vendor))->assertOk()->assertSee('Khemarak Eats');
        $this->actingAs($uniManager)->get(route('admin.vendors.edit', $vendor))->assertOk();
        $this->actingAs($uniManager)->get(route('admin.agreements.index'))->assertOk();

        // Vendor Owner & Student cannot access admin vendor console
        $this->actingAs($ownerCandidate)->get(route('admin.vendors.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.vendors.index'))->assertForbidden();

        // Super Admin creates a vendor-operated counter & verifies counter pages show ownership
        $this->actingAs($superAdmin)->post(route('admin.counters.store'), [
            'name' => 'Khemarak Grill',
            'slug' => 'khemarak-grill',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::VendorOperated->value,
            'vendor_id' => $vendor->id,
            'location' => 'Food Court North',
        ])->assertRedirect(route('admin.counters.index'));

        $counter = Counter::where('slug', 'khemarak-grill')->firstOrFail();
        $this->assertSame(CounterOwnershipType::VendorOperated, $counter->ownership_type);
        $this->assertSame($vendor->id, $counter->vendor_id);

        $this->actingAs($superAdmin)
            ->get(route('admin.counters.index', ['ownership' => 'vendor_operated']))
            ->assertOk()
            ->assertSee('Khemarak Grill')
            ->assertSee('Khemarak Eats');

        $this->actingAs($superAdmin)
            ->get(route('admin.counters.show', $counter))
            ->assertOk()
            ->assertSee('Vendor Operated')
            ->assertSee('Khemarak Eats');

        // University Manager drafts, edits, and submits an agreement, but CANNOT approve or terminate it
        $this->actingAs($uniManager)->get(route('admin.agreements.create'))->assertOk();
        $this->actingAs($uniManager)->post(route('admin.agreements.store'), [
            'counter_id' => $counter->id,
            'vendor_id' => $vendor->id,
            'title' => 'Semester 1 Concession',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'fixed_rent_amount' => 25000,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Percentage->value,
            'commission_rate_bps' => 700,
            'commission_fixed_amount' => 0,
        ])->assertRedirect();

        $agreement = BusinessAgreement::firstOrFail();
        $this->assertSame(AgreementStatus::Draft, $agreement->status);

        $this->actingAs($uniManager)->put(route('admin.agreements.update', $agreement), [
            'title' => 'Semester 1 Concession Revised',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'fixed_rent_amount' => 30000,
            'rent_cycle' => RentCycle::Monthly->value,
            'commission_type' => CommissionType::Percentage->value,
            'commission_rate_bps' => 750,
            'commission_fixed_amount' => 0,
        ])->assertRedirect(route('admin.agreements.show', $agreement));

        $this->actingAs($uniManager)->post(route('admin.agreements.submit', $agreement))->assertRedirect();
        $this->assertSame(AgreementStatus::PendingApproval, $agreement->fresh()->status);

        $this->actingAs($uniManager)->post(route('admin.agreements.approve', $agreement))->assertForbidden();

        // Super Admin approves and activates, then verifies audit timeline on show page
        $this->actingAs($superAdmin)->post(route('admin.agreements.approve', $agreement))->assertRedirect();
        $this->assertSame(AgreementStatus::Active, $agreement->fresh()->status);

        $this->actingAs($superAdmin)
            ->get(route('admin.agreements.show', $agreement))
            ->assertOk()
            ->assertSee($agreement->agreement_code)
            ->assertSee('approved activated');

        // Super Admin assigns UniversityRole on user show page; University Manager cannot
        $this->actingAs($uniManager)->post(route('admin.users.university-role', $student), [
            'university_role' => UniversityRole::UniversityStaff->value,
        ])->assertForbidden();

        $this->actingAs($superAdmin)->post(route('admin.users.university-role', $student), [
            'university_role' => UniversityRole::UniversityStaff->value,
        ])->assertRedirect();
        $this->assertSame(UniversityRole::UniversityStaff, $student->fresh()->university_role);
    }

    public function test_vendor_portal_renders_cleanly_and_enforces_cross_vendor_and_role_isolation(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);

        $superAdmin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $ownerA = User::factory()->create(['email_verified_at' => now()]);
        $staffA = User::factory()->create(['email_verified_at' => now()]);
        $recruitA = User::factory()->create(['name' => 'Recruit Alpha', 'email_verified_at' => now()]);
        $ownerB = User::factory()->create(['email_verified_at' => now()]);

        $vendorA = $vendors->createVendor(['name' => 'Vendor Alpha', 'contact_name' => 'Alpha Owner'], $superAdmin, $ownerA);
        $vendors->assignUser($vendorA, $staffA, VendorUserRole::Staff, $ownerA);

        $vendorB = $vendors->createVendor(['name' => 'Vendor Beta', 'contact_name' => 'Beta Owner'], $superAdmin, $ownerB);

        $counterA = Counter::create(['name' => 'Alpha Corner', 'slug' => 'alpha-corner', 'status' => 'active']);
        $counterB = Counter::create(['name' => 'Beta Corner', 'slug' => 'beta-corner', 'status' => 'active']);
        $counterA = $vendors->assignCounterToVendor($counterA, $vendorA);
        $counterB = $vendors->assignCounterToVendor($counterB, $vendorB);
        $vendors->assignUserToCounter($counterA, $staffA);

        $agreementA = $agreements->createDraft($counterA, $vendorA, [
            'title' => 'Alpha Lease',
            'effective_from' => now()->subDays(5)->toDateString(),
            'fixed_rent_amount' => 20000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Percentage,
            'commission_rate_bps' => 500,
        ], $superAdmin);
        $agreementA = $agreements->approveAndActivate($agreementA, $superAdmin);

        $agreementB = $agreements->createDraft($counterB, $vendorB, [
            'title' => 'Beta Confidential Lease',
            'effective_from' => now()->subDays(5)->toDateString(),
            'fixed_rent_amount' => 55000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::None,
        ], $superAdmin);
        $agreementB = $agreements->approveAndActivate($agreementB, $superAdmin);

        $customer = User::factory()->create();
        Order::create([
            'user_id' => $customer->id,
            'counter_id' => $counterA->id,
            'total_amount' => 1500,
            'status' => 'completed',
        ]);
        Order::create([
            'user_id' => $customer->id,
            'counter_id' => $counterB->id,
            'total_amount' => 9900,
            'status' => 'completed',
        ]);

        // Vendor A Owner sees own sales & agreements ONLY (never Vendor B's $99.00 or Beta Confidential Lease)
        $this->actingAs($ownerA)
            ->get(route('vendor.dashboard', $vendorA))
            ->assertOk()
            ->assertSee('Vendor Alpha')
            ->assertSee('$15.00')
            ->assertDontSee('$99.00')
            ->assertDontSee('Beta Confidential Lease');

        $this->actingAs($ownerA)
            ->get(route('vendor.agreements.index', $vendorA))
            ->assertOk()
            ->assertSee($agreementA->agreement_code)
            ->assertDontSee($agreementB->agreement_code);

        $this->actingAs($ownerA)
            ->get(route('vendor.agreements.show', [$vendorA, $agreementA]))
            ->assertOk()
            ->assertSee('Alpha Lease');

        // Manipulating agreement ID in URL across vendors returns 404
        $this->actingAs($ownerA)
            ->get(route('vendor.agreements.show', [$vendorA, $agreementB]))
            ->assertNotFound();

        // Accessing rival vendor's portal returns 403
        $this->actingAs($ownerA)->get(route('vendor.dashboard', $vendorB))->assertForbidden();
        $this->actingAs($ownerB)->get(route('vendor.agreements.index', $vendorA))->assertForbidden();

        // Vendor Staff sees assigned counter portal link on Vendor dashboard, but 403 on agreements & team pages
        $this->actingAs($staffA)
            ->get(route('vendor.dashboard', $vendorA))
            ->assertOk()
            ->assertSee('Alpha Corner')
            ->assertDontSee('$15.00');
        $this->actingAs($staffA)->get(route('vendor.agreements.index', $vendorA))->assertForbidden();
        $this->actingAs($staffA)->get(route('vendor.users.index', $vendorA))->assertForbidden();

        // Vendor A Owner can recruit an unassigned user and grant counter access on own counter, never Vendor B
        $this->actingAs($ownerA)->get(route('vendor.users.index', $vendorA))->assertOk();
        $this->actingAs($ownerA)->post(route('vendor.users.store', $vendorA), [
            'user_id' => $recruitA->id,
            'role' => VendorUserRole::Staff->value,
            'counter_id' => $counterA->id,
        ])->assertRedirect();

        $this->assertTrue($recruitA->fresh()->hasVendorAccess($vendorA));
        $this->assertTrue($recruitA->fresh()->hasCounterAccess($counterA));

        $this->actingAs($ownerA)->post(route('vendor.users.store', $vendorA), [
            'user_id' => $ownerB->id,
            'role' => VendorUserRole::Staff->value,
        ])->assertSessionHasErrors('user_id');

        $this->actingAs($ownerA)->delete(route('vendor.users.destroy', [$vendorA, $recruitA]))->assertRedirect();
        $this->assertFalse($recruitA->fresh()->hasVendorAccess($vendorA));
        $this->assertFalse($recruitA->fresh()->hasCounterAccess($counterA));
    }
}
