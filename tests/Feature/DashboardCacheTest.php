<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\DashboardStats;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The dashboard's aggregates are cached, so the risk is not slowness but a
 * figure that is confidently wrong. These cover both halves of that: that a
 * cached figure is reused, and that anything which moves the underlying count
 * invalidates it.
 */
class DashboardCacheTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function completedOrder(int $amount): Order
    {
        return Order::create([
            'user_id' => $this->admin()->id,
            'total_amount' => $amount,
            'status' => 'completed',
        ]);
    }

    /**
     * The suite runs on the array store, which does not serialize at all, so a
     * cached object looks fine here and fatals in development. This exercises the
     * database store, which applies the same serialization the app runs with.
     */
    public function test_the_cached_figures_survive_a_serializing_store(): void
    {
        // Point the application at the store it really uses in development, so
        // the figures are written and read back through a real serializer.
        Cache::setDefaultDriver('database');
        Cache::store('database')->clear();

        $stats = app(DashboardStats::class);

        $stats->byStatus();
        $stats->dailyRevenue(7);

        // Read back through the store, as a second request would.
        $store = Cache::store('database');

        $this->assertSame(
            SupportCollection::class,
            get_class($stats->byStatus())
        );

        $this->assertSame(
            SupportCollection::class,
            get_class($stats->dailyRevenue(7))
        );

        // Seeding bumped the generation, so the live keys carry whatever it is
        // now rather than a hardcoded 0.
        $version = (int) $store->get('dashboard.version', 0);

        // And the payloads hold no objects, which is what makes them safe under
        // cache.serializable_classes being false.
        foreach (['by_status', 'daily_revenue.7'] as $figure) {
            $raw = $store->get("dashboard.{$version}.{$figure}");

            $this->assertIsArray($raw, "Cached '{$figure}' is not a plain array.");
            $this->assertStringNotContainsString(
                'O:',
                serialize($raw),
                "Cached '{$figure}' contains a serialized object."
            );
        }

        // Prove the round trip really is filtered: this is the call that returns
        // __PHP_Incomplete_Class when an object was cached.
        $this->assertIsArray(
            unserialize(
                (string) DB::table('cache')->where('key', 'like', '%by_status')->value('value'),
                ['allowed_classes' => false]
            )
        );
    }

    public function test_the_aggregates_are_actually_cached(): void
    {
        $stats = app(DashboardStats::class);
        $stats->byStatus();

        $this->assertTrue(Cache::has('dashboard.0.by_status'));

        // A second read must not touch the database again.
        DB::enableQueryLog();
        DB::flushQueryLog();
        $stats->byStatus();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(0, $count, 'A cached aggregate still ran a query.');
    }

    public function test_a_new_order_invalidates_the_cached_figures(): void
    {
        $this->completedOrder(1000);

        $before = app(DashboardStats::class)->summary(
            app(DashboardStats::class)->byStatus()
        );

        $this->assertSame(1, $before['completed_orders']);
        $this->assertSame(1000.0, $before['total_revenue']);

        $this->completedOrder(2500);

        $after = app(DashboardStats::class)->summary(
            app(DashboardStats::class)->byStatus()
        );

        $this->assertSame(2, $after['completed_orders']);
        $this->assertSame(3500.0, $after['total_revenue']);
    }

    public function test_completing_an_order_invalidates_the_cached_revenue(): void
    {
        $order = Order::create([
            'user_id' => $this->admin()->id,
            'total_amount' => 4000,
            'status' => 'pending',
        ]);

        $stats = app(DashboardStats::class);
        $this->assertSame(0.0, $stats->summary($stats->byStatus())['total_revenue']);

        app(OrderService::class)->transition($order, OrderStatus::Completed);

        // Without invalidation the revenue figure would still read zero.
        $this->assertSame(4000.0, $stats->summary($stats->byStatus())['total_revenue']);
    }

    public function test_creating_a_menu_item_invalidates_the_counts(): void
    {
        $category = Category::create(['name' => 'Mains']);
        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => 5000,
            'is_available' => true,
        ]);

        $stats = app(DashboardStats::class);
        $this->assertSame(1, $stats->summary($stats->byStatus())['total_menu_items']);

        $item->update(['is_available' => false]);

        $after = $stats->summary($stats->byStatus());
        $this->assertSame(1, $after['total_menu_items']);
        $this->assertSame(0, $after['available_items']);
    }

    public function test_creating_a_counter_invalidates_the_counts(): void
    {
        $stats = app(DashboardStats::class);
        $this->assertSame(0, $stats->summary($stats->byStatus())['total_counters']);

        Counter::create(['name' => 'Grill', 'slug' => 'grill']);
        DashboardStats::forget();

        $this->assertSame(1, $stats->summary($stats->byStatus())['total_counters']);
    }

    public function test_the_dashboard_page_shows_the_new_number_after_an_order(): void
    {
        $this->completedOrder(7500);

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('$75.00');

        $this->completedOrder(7500);

        // Without invalidation this would still read $75.00.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('$150.00');
    }
}
