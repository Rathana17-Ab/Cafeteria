<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\OrderStatus;
use App\Enums\RentCycle;
use App\Enums\UniversityRole;
use App\Enums\VendorStatus;
use App\Enums\VendorUserRole;
use App\Models\BusinessAgreement;
use App\Models\BusinessAgreementLog;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Services\OrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Stage1AOwnershipFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_counters_default_to_university_owned_and_vendor_counters_require_vendor(): void
    {
        $uniCounter = Counter::create([
            'name' => 'University Grill',
            'slug' => 'university-grill',
            'status' => 'active',
        ])->fresh();

        $this->assertSame(CounterOwnershipType::UniversityOwned, $uniCounter->ownership_type);
        $this->assertTrue($uniCounter->isUniversityOwned());
        $this->assertFalse($uniCounter->isVendorOperated());
        $this->assertNull($uniCounter->vendor_id);

        $this->expectException(DomainException::class);
        Counter::create([
            'name' => 'Orphan Vendor Stall',
            'slug' => 'orphan-vendor-stall',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::VendorOperated,
        ]);
    }

    public function test_vendor_users_and_university_roles_resolve_cleanly_without_breaking_counter_access(): void
    {
        $vendor = Vendor::factory()->create(['status' => VendorStatus::Active]);
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $uniManager = User::factory()->universityManager()->create();

        $vendor->users()->attach($owner->id, ['role' => VendorUserRole::Owner->value, 'is_active' => true]);
        $vendor->users()->attach($manager->id, ['role' => VendorUserRole::Manager->value, 'is_active' => true]);

        $this->assertTrue($owner->isVendorOwner($vendor));
        $this->assertFalse($owner->isVendorManager($vendor));
        $this->assertTrue($manager->isVendorManager($vendor));
        $this->assertTrue($owner->hasVendorAccess($vendor));
        $this->assertTrue($uniManager->isUniversityManager());
        $this->assertSame(UniversityRole::UniversityManager, $uniManager->university_role);
        $this->assertFalse($uniManager->isSuperAdmin());

        $vendorCounter = Counter::create([
            'name' => 'Vendor Ramen',
            'slug' => 'vendor-ramen',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendor->id,
        ]);

        // Active Vendor Owner automatically receives counter-admin access for their own vendor's counters,
        // while an unassigned vendor staff member still requires explicit counter assignment.
        $this->assertTrue($owner->hasCounterAccess($vendorCounter));
        $this->assertTrue($owner->isCounterAdmin($vendorCounter));

        $vendorStaff = User::factory()->create();
        $vendor->users()->attach($vendorStaff->id, ['role' => VendorUserRole::Staff->value, 'is_active' => true]);
        $this->assertFalse($vendorStaff->hasCounterAccess($vendorCounter));

        $vendorCounter->users()->attach($vendorStaff->id, ['role' => 'staff']);
        $this->assertTrue($vendorStaff->hasCounterAccess($vendorCounter));
        $this->assertFalse($vendorStaff->isCounterAdmin($vendorCounter));
    }

    public function test_business_agreements_prevent_overlapping_active_windows_and_keep_immutable_logs(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $vendor = Vendor::factory()->create();
        $counter = Counter::create([
            'name' => 'Boba Bar',
            'slug' => 'boba-bar',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendor->id,
        ]);

        $active = BusinessAgreement::create([
            'counter_id' => $counter->id,
            'vendor_id' => $vendor->id,
            'title' => '2026 Concession Contract',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'fixed_rent_amount' => 35000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Hybrid,
            'commission_rate_bps' => 750,
            'commission_fixed_amount' => 25,
            'status' => AgreementStatus::Active,
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $this->assertSame('$350.00', $active->formatted_fixed_rent);
        $this->assertSame('$0.25', $active->formatted_commission_fixed);
        $this->assertSame('7.50%', $active->commissionPercentLabel());

        // Non-overlapping future agreement is permitted.
        $future = BusinessAgreement::create([
            'counter_id' => $counter->id,
            'vendor_id' => $vendor->id,
            'title' => '2027 Renewal Contract',
            'effective_from' => '2027-01-01',
            'effective_to' => '2027-12-31',
            'fixed_rent_amount' => 40000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Percentage,
            'commission_rate_bps' => 800,
            'status' => AgreementStatus::Active,
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        $this->assertNotNull($future->id);

        // Audit log is append-only / immutable.
        $log = BusinessAgreementLog::create([
            'business_agreement_id' => $active->id,
            'actor_id' => $admin->id,
            'action' => 'activated',
            'previous_status' => AgreementStatus::Draft->value,
            'new_status' => AgreementStatus::Active->value,
            'notes' => 'Signed and activated',
        ]);

        $caughtLogImmutability = false;
        try {
            $log->update(['notes' => 'Tampered']);
        } catch (LogicException) {
            $caughtLogImmutability = true;
        }
        $this->assertTrue($caughtLogImmutability);

        // Overlapping active agreement for the same counter must be rejected.
        $this->expectException(DomainException::class);
        BusinessAgreement::create([
            'counter_id' => $counter->id,
            'vendor_id' => $vendor->id,
            'title' => 'Conflicting Contract',
            'effective_from' => '2026-06-01',
            'effective_to' => '2026-09-30',
            'fixed_rent_amount' => 20000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::None,
            'status' => AgreementStatus::Active,
        ]);
    }

    public function test_multi_counter_checkout_snapshots_each_counters_ownership_immutably(): void
    {
        $student = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $student->id, 'balance' => 50000]);

        $vendorA = Vendor::factory()->create(['name' => 'Vendor Alpha']);
        $vendorB = Vendor::factory()->create(['name' => 'Vendor Beta']);

        $uniCounter = Counter::create([
            'name' => 'Uni Kitchen',
            'slug' => 'uni-kitchen',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::UniversityOwned,
        ]);

        $vendorCounter = Counter::create([
            'name' => 'Alpha Noodles',
            'slug' => 'alpha-noodles',
            'status' => 'active',
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendorA->id,
        ]);

        $agreement = BusinessAgreement::create([
            'counter_id' => $vendorCounter->id,
            'vendor_id' => $vendorA->id,
            'title' => 'Alpha 2026 Concession',
            'effective_from' => now()->subMonth()->toDateString(),
            'effective_to' => now()->addMonths(6)->toDateString(),
            'fixed_rent_amount' => 25000,
            'rent_cycle' => RentCycle::Monthly,
            'commission_type' => CommissionType::Percentage,
            'commission_rate_bps' => 1000,
            'status' => AgreementStatus::Active,
            'approved_at' => now(),
        ]);

        $category = Category::create(['name' => 'Mains', 'slug' => 'mains']);
        $uniDish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $uniCounter->id,
            'name' => 'Uni Fried Rice',
            'price' => 1000,
            'is_available' => true,
        ]);
        $vendorDish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $vendorCounter->id,
            'name' => 'Alpha Ramen',
            'price' => 1500,
            'is_available' => true,
        ]);

        $orders = app(OrderService::class)->placeSplitByCounter(
            $student,
            [$uniDish->id => 1, $vendorDish->id => 1],
        );

        $this->assertCount(2, $orders);

        $uniOrder = $orders->firstWhere('counter_id', $uniCounter->id);
        $vendorOrder = $orders->firstWhere('counter_id', $vendorCounter->id);

        $this->assertNotNull($uniOrder);
        $this->assertNotNull($vendorOrder);

        $this->assertSame(CounterOwnershipType::UniversityOwned, $uniOrder->ownership_type);
        $this->assertNull($uniOrder->vendor_id);
        $this->assertNull($uniOrder->business_agreement_id);

        $this->assertSame(CounterOwnershipType::VendorOperated, $vendorOrder->ownership_type);
        $this->assertSame($vendorA->id, $vendorOrder->vendor_id);
        $this->assertSame($agreement->id, $vendorOrder->business_agreement_id);

        // Mutating counter ownership and terminating agreement later must NOT alter historical order snapshots.
        $agreement->update(['status' => AgreementStatus::Terminated, 'terminated_at' => now()]);
        $vendorCounter->update([
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendorB->id,
        ]);
        $uniCounter->update([
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendorB->id,
        ]);

        // Status transitions on historical orders continue working normally.
        $this->assertTrue(app(OrderService::class)->transition($vendorOrder->fresh(), OrderStatus::Completed));

        $vendorOrder->refresh();
        $uniOrder->refresh();

        $this->assertSame(CounterOwnershipType::VendorOperated, $vendorOrder->ownership_type);
        $this->assertSame($vendorA->id, $vendorOrder->vendor_id);
        $this->assertSame($agreement->id, $vendorOrder->business_agreement_id);
        $this->assertSame(CounterOwnershipType::UniversityOwned, $uniOrder->ownership_type);
        $this->assertNull($uniOrder->vendor_id);

        // Direct mutation of historical ownership snapshot fields is forbidden.
        $this->expectException(LogicException::class);
        $vendorOrder->update(['vendor_id' => $vendorB->id]);
    }
}
