<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\RevenueAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function orderOn(string $date, string $status, int $cents = 1000): Order
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => $cents,
            'status' => $status,
        ]);

        $order->forceFill(['created_at' => $date, 'updated_at' => $date])->save();

        return $order;
    }

    public function test_year_returns_twelve_months_totalling_the_year(): void
    {
        $this->orderOn('2026-03-05 12:00:00', 'completed', 5000);
        $this->orderOn('2026-03-20 12:00:00', 'completed', 3000);
        $this->orderOn('2026-07-11 12:00:00', 'completed', 2000);
        // Cancelled money must never count as revenue.
        $this->orderOn('2026-03-06 12:00:00', 'cancelled', 999999);

        $year = app(RevenueAnalytics::class)->year(2026);

        $this->assertCount(12, $year['months']);
        $this->assertSame(2026, $year['year']);
        $this->assertSame('year', $year['level']);
        $this->assertSame('Jan', $year['months'][0]['short']);
        $this->assertSame('March', $year['months'][2]['label']);

        $this->assertSame(8000.0, $year['months'][2]['revenue'], 'March should hold 5000 + 3000 cents.');
        $this->assertSame(2, $year['months'][2]['orders']);
        $this->assertSame(2000.0, $year['months'][6]['revenue'], 'July holds the lone 2000c order.');
        $this->assertSame(1, $year['months'][6]['orders']);
        $this->assertSame(0.0, $year['months'][11]['revenue'], 'December has no orders.');
        $this->assertSame(0, $year['months'][11]['orders']);

        $this->assertSame(10000.0, $year['revenue']);
        $this->assertSame(3, $year['orders']);
        $this->assertSame(3333.33, $year['average_order_value']);
    }

    public function test_year_is_empty_but_well_formed_with_no_data(): void
    {
        $year = app(RevenueAnalytics::class)->year(2030);

        $this->assertCount(12, $year['months']);
        $this->assertSame(0.0, $year['revenue']);
        $this->assertSame(0, $year['orders']);
        $this->assertSame(0.0, $year['average_order_value'], 'Must not divide by zero.');
    }

    public function test_month_covers_every_day_and_tags_weeks(): void
    {
        $this->orderOn('2026-02-10 09:00:00', 'completed', 4000);
        $this->orderOn('2026-02-25 09:00:00', 'completed', 6000);

        $month = app(RevenueAnalytics::class)->month(2026, 2);

        $this->assertSame(28, count($month['days']), 'February 2026 has 28 days.');
        $this->assertSame('2026-02-01', $month['days'][0]['date']);
        $this->assertSame('2026-02-28', $month['days'][27]['date']);
        $this->assertSame(10000.0, $month['revenue']);
        $this->assertSame(2, $month['orders']);

        // Weeks start on Monday, and 2026-02-01 is a Sunday, so it opens a
        // week alone: day 1 -> week 0, days 2-8 -> week 1, and so on.
        $this->assertSame(0, $month['days'][0]['week']);
        $this->assertSame(1, $month['days'][1]['week'], 'Day 2 starts the next Monday week.');
        $this->assertSame(1, $month['days'][7]['week'], 'Day 8 closes that week.');
        $this->assertSame(2, $month['days'][8]['week'], 'Day 9 opens the following week.');
        $this->assertSame(4, $month['days'][27]['week'], 'Day 28 lands in the final week.');
    }

    public function test_month_totals_match_the_sum_of_its_days(): void
    {
        $this->orderOn('2026-10-02 09:00:00', 'completed', 1500);
        $this->orderOn('2026-10-03 09:00:00', 'completed', 2500);

        $month = app(RevenueAnalytics::class)->month(2026, 10);

        $this->assertSame(
            array_sum(array_column($month['days'], 'revenue')),
            $month['revenue']
        );
        $this->assertSame(array_sum(array_column($month['weeks'], 'revenue')), $month['revenue']);
    }

    public function test_week_is_derived_from_the_month_and_matches_its_days(): void
    {
        $this->orderOn('2026-10-01 09:00:00', 'completed', 1000);
        $this->orderOn('2026-10-08 09:00:00', 'completed', 2000);
        $this->orderOn('2026-10-09 09:00:00', 'completed', 4000);

        $analytics = app(RevenueAnalytics::class);
        $month = $analytics->month(2026, 10);
        $secondWeek = $month['weeks'][1] ?? null;

        $this->assertNotNull($secondWeek, 'October 2026 should have several weeks.');

        $week = $analytics->week(2026, 10, 1);

        $this->assertSame('week', $week['level']);
        $this->assertSame(6000.0, $week['revenue']);
        $this->assertSame(2, $week['orders']);
        $this->assertSame(
            array_sum(array_column($week['days'], 'revenue')),
            $week['revenue'],
            'Week totals must equal the sum of its own days.'
        );
    }

    public function test_only_completed_orders_are_counted(): void
    {
        foreach (['pending', 'preparing', 'ready', 'cancelled'] as $status) {
            $this->orderOn('2026-05-04 09:00:00', $status, 7777);
        }
        $this->orderOn('2026-05-04 09:00:00', 'completed', 1000);

        $month = app(RevenueAnalytics::class)->month(2026, 5);

        $this->assertSame(1000.0, $month['revenue']);
        $this->assertSame(1, $month['orders']);
    }

    public function test_drilldown_traverses_year_to_month_to_week(): void
    {
        $this->orderOn('2026-09-15 09:00:00', 'completed', 4200);

        $analytics = app(RevenueAnalytics::class);
        $year = $analytics->year(2026);
        $september = collect($year['months'])->firstWhere('short', 'Sep');

        $this->assertSame(4200.0, $september['revenue'], 'September total from the year level.');

        [$y, $m] = explode('-', $september['key']);
        $month = $analytics->month((int) $y, (int) $m);
        $this->assertSame(4200.0, $month['revenue'], 'Month level agrees with the year level.');

        $day = collect($month['days'])->firstWhere('day', 15);
        $week = $analytics->week((int) $y, (int) $m, $day['week']);

        $this->assertSame(4200.0, $week['revenue'], 'Week level agrees with the month level.');
    }
}
