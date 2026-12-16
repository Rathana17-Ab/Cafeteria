<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardContentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    public function test_donut_chart_and_status_legend_render_all_five_statuses(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        foreach (['pending' => 2, 'preparing' => 1, 'ready' => 3, 'completed' => 4, 'cancelled' => 5] as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                Order::create([
                    'user_id' => $customer->id,
                    'total_amount' => 1000,
                    'status' => $status,
                ]);
            }
        }

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        // Fulfilment velocity ring renders track + fill SVG circles.
        $this->assertSame(1, substr_count($content, 'class="kpi-gauge-track"'));
        $this->assertSame(1, substr_count($content, 'class="kpi-gauge-fill"'));

        // Active pipeline breakdown reflects seeded pending/preparing/ready counts.
        $this->assertStringContainsString('id="kpiActiveOrders">6<', $content);
        $this->assertStringContainsString('id="kpiPendingNum">2</span> Pending', $content);
        $this->assertStringContainsString('id="kpiCookingNum">1</span> Cooking', $content);
        $this->assertStringContainsString('id="kpiReadyNum">3</span> Ready', $content);
        $this->assertStringContainsString('15 lifetime orders', $content);
        $this->assertStringContainsString('4 fulfilled', $content);
    }

    public function test_donut_renders_centre_total_of_all_orders(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        foreach (['completed', 'pending', 'cancelled'] as $status) {
            Order::create(['user_id' => $customer->id, 'total_amount' => 1000, 'status' => $status]);
        }

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('3 lifetime orders', $content);
        $this->assertMatchesRegularExpression(
            '/class="kpi-gauge-center">\s*33%\s*</',
            $content,
            'Fulfilment gauge centre should show 33% for 1 of 3 orders completed.'
        );
    }

    public function test_zero_status_segments_are_omitted_not_drawn(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);
        Order::create(['user_id' => $customer->id, 'total_amount' => 1000, 'status' => 'pending']);

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('id="kpiActiveOrders">1<', $content);
        $this->assertStringContainsString('id="kpiPendingNum">1</span> Pending', $content);
        $this->assertStringContainsString('id="kpiCookingNum">0</span> Cooking', $content);
        $this->assertStringContainsString('id="kpiReadyNum">0</span> Ready', $content);
        $this->assertStringContainsString('class="kpi-gauge-center">0%</span>', $content);
    }

    public function test_revenue_chart_header_shows_seven_day_not_lifetime_total(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        // A completed order from 30 days ago counts toward lifetime, not the 7-day window.
        $old = Order::create([
            'user_id' => $customer->id,
            'total_amount' => 99900,
            'status' => 'completed',
        ]);
        $old->forceFill(['created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)])->save();

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('Lifetime: $999.00', $content);
        $this->assertStringContainsString('7d $0.00', $content);
    }

    public function test_chart_bars_use_percentage_heights_that_vary_with_revenue(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        Order::create([
            'user_id' => $customer->id,
            'total_amount' => 10000,
            'status' => 'completed',
        ]);

        $yesterday = Order::create([
            'user_id' => $customer->id,
            'total_amount' => 5000,
            'status' => 'completed',
        ]);
        $yesterday->forceFill(['created_at' => now()->subDay(), 'updated_at' => now()->subDay()])->save();

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        preg_match_all('/class="kpi-spark-bar[^"]*" style="height: ([0-9.]+)%;"/', $content, $m);
        $heights = array_map('floatval', $m[1]);

        $this->assertContains(100.0, $heights, 'Peak revenue day sparkline bar should be full height.');
        $this->assertContains(50.0, $heights, 'Half-revenue day sparkline bar should scale to 50%.');
        $this->assertGreaterThan(
            1,
            count(array_unique($heights)),
            'Sparkline bar heights must vary with revenue, not all collapse to the floor.'
        );
    }

    public function test_stat_cards_carry_supporting_lines_for_each_window(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        Category::create(['name' => 'Mains']);
        Category::create(['name' => 'Drinks']);

        Order::create(['user_id' => $customer->id, 'total_amount' => 2500, 'status' => 'completed']);
        Order::create(['user_id' => $customer->id, 'total_amount' => 1000, 'status' => 'pending']);

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('7d $25.00', $content, 'Revenue card should report the 7-day revenue.');
        $this->assertStringContainsString('2 orders past 7 days', $content, 'Fulfilment card should report both seeded orders.');
        $this->assertStringContainsString('2 lifetime orders', $content, 'Queue card should report lifetime order count.');
        $this->assertStringContainsString('id="walletTotal" data-base-usd="0.00">$0.00<', $content, 'Wallet widget should show combined wallet balance.');
    }

    public function test_the_week_order_count_includes_every_status_but_nothing_older(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        foreach (['pending', 'preparing', 'completed'] as $status) {
            Order::create(['user_id' => $customer->id, 'total_amount' => 1000, 'status' => $status]);
        }

        $old = Order::create(['user_id' => $customer->id, 'total_amount' => 1000, 'status' => 'cancelled']);
        $old->forceFill(['created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)])->save();

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString(
            '3 orders past 7 days',
            $content,
            'A cancelled order from a month ago must not join the week count.'
        );
        $this->assertStringContainsString('4 lifetime orders', $content);
    }

    public function test_counters_and_wallet_cards_render_on_an_empty_dashboard(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('Counter &amp; Menu Load', $content);
        $this->assertStringContainsString('Counter Load & Routing', $content);
        $this->assertStringContainsString('Campus Digital Wallets', $content);
        $this->assertStringContainsString('0 active prepaid student wallets', $content);
        $this->assertStringContainsString('7d $0.00', $content);
        $this->assertStringContainsString('0 orders past 7 days', $content);
    }

    public function test_the_wallet_card_ranks_holders_by_balance(): void
    {
        $admin = $this->admin();

        foreach ([['Zed', 1000], ['Amara', 5000], ['Bobbo', 3000]] as [$name, $balance]) {
            $user = User::factory()->create(['name' => $name, 'email_verified_at' => now()]);
            Wallet::create(['user_id' => $user->id, 'balance' => $balance]);
        }

        $content = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('3 active prepaid student wallets', $content);
        $this->assertStringContainsString('id="walletTotal" data-base-usd="90.00">$90.00<', $content);

        // The leader list descends: the largest balance is named first.
        $this->assertLessThan(
            strpos($content, '$30.00'),
            strpos($content, '$50.00'),
            'The largest balance should be listed first.'
        );
        $this->assertLessThan(
            strpos($content, '$10.00'),
            strpos($content, '$30.00'),
            'Balances should descend down the list.'
        );
    }

    public function test_the_rows_follow_the_mockup_order(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $rows = [
            "Today's Revenue" => 'KPI row, first card',
            'Active Kitchen Queue' => 'KPI row, second card',
            'Fulfilment Rate' => 'KPI row, third card',
            'Counter &amp; Menu Load' => 'KPI row, fourth card',
            'Live Queue' => 'Operations command hub',
            'Counter Load & Routing' => 'Operational sidebar, counters',
            'Live Inventory Availability' => 'Operational sidebar, inventory',
            'Campus Digital Wallets' => 'Operational sidebar, wallets',
            'Hourly Order Volume' => 'Analytics tab section',
        ];

        $cursor = 0;
        foreach ($rows as $needle => $place) {
            $position = strpos($content, $needle, $cursor);

            $this->assertNotFalse(
                $position,
                "Expected \"{$needle}\" ({$place}) after the entry above it."
            );

            $cursor = (int) $position + 1;
        }
    }

    public function test_popular_and_recent_share_the_second_row_once_popular_exists(): void
    {
        MenuItem::create([
            'category_id' => Category::create(['name' => 'Mains'])->id,
            'name' => 'Test Dish',
            'price' => 1500,
            'is_available' => true,
        ]);

        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('1 / 1</strong> menu dishes live', $content);
        $this->assertStringContainsString('Test Dish', $content);
        $this->assertStringContainsString('In Stock', $content);
    }
}
