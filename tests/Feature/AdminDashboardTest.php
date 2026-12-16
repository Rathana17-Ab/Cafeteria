<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    public function test_admin_can_view_dashboard(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_non_admin_is_redirected_from_dashboard(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_excludes_cancelled_orders_from_revenue(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create(['email_verified_at' => now()]);

        Order::create(['user_id' => $user->id, 'total_amount' => 1000, 'status' => 'completed']);
        Order::create(['user_id' => $user->id, 'total_amount' => 5000, 'status' => 'cancelled']);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();

        $stats = $response->viewData('stats');

        // total_amount is stored in cents; the view divides by 100 for display.
        $this->assertSame(1000.0, (float) $stats['total_revenue']);
        $this->assertSame(2, $stats['total_orders']);
        $this->assertSame(1, $stats['completed_orders']);
        $this->assertSame(1, $stats['cancelled_orders']);
    }

    public function test_order_statuses_cover_every_status_even_when_zero(): void
    {
        $this->actingAs($this->admin());

        $statuses = $this->get(route('admin.dashboard'))->viewData('orderStatuses');

        $this->assertSame(
            ['pending', 'preparing', 'ready', 'completed', 'cancelled'],
            $statuses->keys()->all()
        );
        $this->assertSame(0, $statuses->sum());
    }

    public function test_dashboard_renders_with_empty_database(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('0 lifetime orders', false)
            ->assertSee('No orders currently preparing', false);
    }

    public function test_order_walks_the_full_counter_flow(): void
    {
        $this->actingAs($this->admin());
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => 1000,
            'status' => 'pending',
        ]);

        foreach (['preparing', 'ready', 'completed'] as $status) {
            $this->put(route('admin.orders.update-status', $order), ['status' => $status])
                ->assertRedirect();

            $this->assertSame(OrderStatus::from($status), $order->fresh()->status);
        }
    }

    public function test_a_settled_order_cannot_be_reopened(): void
    {
        $this->actingAs($this->admin());
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => 1000,
            'status' => 'completed',
        ]);

        // Money has changed hands and the food has gone; the order is history.
        $this->put(route('admin.orders.update-status', $order), ['status' => 'preparing'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_an_order_cannot_move_backwards(): void
    {
        $this->actingAs($this->admin());
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => 1000,
            'status' => 'preparing',
        ]);

        $this->put(route('admin.orders.update-status', $order), ['status' => 'pending'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
    }

    public function test_invalid_order_status_is_rejected(): void
    {
        $this->actingAs($this->admin());
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => 1000,
            'status' => 'pending',
        ]);

        $this->put(route('admin.orders.update-status', $order), ['status' => 'refunded'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_popular_items_renders_without_orders(): void
    {
        $this->actingAs($this->admin());
        MenuItem::create([
            'category_id' => Category::create(['name' => 'Mains'])->id,
            'name' => 'Test Dish',
            'price' => 1500,
            'is_available' => true,
        ]);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Test Dish');
    }

    public function test_order_search_does_not_bypass_status_filter(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'name' => 'Zaphod Beeblebrox',
            'email' => 'zaphod@example.com',
        ]);

        $cancelled = Order::create(['user_id' => $user->id, 'total_amount' => 1000, 'status' => 'cancelled']);
        $pending = Order::create(['user_id' => $user->id, 'total_amount' => 2000, 'status' => 'pending']);

        // Both orders match "Zaphod"; the status filter must still be applied.
        $orders = $this->get(route('admin.orders.index', ['status' => 'pending', 'search' => 'Zaphod']))
            ->viewData('orders');

        $ids = $orders->pluck('id')->all();

        $this->assertContains($pending->id, $ids);
        $this->assertNotContains($cancelled->id, $ids);

        // And the numeric-id branch must not bypass the filter either.
        $byIdResponse = $this->get(route('admin.orders.index', ['status' => 'pending', 'search' => (string) $cancelled->id]));
        $byIdResponse->assertOk();

        $this->assertNotContains($cancelled->id, $byIdResponse->viewData('orders')->pluck('id')->all());
    }

    public function test_counter_search_does_not_bypass_status_filter(): void
    {
        $this->actingAs($this->admin());

        Counter::create([
            'name' => 'Grill Station',
            'slug' => 'grill-station',
            'status' => 'active',
        ]);
        Counter::create([
            'name' => 'Cold Drinks',
            'slug' => 'cold-drinks',
            'status' => 'inactive',
        ]);

        $counters = $this->get(route('admin.counters.index', ['status' => 'inactive', 'search' => 'Grill']))
            ->viewData('counters');

        $this->assertSame(0, $counters->total());
    }
}
