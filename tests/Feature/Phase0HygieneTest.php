<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Models\Counter;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\DashboardStats;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase0HygieneTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    public function test_report_filters_support_canonical_and_legacy_payment_and_service_modes(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create(['email_verified_at' => now()]);
        $day = CarbonImmutable::parse('2026-06-10 12:00:00');

        $orders = [
            ['payment_method' => 'campus_wallet', 'service_mode' => 'pickup', 'total_amount' => 1100],
            ['payment_method' => 'khqr_demo', 'service_mode' => 'take_away', 'total_amount' => 2200],
            ['payment_method' => 'khqr', 'service_mode' => 'takeaway', 'total_amount' => 3300],
            ['payment_method' => 'counter_cash', 'service_mode' => 'dine_in', 'total_amount' => 4400],
        ];

        foreach ($orders as $row) {
            $order = Order::create([
                'user_id' => $student->id,
                'total_amount' => $row['total_amount'],
                'status' => OrderStatus::Completed,
                'payment_method' => $row['payment_method'],
                'service_mode' => $row['service_mode'],
            ]);
            $order->forceFill(['created_at' => $day, 'updated_at' => $day])->save();
        }

        $reports = app(ReportService::class);
        $from = CarbonImmutable::parse('2026-06-01')->startOfDay();
        $to = CarbonImmutable::parse('2026-06-30')->endOfDay();

        // Canonical khqr_demo matches both khqr_demo and legacy khqr rows.
        $khqrSummary = $reports->summary($from, $to, ['payment_method' => 'khqr_demo']);
        $this->assertSame(2, $khqrSummary['orders']);
        $this->assertSame(5500.0, $khqrSummary['revenue']);

        // Canonical counter_cash matches counter_cash rows.
        $cashSummary = $reports->summary($from, $to, ['payment_method' => 'counter_cash']);
        $this->assertSame(1, $cashSummary['orders']);
        $this->assertSame(4400.0, $cashSummary['revenue']);

        // Canonical take_away matches both take_away and legacy takeaway rows.
        $takeAwaySummary = $reports->summary($from, $to, ['service_mode' => 'take_away']);
        $this->assertSame(2, $takeAwaySummary['orders']);
        $this->assertSame(5500.0, $takeAwaySummary['revenue']);

        // Report screen exposes canonical option values and filters cleanly.
        $this->actingAs($admin)
            ->get(route('admin.reports', [
                'from' => '2026-06-01',
                'to' => '2026-06-30',
                'payment_method' => 'khqr_demo',
                'service_mode' => 'take_away',
            ]))
            ->assertOk()
            ->assertSee('value="campus_wallet"', false)
            ->assertSee('value="khqr_demo" selected', false)
            ->assertSee('value="counter_cash"', false)
            ->assertSee('value="take_away" selected', false)
            ->assertSee('$55.00');

        // CSV export uses human-readable labels for canonical & legacy payment methods.
        $csv = $this->actingAs($admin)
            ->get(route('admin.reports.export', [
                'format' => 'csv',
                'from' => '2026-06-01',
                'to' => '2026-06-30',
            ]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Bakong KHQR', $csv);
        $this->assertStringContainsString('Cash at Counter', $csv);
        $this->assertStringContainsString('Campus Wallet', $csv);

        $this->actingAs($admin)
            ->get(route('admin.reports.export', [
                'format' => 'xlsx',
                'from' => '2026-06-01',
                'to' => '2026-06-30',
                'payment_method' => 'counter_cash',
            ]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', [
                'format' => 'pdf',
                'from' => '2026-06-01',
                'to' => '2026-06-30',
                'payment_method' => 'khqr_demo',
            ]))
            ->assertOk();
    }

    public function test_unpaid_and_expired_khqr_orders_do_not_inflate_admin_pending_badge_or_active_queue(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create(['email_verified_at' => now()]);

        // 1 visible paid pending order + 1 visible cash-due pending order = 2 active pending.
        Order::create([
            'user_id' => $student->id,
            'total_amount' => 1500,
            'status' => OrderStatus::Pending,
            'payment_method' => 'campus_wallet',
            'payment_status' => Order::PAYMENT_PAID,
        ]);

        Order::create([
            'user_id' => $student->id,
            'total_amount' => 1800,
            'status' => OrderStatus::Pending,
            'payment_method' => 'counter_cash',
            'payment_status' => Order::PAYMENT_CASH_DUE,
        ]);

        // Unpaid KHQR order and expired KHQR order must be excluded.
        Order::create([
            'user_id' => $student->id,
            'total_amount' => 2500,
            'status' => OrderStatus::Pending,
            'payment_method' => 'khqr_demo',
            'payment_status' => Order::PAYMENT_AWAITING,
        ]);

        Order::create([
            'user_id' => $student->id,
            'total_amount' => 3000,
            'status' => OrderStatus::Cancelled,
            'payment_method' => 'khqr_demo',
            'payment_status' => Order::PAYMENT_EXPIRED,
        ]);

        $statsService = app(DashboardStats::class);
        $summary = $statsService->summary($statsService->byStatus());

        $this->assertSame(2, $summary['pending_orders']);
        $this->assertSame(2, $summary['total_orders']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<span class="order-mini-badge" aria-hidden="true">2</span>', false)
            ->assertSee('id="kpiActiveOrders">2<', false);

        $ordersResponse = $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk();

        $this->assertSame(2, $ordersResponse->viewData('orderStats')['pending']);
        $this->assertSame(2, $ordersResponse->viewData('orderStats')['active_queue']);
    }

    public function test_api_wallet_topup_rejects_unauthenticated_and_non_admin_users(): void
    {
        $student = User::factory()->create(['email_verified_at' => now()]);
        $wallet = Wallet::create(['user_id' => $student->id, 'balance' => 1000]);

        $counter = Counter::create(['name' => 'Grill', 'slug' => 'grill', 'status' => 'active']);
        $staff = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $staff->id, 'balance' => 500]);
        $counter->users()->attach($staff->id, ['role' => 'admin']);

        // Unauthenticated
        $this->postJson('/api/v1/wallet/topup', ['amount' => 50000])
            ->assertUnauthorized();

        // Ordinary student cannot self-credit
        Sanctum::actingAs($student);
        $this->postJson('/api/v1/wallet/topup', ['amount' => 50000])
            ->assertForbidden();

        // Counter staff (non-system-admin) cannot self-credit
        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/wallet/topup', ['amount' => 50000])
            ->assertForbidden();

        $this->assertSame(1000.0, (float) $wallet->fresh()->balance);
        $this->assertSame(0, WalletTransaction::count());

        // Legitimate read endpoints remain available to students
        Sanctum::actingAs($student);
        $this->getJson('/api/v1/wallet/balance')
            ->assertOk()
            ->assertJsonPath('balance', '1000.00');
        $this->getJson('/api/v1/wallet/transactions')
            ->assertOk();
    }

    public function test_authorized_admin_can_credit_student_wallet_via_api_with_ledger_audit(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create(['email_verified_at' => now()]);
        $wallet = Wallet::create(['user_id' => $student->id, 'balance' => 1500]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/wallet/topup', [
            'user_id' => $student->id,
            'amount' => 2500,
            'description' => 'Verified cash deposit at Bursar office',
        ]);

        $response->assertOk()
            ->assertJsonPath('user_id', $student->id)
            ->assertJsonPath('new_balance', 4000);

        $this->assertSame(4000.0, (float) $wallet->fresh()->balance);

        $txn = WalletTransaction::sole();
        $this->assertSame(WalletTransactionType::Credit, $txn->type);
        $this->assertSame(1500.0, (float) $txn->balance_before);
        $this->assertSame(4000.0, (float) $txn->balance_after);
        $this->assertStringStartsWith('ADM-', (string) $txn->reference);
        $this->assertSame('Verified cash deposit at Bursar office', $txn->description);
    }
}
