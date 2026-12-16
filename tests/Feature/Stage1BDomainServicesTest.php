<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\CounterRole;
use App\Enums\RentCycle;
use App\Enums\VendorStatus;
use App\Enums\VendorUserRole;
use App\Models\Announcement;
use App\Models\BusinessAgreement;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Notifications\AnnouncementPublishedNotification;
use App\Services\AgreementService;
use App\Services\NotificationDispatcher;
use App\Services\OrderService;
use App\Services\VendorService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Stage1BDomainServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_service_manages_memberships_isolates_tenants_and_prevents_removing_last_owner(): void
    {
        $vendors = app(VendorService::class);
        $admin = User::factory()->superAdmin()->create();
        $owner1 = User::factory()->create();
        $owner2 = User::factory()->create();
        $staff = User::factory()->create();
        $rivalOwner = User::factory()->create();

        $vendorA = $vendors->createVendor([
            'name' => 'Golden Bowl Catering',
            'contact_name' => 'Sophea Seng',
            'contact_email' => 'sophea@goldenbowl.test',
        ], $admin, $owner1);

        $vendorB = $vendors->createVendor([
            'name' => 'Lotus Grill Co',
            'contact_name' => 'Dara Chan',
        ], $admin, $rivalOwner);

        $this->assertTrue($owner1->isVendorOwner($vendorA));

        $counter = Counter::create([
            'name' => 'East Wing Stall',
            'slug' => 'east-wing-stall',
            'status' => 'active',
        ]);
        $legacyUniStaff = User::factory()->create();
        $counter->users()->attach($legacyUniStaff->id, ['role' => 'staff']);

        // Assigning to Vendor A switches ownership and clears non-vendor legacy counter_users.
        $counter = $vendors->assignCounterToVendor($counter, $vendorA);
        $this->assertSame(CounterOwnershipType::VendorOperated, $counter->ownership_type);
        $this->assertSame($vendorA->id, $counter->vendor_id);
        $this->assertFalse($counter->users()->where('users.id', $legacyUniStaff->id)->exists());

        // Rival vendor user cannot join Vendor A while active elsewhere or be assigned to Vendor A's counter.
        $rejectedCrossVendor = false;
        try {
            $vendors->assignUser($vendorA, $rivalOwner, VendorUserRole::Staff, $owner1);
        } catch (DomainException) {
            $rejectedCrossVendor = true;
        }
        $this->assertTrue($rejectedCrossVendor);

        $rejectedRivalCounterAssign = false;
        try {
            $vendors->assignUserToCounter($counter, $rivalOwner, CounterRole::Staff);
        } catch (DomainException) {
            $rejectedRivalCounterAssign = true;
        }
        $this->assertTrue($rejectedRivalCounterAssign);

        // Attach staff to Vendor A and assign them to Vendor A's counter.
        $vendors->assignUser($vendorA, $staff, VendorUserRole::Staff, $owner1);
        $vendors->assignUserToCounter($counter, $staff, CounterRole::Staff);
        $this->assertTrue($staff->hasCounterAccess($counter));

        // Removing user from vendor atomically removes their counter_users access on vendor counters.
        $vendors->removeUser($vendorA, $staff);
        $this->assertFalse($staff->hasVendorAccess($vendorA));
        $this->assertFalse($counter->users()->where('users.id', $staff->id)->exists());

        // Last active owner cannot be demoted or removed until a second owner exists.
        $demoteBlocked = false;
        try {
            $vendors->assignUser($vendorA, $owner1, VendorUserRole::Manager, $admin);
        } catch (DomainException) {
            $demoteBlocked = true;
        }
        $this->assertTrue($demoteBlocked);

        $vendors->assignUser($vendorA, $owner2, VendorUserRole::Owner, $admin);
        $vendors->removeUser($vendorA, $owner1);
        $this->assertFalse($owner1->hasVendorAccess($vendorA));
        $this->assertTrue($owner2->isVendorOwner($vendorA));

        // Inactive vendor cannot take over a counter.
        $vendors->updateVendor($vendorB, ['status' => VendorStatus::Suspended]);
        $this->expectException(DomainException::class);
        $vendors->assignCounterToVendor($counter, $vendorB);
    }

    public function test_agreement_service_handles_lifecycle_supersession_expiration_logs_and_calculations(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);

        $admin = User::factory()->superAdmin()->create();
        $vendor = $vendors->createVendor([
            'name' => 'Mekong Bento',
            'contact_name' => 'Vanna Keo',
        ], $admin);

        $counter = Counter::create([
            'name' => 'Mekong Counter',
            'slug' => 'mekong-counter',
            'status' => 'active',
        ]);
        $vendors->assignCounterToVendor($counter, $vendor);

        $year = now()->format('Y');

        $draft = $agreements->createDraft($counter, $vendor, [
            'title' => 'Initial Concession 2026',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'fixed_rent_amount' => 30000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Hybrid,
            'commission_rate_bps' => 500, // 5.00%
            'commission_fixed_amount' => 25,
        ], $admin, '127.0.0.1');

        $this->assertSame("AGR-{$year}-0001", $draft->agreement_code);
        $this->assertSame(AgreementStatus::Draft, $draft->status);

        $draft = $agreements->updateDraft($draft, ['fixed_rent_amount' => 35000], $admin);
        $this->assertSame('35000.00', (string) $draft->fixed_rent_amount);

        $pending = $agreements->submitForApproval($draft, $admin, 'Submitted for review');
        $this->assertSame(AgreementStatus::PendingApproval, $pending->status);

        // Editing non-draft agreements is prohibited.
        $editBlocked = false;
        try {
            $agreements->updateDraft($pending, ['fixed_rent_amount' => 100], $admin);
        } catch (DomainException) {
            $editBlocked = true;
        }
        $this->assertTrue($editBlocked);

        $active = $agreements->approveAndActivate($pending, $admin, 'Approved by committee');
        $this->assertSame(AgreementStatus::Active, $active->status);
        $this->assertSame($admin->id, $active->approved_by);

        // Counter cannot be converted to university-owned while active agreement exists.
        $convertBlocked = false;
        try {
            $vendors->convertCounterToUniversityOwned($counter);
        } catch (DomainException) {
            $convertBlocked = true;
        }
        $this->assertTrue($convertBlocked);

        // Overlapping renewal activated immediately atomically supersedes prior active agreement.
        $renewal = $agreements->renew($active, [
            'effective_from' => '2026-07-01',
            'effective_to' => '2026-12-31',
            'fixed_rent_amount' => 40000,
        ], $admin, activateImmediately: true);

        $this->assertSame("AGR-{$year}-0002", $renewal->agreement_code);
        $this->assertSame(AgreementStatus::Active, $renewal->status);

        $active->refresh();
        $this->assertSame(AgreementStatus::Terminated, $active->status);
        $this->assertSame($renewal->id, $active->superseded_by_id);

        // Calculation helper verifies minor-unit obligations accurately.
        $calc = $agreements->calculateObligation($renewal, netSalesCents: 100000, completedOrdersCount: 40);
        // Fixed rent = 40000 ($400.00); 5% of 100000 = 5000 ($50.00); 40 * 25 = 1000 ($10.00)
        $this->assertSame([
            'fixed_rent_cents' => 40000,
            'percentage_commission_cents' => 5000,
            'fixed_commission_cents' => 1000,
            'total_commission_cents' => 6000,
            'total_university_obligation_cents' => 46000,
        ], $calc);

        // Expiration sweep expires agreements past effective_to and writes audit logs.
        $expiredCount = $agreements->expireOverdueAgreements(CarbonImmutable::parse('2027-01-05'));
        $this->assertSame(1, $expiredCount);
        $this->assertSame(AgreementStatus::Expired, $renewal->fresh()->status);

        $this->assertSame(
            ['created', 'updated', 'submitted', 'approved_activated', 'superseded'],
            DB::table('business_agreement_logs')
                ->where('business_agreement_id', $active->id)
                ->orderBy('id')
                ->pluck('action')
                ->all(),
        );

        // Once expired/terminated, counter can safely convert back to university-owned.
        $converted = $vendors->convertCounterToUniversityOwned($counter);
        $this->assertSame(CounterOwnershipType::UniversityOwned, $converted->ownership_type);
        $this->assertNull($converted->vendor_id);
    }

    public function test_order_service_stamps_ownership_and_stall_owner_announcements_reach_vendor_users(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);

        $admin = User::factory()->superAdmin()->create();
        $vendorOwner = User::factory()->create(['email_verified_at' => now()]);
        $inactiveVendorUser = User::factory()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $student->id, 'balance' => 50000]);

        $vendor = $vendors->createVendor([
            'name' => 'Bayon Smoothies',
            'contact_name' => 'Rithy Meas',
        ], $admin, $vendorOwner);
        $vendors->assignUser($vendor, $inactiveVendorUser, VendorUserRole::Staff, $admin, isActive: false);

        $counter = Counter::create([
            'name' => 'Bayon Smoothie Bar',
            'slug' => 'bayon-smoothie-bar',
            'status' => 'active',
        ]);
        $vendors->assignCounterToVendor($counter, $vendor);

        $agreement = $agreements->createDraft($counter, $vendor, [
            'title' => 'Bayon Annual',
            'effective_from' => now()->subDays(10)->toDateString(),
            'effective_to' => now()->addMonths(3)->toDateString(),
            'fixed_rent_amount' => 15000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Percentage,
            'commission_rate_bps' => 800,
        ], $admin);
        $agreements->approveAndActivate($agreement, $admin);

        $category = Category::create(['name' => 'Beverages', 'slug' => 'beverages']);
        $smoothie = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Mango Smoothie',
            'price' => 1200,
            'is_available' => true,
        ]);

        // OrderService::place explicitly resolves and snapshots vendor ownership + active agreement.
        $order = app(OrderService::class)->place($student, [$smoothie->id => 2]);
        $this->assertSame(CounterOwnershipType::VendorOperated, $order->ownership_type);
        $this->assertSame($vendor->id, $order->vendor_id);
        $this->assertSame($agreement->id, $order->business_agreement_id);

        // Active vendor owner receives stall_owners announcements without needing a counter_users row.
        $announcement = Announcement::create([
            'title' => 'Utility Maintenance Notice',
            'body' => 'Scheduled water shutoff Sunday 6 AM - 8 AM.',
            'category' => 'maintenance',
            'audience' => Announcement::AUDIENCE_STALL_OWNERS,
            'is_published' => true,
            'published_at' => now()->subMinute(),
            'created_by' => $admin->id,
        ]);

        $this->assertTrue(Announcement::query()->forUser($vendorOwner)->whereKey($announcement->id)->exists());
        $this->assertFalse(Announcement::query()->forUser($student)->whereKey($announcement->id)->exists());
        $this->assertFalse(Announcement::query()->forUser($inactiveVendorUser)->whereKey($announcement->id)->exists());

        $sent = app(NotificationDispatcher::class)->notifyAnnouncement($announcement);
        $this->assertSame(1, $sent);
        $this->assertTrue($vendorOwner->notifications()->where('type', AnnouncementPublishedNotification::class)->exists());
        $this->assertFalse($student->notifications()->where('type', AnnouncementPublishedNotification::class)->exists());
        $this->assertFalse($inactiveVendorUser->notifications()->where('type', AnnouncementPublishedNotification::class)->exists());
    }
}
