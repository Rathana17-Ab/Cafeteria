<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnalyticsEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function orderOn(string $date, int $cents = 1000, string $status = 'completed'): void
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => $cents,
            'status' => $status,
        ]);
        $order->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('admin.analytics', ['level' => 'year', 'year' => 2026]))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.analytics', ['level' => 'year', 'year' => 2026]))
            ->assertForbidden();
    }

    public function test_year_level_returns_twelve_months(): void
    {
        $this->orderOn('2026-04-04 10:00:00', 7000);

        $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', ['level' => 'year', 'year' => 2026]))
            ->assertOk()
            ->assertJsonPath('level', 'year')
            ->assertJsonPath('revenue', 7000)
            ->assertJsonPath('orders', 1)
            ->assertJsonCount(12, 'months')
            ->assertJsonPath('months.3.revenue', 7000);
    }

    public function test_month_level_returns_days_and_weeks(): void
    {
        $this->orderOn('2026-06-09 10:00:00', 2500);

        $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', ['level' => 'month', 'year' => 2026, 'month' => 6]))
            ->assertOk()
            ->assertJsonPath('level', 'month')
            ->assertJsonPath('month', '2026-06')
            ->assertJsonCount(30, 'days')
            ->assertJsonPath('days.8.day', 9)
            ->assertJsonPath('days.8.revenue', 2500);
    }

    public function test_week_level_narrows_to_the_requested_week(): void
    {
        $this->orderOn('2026-06-09 10:00:00', 2500);
        $this->orderOn('2026-06-20 10:00:00', 3500);

        $month = $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', ['level' => 'month', 'year' => 2026, 'month' => 6]))
            ->json();

        $targetWeek = collect($month['days'])->firstWhere('day', 20)['week'];

        $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', [
                'level' => 'week',
                'year' => 2026,
                'month' => 6,
                'week' => $targetWeek,
            ]))
            ->assertOk()
            ->assertJsonPath('level', 'week')
            ->assertJsonPath('week', $targetWeek)
            ->assertJsonPath('revenue', 3500)
            ->assertJsonPath('orders', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloadProvider(): array
    {
        return [
            'missing level' => [['year' => 2026], 'level'],
            'unknown level' => [['level' => 'decade', 'year' => 2026], 'level'],
            'missing year' => [['level' => 'year'], 'year'],
            'year too small' => [['level' => 'year', 'year' => 1999], 'year'],
            'year too large' => [['level' => 'year', 'year' => 2101], 'year'],
            'month out of range' => [['level' => 'month', 'year' => 2026, 'month' => 13], 'month'],
            'month missing for week' => [['level' => 'week', 'year' => 2026, 'week' => 0], 'month'],
            'week missing' => [['level' => 'week', 'year' => 2026, 'month' => 6], 'week'],
            'week out of range' => [['level' => 'week', 'year' => 2026, 'month' => 6, 'week' => 9], 'week'],
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidPayloadProvider')]
    public function test_invalid_payloads_are_rejected(array $query, string $field): void
    {
        $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', $query))
            ->assertStatus(422)
            ->assertJsonValidationErrors($field);
    }

    public function test_response_excludes_cancelled_revenue(): void
    {
        $this->orderOn('2026-08-01 10:00:00', 5000, 'cancelled');
        $this->orderOn('2026-08-02 10:00:00', 1500, 'completed');

        $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', ['level' => 'month', 'year' => 2026, 'month' => 8]))
            ->assertOk()
            ->assertJsonPath('revenue', 1500)
            ->assertJsonPath('orders', 1);
    }

    public function test_money_is_returned_in_minor_units(): void
    {
        $this->orderOn('2026-09-12 10:00:00', 4999);

        $payload = $this->actingAs($this->admin())
            ->getJson(route('admin.analytics', ['level' => 'month', 'year' => 2026, 'month' => 9]))
            ->json();

        // The service stays free of presentation concerns; formatting happens
        // at the edge, so raw cents must survive the wire.
        $this->assertEqualsWithDelta(4999.0, $payload['revenue'], 0.001);
        $this->assertEqualsWithDelta(4999.0, $payload['average_order_value'], 0.001);
    }
}
