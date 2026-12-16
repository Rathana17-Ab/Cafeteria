<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Reports are the numbers somebody makes a decision on, so the two things worth
 * guarding are what counts as revenue and what the time window covers.
 */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function item(string $name, int $price = 5000): MenuItem
    {
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);

        return MenuItem::create([
            'category_id' => $category->id,
            'name' => $name,
            'price' => $price,
            'is_available' => true,
        ]);
    }

    private function order(OrderStatus $status, int $total, string $day = '2026-05-04'): Order
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => $total,
            'status' => $status,
        ]);

        $order->forceFill(['created_at' => CarbonImmutable::parse($day)->setTime(12, 0)])->save();

        return $order->fresh();
    }

    private function window(): array
    {
        return [CarbonImmutable::parse('2026-05-01'), CarbonImmutable::parse('2026-05-31')];
    }

    public function test_guests_and_non_admins_cannot_reach_reports(): void
    {
        $this->get(route('admin.reports'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.reports'))
            ->assertForbidden();
    }

    public function test_an_admin_sees_the_report(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reports', ['range' => 'year']))
            ->assertOk()
            ->assertSee('Revenue per day');
    }

    public function test_the_report_defaults_to_the_last_thirty_days(): void
    {
        // A fresh visit with no query string: no period chosen, so the
        // default preset decides the window and marks itself in the filter.
        $label = CarbonImmutable::today()->subDays(29)->format('j M Y')
            .' – '.CarbonImmutable::today()->format('j M Y');

        $this->actingAs($this->admin())
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Showing '.$label)
            ->assertSee('value="month" selected', false);
    }

    public function test_an_explicit_period_still_overrides_the_default(): void
    {
        $label = CarbonImmutable::today()->format('j M Y')
            .' – '.CarbonImmutable::today()->format('j M Y');

        $this->actingAs($this->admin())
            ->get(route('admin.reports', ['range' => 'today']))
            ->assertOk()
            ->assertSee('Showing '.$label);
    }

    public function test_revenue_counts_completed_orders_only(): void
    {
        $service = app(ReportService::class);
        [$from, $to] = $this->window();

        $service->summary($from, $to); // warm nothing; just assert isolation below

        $this->order(OrderStatus::Completed, 10000);
        $this->order(OrderStatus::Cancelled, 99000);

        $summary = $service->summary($from, $to);

        // A cancelled order was paid for and then refunded, so counting it would
        // overstate trading by an order of magnitude.
        $this->assertSame(1, $summary['orders']);
        $this->assertSame(10000.0, $summary['revenue']);
        $this->assertSame(1, $summary['cancelled']);
    }

    public function test_orders_outside_the_window_are_excluded(): void
    {
        $this->order(OrderStatus::Completed, 10000, '2026-05-10');
        $this->order(OrderStatus::Completed, 77000, '2026-01-10');

        $summary = app(ReportService::class)->summary(...$this->window());

        $this->assertSame(1, $summary['orders']);
        $this->assertSame(10000.0, $summary['revenue']);
    }

    public function test_average_order_value_is_zero_without_sales(): void
    {
        $summary = app(ReportService::class)->summary(...$this->window());

        $this->assertSame(0.0, $summary['average_order_value']);
        $this->assertSame(0, $summary['orders']);
    }

    public function test_daily_revenue_is_bucketed_by_day(): void
    {
        $this->order(OrderStatus::Completed, 10000, '2026-05-04');
        $this->order(OrderStatus::Completed, 2500, '2026-05-04');
        $this->order(OrderStatus::Completed, 7000, '2026-05-06');

        $daily = app(ReportService::class)->dailyRevenue(...$this->window());

        $this->assertSame(12500.0, $daily['2026-05-04']['revenue']);
        $this->assertSame(2, $daily['2026-05-04']['orders']);
        $this->assertSame(7000.0, $daily['2026-05-06']['revenue']);
    }

    public function test_monthly_growth_reports_null_for_the_first_month(): void
    {
        $this->order(OrderStatus::Completed, 10000, '2026-05-04');

        $series = app(ReportService::class)->monthlyGrowth(...$this->window());

        $this->assertCount(1, $series);
        // Growth against nothing is not a percentage.
        $this->assertNull($series[0]['growth']);
    }

    public function test_monthly_growth_compares_against_the_previous_month(): void
    {
        $this->order(OrderStatus::Completed, 10000, '2026-05-04');
        $this->order(OrderStatus::Completed, 15000, '2026-04-04');

        // Both months have to sit inside the window to be compared.
        $series = app(ReportService::class)->monthlyGrowth(
            CarbonImmutable::parse('2026-04-01'),
            CarbonImmutable::parse('2026-05-31'),
        );

        $this->assertNull($series[0]['growth']);
        // 10000 up from 15000 is a fall of a third.
        $this->assertSame(-33.3, $series[1]['growth']);
    }

    public function test_top_items_rank_by_quantity(): void
    {
        $popular = $this->item('Pad Thai', 7000);
        $sides = $this->item('Spring Rolls', 3000);

        $order = $this->order(OrderStatus::Completed, 50000);
        $order->items()->create(['menu_item_id' => $sides->id, 'quantity' => 10, 'price' => 3000]);
        $order->items()->create(['menu_item_id' => $popular->id, 'quantity' => 2, 'price' => 7000]);

        $top = app(ReportService::class)->topItems(...$this->window());

        $this->assertSame('Spring Rolls', $top->first()['name']);
        $this->assertSame(10, $top->first()['quantity']);
        $this->assertSame(30000.0, $top->first()['revenue']);
    }

    public function test_revenue_by_hour_reports_the_hours_that_traded(): void
    {
        $this->order(OrderStatus::Completed, 10000);

        $hours = app(ReportService::class)->revenueByHour(...$this->window());

        // Only trading hours are returned; the report fills in the quiet ones.
        $this->assertCount(1, $hours);
        $this->assertSame(12, $hours[0]['hour']);
        $this->assertSame(10000.0, $hours[0]['revenue']);
    }

    public function test_csv_export_is_offered(): void
    {
        $this->order(OrderStatus::Completed, 10000);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.reports.export', ['range' => 'month', 'format' => 'csv']));

        $response->assertOk();

        $this->assertMatchesRegularExpression(
            '/filename="?orders-\d{4}-\d{2}-\d{2}-\d{4}-\d{2}-\d{2}\.csv"?/',
            (string) $response->headers->get('content-disposition'),
        );
        $this->assertStringContainsString('Reference', $response->streamedContent());
    }

    public function test_pdf_export_is_offered(): void
    {
        $this->order(OrderStatus::Completed, 10000);

        $this->actingAs($this->admin())
            ->get(route('admin.reports.export', ['range' => 'month', 'format' => 'pdf']))
            ->assertOk();
    }

    public function test_xlsx_export_is_offered(): void
    {
        $this->order(OrderStatus::Completed, 10000);

        $this->actingAs($this->admin())
            ->get(route('admin.reports.export', ['range' => 'month', 'format' => 'xlsx']))
            ->assertOk();
    }

    /**
     * The export borrows a higher memory ceiling for the sheet build and must
     * hand back exactly what it was given. Handing it to ini_restore() instead
     * rewinds to the value the process started with, so one export mid-suite
     * would drop every later test back to php.ini's 128M — and the next test
     * to allocate seriously would run the whole run out of memory.
     */
    public function test_an_export_returns_the_memory_limit_it_was_given(): void
    {
        $this->order(OrderStatus::Completed, 10000);

        $before = (string) ini_get('memory_limit');
        ini_set('memory_limit', '768M');

        try {
            $this->actingAs($this->admin())
                ->get(route('admin.reports.export', ['range' => 'month', 'format' => 'xlsx']))
                ->assertOk();

            $this->assertSame(
                '768M',
                ini_get('memory_limit'),
                'The export must restore the caller\'s limit, not the process-start one.'
            );
        } finally {
            ini_set('memory_limit', $before);
        }
    }

    public function test_an_unknown_format_is_not_routable(): void
    {
        // The route constrains the segment, so this must not resolve at all.
        $this->actingAs($this->admin())
            ->get('/admin/reports/docx')
            ->assertNotFound();
    }

    public function test_a_backwards_range_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reports', ['from' => '2026-05-10', 'to' => '2026-05-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_custom_date_and_dimensional_filters_scope_reports_and_show_clear_all(): void
    {
        $this->order(OrderStatus::Completed, 12000, '2026-05-05');
        $this->order(OrderStatus::Completed, 8000, '2026-04-01');

        $this->actingAs($this->admin())
            ->get(route('admin.reports', [
                'from' => '2026-05-01',
                'to' => '2026-05-10',
                'payment_method' => 'wallet',
            ]))
            ->assertOk()
            ->assertSee('Showing 1 May 2026 – 10 May 2026')
            ->assertSee('Custom Range')
            ->assertSee('data-date-range-picker', false)
            ->assertSee('May 1, 2026 – May 10, 2026')
            ->assertSee('Clear all');
    }

    public function test_to_only_date_filter_clamps_preset_start_so_window_is_never_inverted(): void
    {
        $pastDay = CarbonImmutable::today()->subDays(5)->toDateString();
        $this->order(OrderStatus::Completed, 9000, $pastDay);

        $expectedLabel = CarbonImmutable::parse($pastDay)->format('j M Y')
            .' – '.CarbonImmutable::parse($pastDay)->format('j M Y');

        $this->actingAs($this->admin())
            ->get(route('admin.reports', ['range' => 'today', 'to' => $pastDay]))
            ->assertOk()
            ->assertSee('Showing '.$expectedLabel)
            ->assertSee('$90.00');
    }
}
