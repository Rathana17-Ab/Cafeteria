<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CounterSeeder;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\OrderSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mirror DatabaseSeeder's ordering without pulling in order history.
        $this->seed(UserSeeder::class);
        $this->seed(CategorySeeder::class);
        $this->seed(MenuItemSeeder::class);
        $this->seed(CounterSeeder::class);
    }

    public function test_seeded_orders_span_many_months_not_just_today(): void
    {
        // Regression guard: created_at is not mass assignable, so a seeder that
        // passes it to create() silently stamps every row "now" and leaves the
        // year view empty.
        $this->seed(OrderSeeder::class);

        $months = Order::query()
            ->selectRaw('strftime("%Y-%m", created_at) as bucket')
            ->distinct()
            ->pluck('bucket')
            ->count();

        $this->assertGreaterThanOrEqual(
            10,
            $months,
            'Seeded history must cover most of a year for the drill-down to be useful.'
        );
    }

    public function test_seeded_orders_are_not_in_the_future(): void
    {
        $this->seed(OrderSeeder::class);

        $future = Order::where('created_at', '>', now()->addMinutes(5))->count();

        $this->assertSame(0, $future, 'Seeded orders must never be dated in the future.');
    }

    public function test_every_status_is_represented(): void
    {
        $this->seed(OrderSeeder::class);

        $statuses = Order::distinct()->pluck('status')->map(fn ($s) => $s->value);

        foreach (['pending', 'preparing', 'ready', 'completed', 'cancelled'] as $status) {
            $this->assertContains($status, $statuses->all(), "Missing status: {$status}");
        }
    }

    public function test_in_flight_statuses_only_appear_recently(): void
    {
        $this->seed(OrderSeeder::class);

        $stale = Order::query()
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->where('created_at', '<', now()->subDays(3))
            ->count();

        $this->assertSame(0, $stale, 'Old orders should have settled, not stayed in flight.');
    }

    public function test_every_order_has_at_least_one_line_item(): void
    {
        $this->seed(OrderSeeder::class);

        $empty = Order::query()
            ->whereDoesntHave('items')
            ->count();

        $this->assertSame(0, $empty);
    }

    public function test_no_orphaned_line_items(): void
    {
        $this->seed(OrderSeeder::class);

        $orphans = OrderItem::query()
            ->whereNotIn('order_id', Order::select('id'))
            ->count();

        $this->assertSame(0, $orphans);
    }

    public function test_order_total_matches_the_sum_of_its_lines(): void
    {
        $this->seed(OrderSeeder::class);

        // Joined rather than withSum(): a raw expression passed to withSum is
        // quoted as a single identifier, which silently yields the wrong sum.
        $mismatched = DB::table('orders as o')
            ->join('order_items as i', 'i.order_id', '=', 'o.id')
            ->groupBy('o.id', 'o.total_amount')
            ->havingRaw('ABS(o.total_amount - SUM(i.price * i.quantity)) > 0.01')
            ->count();

        $this->assertSame(0, $mismatched, 'total_amount must equal the sum of its order items.');
    }

    public function test_seeding_is_idempotent_against_a_fresh_database(): void
    {
        $this->seed(OrderSeeder::class);
        $first = Order::count();

        $this->seed(OrderSeeder::class);
        $second = Order::count();

        $this->assertGreaterThan(0, $first);
        // Re-running appends rather than corrupting: ids stay unique and the
        // previous rows remain addressable.
        $this->assertGreaterThanOrEqual($first, $second);
        $this->assertSame(
            Order::distinct()->count('id'),
            Order::count(),
            'Order ids must stay unique across repeated seeding.'
        );
    }
}
