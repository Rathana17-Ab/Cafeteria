<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The breakdowns behind the report's second screenful: which counter traded,
 * which category sold, when orders were dropped, and how money moved through
 * wallets. The numbers somebody reallocates staff or stock on.
 */
class ReportBreakdownTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function counter(string $name): Counter
    {
        return Counter::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.uniqid(),
            'status' => 'active',
        ]);
    }

    private function category(string $name): Category
    {
        return Category::create(['name' => $name, 'slug' => Str::slug($name).'-'.uniqid()]);
    }

    private function item(Category $category, string $name, int $price = 5000): MenuItem
    {
        return MenuItem::create([
            'category_id' => $category->id,
            'name' => $name,
            'price' => $price,
            'is_available' => true,
        ]);
    }

    private function order(
        OrderStatus $status,
        int $total,
        ?Counter $counter = null,
        string $day = '2026-05-04',
        int $hour = 12,
    ): Order {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'counter_id' => $counter?->id,
            'total_amount' => $total,
            'status' => $status,
        ]);

        $order->forceFill([
            'created_at' => CarbonImmutable::parse($day)->setTime($hour, 0),
        ])->save();

        return $order->fresh();
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function window(): array
    {
        return [CarbonImmutable::parse('2026-05-01'), CarbonImmutable::parse('2026-05-31')];
    }

    private function reports(): ReportService
    {
        return app(ReportService::class);
    }

    private function ledger(Wallet $wallet, WalletTransactionType $type, float $amount, string $at): WalletTransaction
    {
        $transaction = WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount' => $amount,
            'description' => 'Test movement',
        ]);

        $transaction->forceFill(['created_at' => CarbonImmutable::parse($at)])->save();

        return $transaction->fresh();
    }

    public function test_counter_breakdown_splits_revenue_and_cancel_rate(): void
    {
        $grill = $this->counter('Grill Station');
        $asian = $this->counter('Asian Kitchen');

        $this->order(OrderStatus::Completed, 10000, $grill);
        $this->order(OrderStatus::Completed, 5000, $asian);
        $this->order(OrderStatus::Cancelled, 3000, $asian);

        $rows = $this->reports()->revenueByCounter(...$this->window());

        $this->assertCount(2, $rows);

        // Busiest first: revenue is what ranks a counter.
        $this->assertSame('Grill Station', $rows[0]['name']);
        $this->assertSame(10000.0, $rows[0]['revenue']);
        $this->assertSame(1, $rows[0]['orders']);
        $this->assertSame(0, $rows[0]['cancelled']);
        $this->assertSame(0.0, $rows[0]['cancel_rate']);
        $this->assertSame(66.7, $rows[0]['share']);

        $this->assertSame('Asian Kitchen', $rows[1]['name']);
        $this->assertSame(5000.0, $rows[1]['revenue']);
        $this->assertSame(1, $rows[1]['orders']);
        $this->assertSame(1, $rows[1]['cancelled']);
        $this->assertSame(2, $rows[1]['total']);
        $this->assertSame(50.0, $rows[1]['cancel_rate']);
        $this->assertSame(33.3, $rows[1]['share']);
    }

    public function test_orders_without_a_counter_are_labelled_unassigned(): void
    {
        $this->order(OrderStatus::Completed, 10000);

        $rows = $this->reports()->revenueByCounter(...$this->window());

        $this->assertCount(1, $rows);
        $this->assertSame('Unassigned', $rows[0]['name']);
        $this->assertNull($rows[0]['counter_id']);
        $this->assertSame(10000.0, $rows[0]['revenue']);
    }

    public function test_counters_that_did_not_trade_are_absent(): void
    {
        $this->counter('Open but idle');
        $this->order(OrderStatus::Completed, 10000, $this->counter('Grill Station'));

        $rows = $this->reports()->revenueByCounter(...$this->window());

        // The report is of what traded; an idle counter has no rows to sum.
        $this->assertCount(1, $rows);
        $this->assertSame('Grill Station', $rows[0]['name']);
    }

    public function test_category_breakdown_ranks_by_revenue_and_counts_quantity(): void
    {
        $mains = $this->category('Mains');
        $drinks = $this->category('Drinks');
        $padThai = $this->item($mains, 'Pad Thai', 7000);
        $tea = $this->item($drinks, 'Iced Tea', 3000);

        $order = $this->order(OrderStatus::Completed, 44000);
        $order->items()->create(['menu_item_id' => $padThai->id, 'quantity' => 2, 'price' => 7000]);
        $order->items()->create(['menu_item_id' => $tea->id, 'quantity' => 10, 'price' => 3000]);

        $rows = $this->reports()->revenueByCategory(...$this->window());

        $this->assertCount(2, $rows);

        // 10 teas at 3000 outsell 2 pad thai at 7000.
        $this->assertSame('Drinks', $rows[0]['name']);
        $this->assertSame(30000.0, $rows[0]['revenue']);
        $this->assertSame(10, $rows[0]['quantity']);
        $this->assertSame(1, $rows[0]['orders']);
        $this->assertSame(0.0, $rows[0]['cancel_rate']);

        $this->assertSame('Mains', $rows[1]['name']);
        $this->assertSame(14000.0, $rows[1]['revenue']);
        $this->assertSame(2, $rows[1]['quantity']);
        // 14000 of 44000 traded revenue.
        $this->assertSame(31.8, $rows[1]['share']);
    }

    public function test_a_cancelled_orders_items_do_not_count_as_category_revenue(): void
    {
        $mains = $this->category('Mains');
        $padThai = $this->item($mains, 'Pad Thai', 7000);

        $dropped = $this->order(OrderStatus::Cancelled, 7000);
        $dropped->items()->create(['menu_item_id' => $padThai->id, 'quantity' => 1, 'price' => 7000]);

        $rows = $this->reports()->revenueByCategory(...$this->window());

        $this->assertCount(1, $rows);
        $this->assertSame(0.0, $rows[0]['revenue']);
        $this->assertSame(0, $rows[0]['quantity']);
        // The order still happened and was still dropped; the rate says so.
        $this->assertSame(1, $rows[0]['cancelled']);
        $this->assertSame(100.0, $rows[0]['cancel_rate']);
    }

    public function test_cancellations_are_bucketed_by_hour(): void
    {
        $this->order(OrderStatus::Cancelled, 10000, null, '2026-05-04', 13);
        $this->order(OrderStatus::Cancelled, 10000, null, '2026-05-04', 9);
        $this->order(OrderStatus::Completed, 10000, null, '2026-05-04', 9);

        $hours = $this->reports()->cancellationsByHour(...$this->window());

        // Only trading hours come back; completed orders are not cancellations.
        $this->assertCount(2, $hours);
        $this->assertSame(9, $hours[0]['hour']);
        $this->assertSame(1, $hours[0]['orders']);
        $this->assertSame(13, $hours[1]['hour']);
        $this->assertSame(1, $hours[1]['orders']);
    }

    public function test_summary_reports_the_cancel_rate_across_all_statuses(): void
    {
        $this->order(OrderStatus::Completed, 10000);
        $this->order(OrderStatus::Cancelled, 10000);
        $this->order(OrderStatus::Pending, 10000);

        $summary = $this->reports()->summary(...$this->window());

        $this->assertSame(3, $summary['total']);
        $this->assertSame(1, $summary['cancelled']);
        $this->assertSame(33.3, $summary['cancel_rate']);
    }

    public function test_wallet_flow_reports_credits_debits_and_held_balance(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 3000]);

        $this->ledger($wallet, WalletTransactionType::Credit, 5000, '2026-05-04 08:00');
        $this->ledger($wallet, WalletTransactionType::Debit, 2000, '2026-05-04 12:00');
        // Outside the window: a January credit must not reach May's figures.
        $this->ledger($wallet, WalletTransactionType::Credit, 9999, '2026-01-10 08:00');

        $flow = $this->reports()->walletFlow(...$this->window());

        $this->assertSame(5000.0, $flow['credits']);
        $this->assertSame(2000.0, $flow['debits']);
        $this->assertSame(3000.0, $flow['net']);
        // Held is the live balance, not a windowed figure.
        $this->assertSame(3000.0, $flow['held']);
        $this->assertSame([['hour' => 8, 'total' => 5000.0]], $flow['credits_by_hour']);
    }

    public function test_report_page_renders_the_breakdown_sections(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reports', ['range' => 'month']))
            ->assertOk()
            ->assertSee('Sales by counter')
            ->assertSee('Sales by category')
            ->assertSee('Cancellations')
            ->assertSee('Held in wallets');
    }

    public function test_report_page_query_count_is_bounded(): void
    {
        $this->seedReportData();

        $this->actingAs($this->admin());

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get(route('admin.reports', ['range' => 'month']))->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();

        $count = count($log);

        fwrite(STDERR, "\n  report queries: {$count}\n");
        foreach ($log as $i => $q) {
            $sql = preg_replace('/\s+/', ' ', $q['query']);
            fwrite(STDERR, sprintf("    %2d  %3dms  %s\n", $i + 1, $q['time'], substr($sql, 0, 120)));
        }

        // Twelve report aggregates plus auth/session, global admin layout
        // counters, and the notification bell unread count (all O(1) — adding
        // a per-row breakdown query would blow this budget immediately).
        $this->assertLessThanOrEqual(
            24,
            $count,
            "Report page issued {$count} queries; budget is 24."
        );
    }

    private function seedReportData(): void
    {
        $grill = $this->counter('Grill Station');
        $mains = $this->category('Mains');
        $item = $this->item($mains, 'Burger', 6000);

        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 5000]);
        $this->ledger($wallet, WalletTransactionType::Credit, 5000, '2026-05-04 08:00');

        foreach ([OrderStatus::Completed, OrderStatus::Cancelled, OrderStatus::Pending] as $status) {
            $order = $this->order($status, 6000, $grill);
            $order->items()->create(['menu_item_id' => $item->id, 'quantity' => 1, 'price' => 6000]);
        }
    }
}
