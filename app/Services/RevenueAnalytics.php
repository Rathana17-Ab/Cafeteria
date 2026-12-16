<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Time-series aggregation behind the dashboard's drill-down chart.
 *
 * The chart walks year -> month -> week. Only the year level is rendered on
 * first paint; deeper levels are fetched on demand from the analytics
 * endpoint, so the initial payload stays small.
 *
 * Bucketing happens in PHP rather than SQL because "year-month" has no
 * portable expression across SQLite/MySQL/Postgres. A year is at most 366
 * daily rows, so the cost is negligible and the code stays driver-agnostic.
 */
class RevenueAnalytics
{
    private const REVENUE_STATUS = 'completed';

    /**
     * Monthly totals for a calendar year.
     *
     * @return array{
     *     level: 'year',
     *     year: int,
     *     title: string,
     *     subtitle: string,
     *     months: list<array{key: string, label: string, short: string, revenue: float, orders: int}>,
     *     revenue: float,
     *     orders: int,
     *     average_order_value: float
     * }
     */
    public function year(int $year): array
    {
        $start = CarbonImmutable::create($year, 1, 1)->startOfYear();
        $totals = $this->totalsBetween($start, $start->endOfYear(), 'Y-m');

        $months = [];
        $revenue = 0.0;
        $orders = 0;

        for ($month = 1; $month <= 12; $month++) {
            $slice = $totals->get(sprintf('%04d-%02d', $year, $month), ['revenue' => 0.0, 'orders' => 0]);
            $revenue += $slice['revenue'];
            $orders += $slice['orders'];

            $months[] = [
                'key' => sprintf('%04d-%02d', $year, $month),
                'label' => $start->setMonth($month)->format('F'),
                'short' => $start->setMonth($month)->format('M'),
                'revenue' => round($slice['revenue'], 2),
                'orders' => $slice['orders'],
            ];
        }

        return [
            'level' => 'year',
            'year' => $year,
            'title' => 'Monthly Revenue — '.$year,
            'subtitle' => 'Click a bar to drill into that month',
            'months' => $months,
            'revenue' => round($revenue, 2),
            'orders' => $orders,
            'average_order_value' => $this->averageOrderValue($revenue, $orders),
        ];
    }

    /**
     * Daily totals for one month, tagged with the week index each day falls in.
     *
     * @return array{
     *     level: 'month',
     *     year: int,
     *     month: string,
     *     title: string,
     *     subtitle: string,
     *     days: list<array{day: int, date: string, label: string, revenue: float, orders: int, week: int}>,
     *     weeks: list<array{index: int, label: string, from: int, to: int, revenue: float, orders: int}>,
     *     revenue: float,
     *     orders: int,
     *     average_order_value: float
     * }
     */
    public function month(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $end = $start->endOfMonth();
        $totals = $this->totalsBetween($start, $end, 'Y-m-d');

        $daysInMonth = $end->day;
        // dayOfWeekIso is 1..7 starting Monday; shift so week 0 begins on the
        // first day of the month rather than the Monday of that week.
        $leadingOffset = $start->dayOfWeekIso - 1;

        $days = [];
        $weeks = [];
        $revenue = 0.0;
        $orders = 0;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $start->setDate($year, $month, $day);
            $slice = $totals->get($date->format('Y-m-d'), ['revenue' => 0.0, 'orders' => 0]);
            $weekIndex = intdiv($day - 1 + $leadingOffset, 7);

            $revenue += $slice['revenue'];
            $orders += $slice['orders'];

            $days[] = [
                'day' => $day,
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('D'),
                'revenue' => round($slice['revenue'], 2),
                'orders' => $slice['orders'],
                'week' => $weekIndex,
            ];

            if (! isset($weeks[$weekIndex])) {
                $weeks[$weekIndex] = [
                    'index' => $weekIndex,
                    'label' => 'Week '.($weekIndex + 1),
                    'from' => $day,
                    'to' => $day,
                    'revenue' => 0.0,
                    'orders' => 0,
                ];
            }

            $weeks[$weekIndex]['to'] = $day;
            $weeks[$weekIndex]['revenue'] += $slice['revenue'];
            $weeks[$weekIndex]['orders'] += $slice['orders'];
        }

        foreach ($weeks as $index => $week) {
            $weeks[$index]['revenue'] = round($week['revenue'], 2);
        }
        ksort($weeks);

        return [
            'level' => 'month',
            'year' => $year,
            'month' => sprintf('%04d-%02d', $year, $month),
            'title' => 'Daily Revenue — '.$start->format('F Y'),
            'subtitle' => $daysInMonth.' days · click a week to drill deeper',
            'days' => $days,
            'weeks' => array_values($weeks),
            'revenue' => round($revenue, 2),
            'orders' => $orders,
            'average_order_value' => $this->averageOrderValue($revenue, $orders),
        ];
    }

    /**
     * Daily totals for one week of a month.
     *
     * Derived from {@see self::month()} so drilling into a week reuses the
     * month fetch the browser already made instead of hitting the database.
     *
     * @return array{
     *     level: 'week',
     *     year: int,
     *     month: string,
     *     week: int,
     *     title: string,
     *     subtitle: string,
     *     days: list<array{day: int, date: string, label: string, revenue: float, orders: int, week: int}>,
     *     revenue: float,
     *     orders: int,
     *     average_order_value: float
     * }
     */
    public function week(int $year, int $month, int $weekIndex): array
    {
        $monthly = $this->month($year, $month);

        $days = array_values(array_filter(
            $monthly['days'],
            fn (array $day): bool => $day['week'] === $weekIndex
        ));

        $revenue = array_sum(array_column($days, 'revenue'));
        $orders = array_sum(array_column($days, 'orders'));
        $weekMeta = collect($monthly['weeks'])->firstWhere('index', $weekIndex);
        $range = $days !== []
            ? 'Day '.reset($days)['day'].' to '.end($days)['day']
            : 'No days';

        return [
            'level' => 'week',
            'year' => $year,
            'month' => $monthly['month'],
            'week' => $weekIndex,
            'title' => 'Daily Breakdown — '.($weekMeta['label'] ?? 'Week '.($weekIndex + 1)),
            'subtitle' => $monthly['title'].' · '.$range,
            'days' => $days,
            'revenue' => round($revenue, 2),
            'orders' => $orders,
            'average_order_value' => $this->averageOrderValue($revenue, $orders),
        ];
    }

    /**
     * Completed-order totals across a date range, bucketed in PHP.
     *
     * Buckets are accumulated rather than keyed straight off each row: several
     * days collapse into one month bucket, so a plain key-by would keep only
     * the last day instead of their sum.
     *
     * @return Collection<string, array{revenue: float, orders: int}>
     */
    private function totalsBetween(CarbonImmutable $start, CarbonImmutable $end, string $bucket): Collection
    {
        $rows = Order::query()
            ->selectRaw('DATE(created_at) as day, COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders')
            ->where('status', self::REVENUE_STATUS)
            ->whereBetween('created_at', [$start, $end])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day')
            ->toBase()
            ->get();

        $totals = [];

        foreach ($rows as $row) {
            $key = CarbonImmutable::parse($row->day)->format($bucket);

            $totals[$key] ??= ['revenue' => 0.0, 'orders' => 0];
            $totals[$key]['revenue'] += (float) $row->revenue;
            $totals[$key]['orders'] += (int) $row->orders;
        }

        return collect($totals);
    }

    private function averageOrderValue(float $revenue, int $orders): float
    {
        return $orders > 0 ? round($revenue / $orders, 2) : 0.0;
    }
}
