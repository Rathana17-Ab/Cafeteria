<?php

namespace Tests\Feature;

use App\Enums\CashierSessionStatus;
use App\Enums\CashMovementType;
use App\Enums\OrderStatus;
use App\Enums\VendorUserRole;
use App\Models\CashierSession;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CashierSessionService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\VendorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Phase2CashierOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_session_formula_separates_cash_from_khqr_and_wallet_and_handles_multiple_daily_shifts(): void
    {
        $admin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $vendorOwner = User::factory()->create(['email_verified_at' => now()]);
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $student = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $student->id, 'balance' => 50000]);

        $vendors = app(VendorService::class);
        $vendor = $vendors->createVendor(['name' => 'Kampuchea Noodles', 'contact_name' => 'Sopha'], $admin, $vendorOwner);
        $vendors->assignUser($vendor, $staff, VendorUserRole::Staff, $vendorOwner);

        $counter = Counter::create(['name' => 'Noodle Express', 'slug' => 'noodle-express', 'status' => 'active']);
        $counter = $vendors->assignCounterToVendor($counter, $vendor);
        $vendors->assignUserToCounter($counter, $staff);

        $category = Category::create(['name' => 'Noodles', 'slug' => 'noodles']);
        $dishA = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Beef Pho',
            'price' => 1500, // $15.00
            'is_available' => true,
        ]);
        $dishB = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Iced Tea',
            'price' => 400, // $4.00
            'is_available' => true,
        ]);

        // 1. Staff opens Shift 1 with $50.00 (5000 cents)
        $this->actingAs($staff)
            ->post(route('counter.cash-sessions.store', $counter), [
                'shift_label' => 'Morning Shift',
                'opening_cash' => 5000,
                'opening_notes' => 'Drawer counted with supervisor',
            ])
            ->assertRedirect(route('counter.cash-sessions.index', $counter));

        $session1 = CashierSession::firstOrFail();
        $this->assertSame(CashierSessionStatus::Open, $session1->status);
        $this->assertSame($vendor->id, $session1->vendor_id);
        $this->assertSame(5000, (int) round((float) $session1->expected_cash));

        // Cannot open a second concurrent session while Shift 1 is open
        $this->actingAs($staff)
            ->post(route('counter.cash-sessions.store', $counter), [
                'shift_label' => 'Duplicate Shift',
                'opening_cash' => 1000,
            ])
            ->assertSessionHas('error');
        $this->assertSame(1, CashierSession::count());

        // 2. Place orders via all 3 payment methods
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);

        $walletOrder = $orders->place($student, [$dishA->id => 1], null, 'asap', ['payment_method' => 'campus_wallet']); // $15.00 wallet
        $khqrOrder = $orders->place($student, [$dishA->id => 1], null, 'asap', ['payment_method' => 'khqr_demo']); // $15.00 KHQR
        $khqrPayment = Payment::findOrFail($khqrOrder->payment_id);
        $payments->markKhqrPaid($khqrPayment, 'SIM-TX-12345', 'Student Bakong', $admin);

        $cashOrder1 = $orders->place($student, [$dishA->id => 1], null, 'asap', ['payment_method' => 'counter_cash']); // $15.00 cash
        $cashOrder2 = $orders->place($student, [$dishB->id => 2], null, 'asap', ['payment_method' => 'counter_cash']); // $8.00 cash

        // Confirm cash for both cash orders (and double-confirm first to prove idempotency)
        $this->actingAs($staff)->post(route('counter.orders.confirm-cash', [$counter, $cashOrder1]))->assertRedirect();
        $this->actingAs($staff)->post(route('counter.orders.confirm-cash', [$counter, $cashOrder1]))->assertRedirect();
        $this->actingAs($staff)->post(route('counter.orders.confirm-cash', [$counter, $cashOrder2]))->assertRedirect();

        $session1->refresh();
        // Cash sales must equal 1500 + 800 = 2300 ONLY (wallet & KHQR excluded!)
        $this->assertSame(2300, (int) round((float) $session1->cash_sales));

        // Paid-in +1000 ($10.00), Paid-out -400 ($4.00)
        $this->actingAs($staff)->post(route('counter.cash-sessions.movements.store', [$counter, $session1]), [
            'type' => CashMovementType::PaidIn->value,
            'amount' => 1000,
            'reason' => 'Small change float added',
        ])->assertRedirect();

        $this->actingAs($staff)->post(route('counter.cash-sessions.movements.store', [$counter, $session1]), [
            'type' => CashMovementType::PaidOut->value,
            'amount' => 400,
            'reason' => 'Ice bag purchase petty cash',
        ])->assertRedirect();

        // Refund cannot target wallet or KHQR orders
        $this->actingAs($staff)->post(route('counter.cash-sessions.movements.store', [$counter, $session1]), [
            'type' => CashMovementType::Refund->value,
            'amount' => 500,
            'order_id' => $khqrOrder->id,
            'reason' => 'Invalid KHQR cash refund',
        ])->assertSessionHasErrors('order_id');

        $this->actingAs($staff)->post(route('counter.cash-sessions.movements.store', [$counter, $session1]), [
            'type' => CashMovementType::Refund->value,
            'amount' => 500,
            'order_id' => $walletOrder->id,
            'reason' => 'Invalid wallet cash refund',
        ])->assertSessionHasErrors('order_id');

        // Cancelling cash-paid order $cashOrder2 ($8.00) records a $8.00 Cash Refund automatically
        $this->assertTrue($orders->transition($cashOrder2->fresh(), OrderStatus::Cancelled));

        $session1->refresh();
        // Expected Cash = 5000 (Opening) + 2300 (Sales) + 1000 (Paid-In) - 800 (Refund) - 400 (Paid-Out) = 7100
        $this->assertSame(800, (int) round((float) $session1->cash_refunds));
        $this->assertSame(1000, (int) round((float) $session1->cash_paid_in));
        $this->assertSame(400, (int) round((float) $session1->cash_paid_out));
        $this->assertSame(7100, (int) round((float) $session1->expected_cash));

        // 3. Closing with discrepancy without explanation fails
        $this->actingAs($staff)->post(route('counter.cash-sessions.close', [$counter, $session1]), [
            'actual_cash' => 6950,
            'discrepancy_explanation' => '',
        ])->assertSessionHas('error');
        $this->assertSame(CashierSessionStatus::Open, $session1->fresh()->status);

        // Closing with -$1.50 shortage (-150) + explanation sets Flagged
        $this->actingAs($staff)->post(route('counter.cash-sessions.close', [$counter, $session1]), [
            'actual_cash' => 6950,
            'discrepancy_explanation' => 'Wrong change given during lunch peak',
        ])->assertRedirect(route('counter.cash-sessions.show', [$counter, $session1]));

        $session1->refresh();
        $this->assertSame(CashierSessionStatus::Flagged, $session1->status);
        $this->assertSame(-150, $session1->discrepancyCents());
        $this->assertTrue($session1->hasShortage());

        // Plain staff cannot approve; Vendor Owner approves
        $this->actingAs($staff)
            ->post(route('counter.cash-sessions.approve', [$counter, $session1]))
            ->assertForbidden();

        $this->actingAs($vendorOwner)
            ->post(route('counter.cash-sessions.approve', [$counter, $session1]), [
                'approval_notes' => 'Reviewed shortage and logged coaching note.',
            ])
            ->assertRedirect();

        $session1->refresh();
        $this->assertSame(CashierSessionStatus::Approved, $session1->status);
        $this->assertSame($vendorOwner->id, $session1->approved_by);

        // Approved sessions and cash movements are financially immutable
        $caughtSessionLock = false;
        try {
            $session1->update(['actual_cash' => 7100]);
        } catch (LogicException) {
            $caughtSessionLock = true;
        }
        $this->assertTrue($caughtSessionLock);

        $movement = CashMovement::firstOrFail();
        $caughtMovementLock = false;
        try {
            $movement->delete();
        } catch (LogicException) {
            $caughtMovementLock = true;
        }
        $this->assertTrue($caughtMovementLock);

        // 4. Same counter can open Shift 2 on the same business day and close balanced
        $this->actingAs($staff)->post(route('counter.cash-sessions.store', $counter), [
            'shift_label' => 'Afternoon Shift',
            'opening_cash' => 3000,
        ])->assertRedirect();

        $session2 = CashierSession::where('shift_label', 'Afternoon Shift')->firstOrFail();
        $this->actingAs($staff)->post(route('counter.cash-sessions.close', [$counter, $session2]), [
            'actual_cash' => 3000,
        ])->assertRedirect();

        $session2->refresh();
        $this->assertSame(CashierSessionStatus::Closed, $session2->status);
        $this->assertSame(0, $session2->discrepancyCents());

        // Dashboard renders cleanly showing Cash Register CTA
        $this->actingAs($staff)->get(route('counter.dashboard', $counter))->assertOk()->assertSee('Open Cash Shift');
        $this->actingAs($staff)->get(route('counter.cash-sessions.index', $counter))->assertOk()->assertSee($session1->session_code)->assertSee($session2->session_code);
    }

    public function test_cashier_sessions_enforce_cross_counter_isolation_and_overage_handling(): void
    {
        $cashSessions = app(CashierSessionService::class);
        $admin = User::factory()->superAdmin()->create(['email_verified_at' => now()]);
        $staffA = User::factory()->create(['email_verified_at' => now()]);
        $adminB = User::factory()->create(['email_verified_at' => now()]);

        $counterA = Counter::create(['name' => 'Uni Bistro A', 'slug' => 'uni-bistro-a', 'status' => 'active']);
        $counterB = Counter::create(['name' => 'Uni Bistro B', 'slug' => 'uni-bistro-b', 'status' => 'active']);
        $counterA->users()->attach($staffA->id, ['role' => 'admin']);
        $counterB->users()->attach($adminB->id, ['role' => 'admin']);

        $sessionA = $cashSessions->openSession($counterA, $staffA, 2000, 'Morning');
        $sessionB = $cashSessions->openSession($counterB, $adminB, 4000, 'Morning');

        // Overages work and require explanation too
        $overageBlocked = false;
        try {
            $cashSessions->closeSession($sessionA, $staffA, 2250, null);
        } catch (DomainException) {
            $overageBlocked = true;
        }
        $this->assertTrue($overageBlocked);

        $closedA = $cashSessions->closeSession($sessionA, $staffA, 2250, 'Extra $2.50 tip left in drawer');
        $this->assertSame(CashierSessionStatus::Flagged, $closedA->status);
        $this->assertSame(250, $closedA->discrepancyCents());
        $this->assertTrue($closedA->hasOverage());

        // Cross-counter isolation: Staff A cannot view/act on Counter B or cross-bind session B under counter A
        $this->actingAs($staffA)->get(route('counter.cash-sessions.index', $counterB))->assertForbidden();
        $this->actingAs($staffA)->get(route('counter.cash-sessions.show', [$counterB, $sessionB]))->assertForbidden();
        $this->actingAs($staffA)->get(route('counter.cash-sessions.show', [$counterA, $sessionB]))->assertNotFound();
        $this->actingAs($adminB)->post(route('counter.cash-sessions.approve', [$counterA, $closedA]))->assertForbidden();

        // Super admin can inspect and approve Counter A session
        $approvedA = $cashSessions->approveSession($closedA, $admin, 'Verified with counter lead.');
        $this->assertSame(CashierSessionStatus::Approved, $approvedA->status);
    }
}
