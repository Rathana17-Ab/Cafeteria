<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampusOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function student(int $balance = 50000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    public function test_multi_counter_checkout_splits_cart_into_parallel_station_tickets(): void
    {
        $student = $this->student(50000);
        $cat = Category::create(['name' => 'Food', 'slug' => 'food']);

        $drinks = Counter::create(['name' => 'Drinks & Cafe', 'slug' => 'drinks', 'location' => 'Hall A']);
        $grill = Counter::create(['name' => 'Grill Station', 'slug' => 'grill', 'location' => 'Hall B']);

        $coffee = MenuItem::create([
            'category_id' => $cat->id,
            'counter_id' => $drinks->id,
            'name' => 'Iced Coffee',
            'price' => 250,
            'is_available' => true,
        ]);

        $rice = MenuItem::create([
            'category_id' => $cat->id,
            'counter_id' => $grill->id,
            'name' => 'Pork Rice',
            'price' => 450,
            'is_available' => true,
        ]);

        $response = $this->actingAs($student)
            ->withSession(['cart' => [$coffee->id => 2, $rice->id => 1]])
            ->post(route('orders.store'), [
                'pickup_slot' => '12:00',
                'notes' => 'Less ice please',
            ]);

        $response->assertRedirect(route('orders.index'));

        $orders = Order::where('user_id', $student->id)->orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertSame([$drinks->id, $grill->id], $orders->pluck('counter_id')->all());
        $this->assertSame(['12:00', '12:00'], $orders->pluck('pickup_slot')->all());
        $this->assertSame(['Less ice please', 'Less ice please'], $orders->pluck('notes')->all());
        $this->assertSame(50000.0 - (500 + 450), (float) $student->wallet()->first()->balance);
    }

    public function test_student_live_queue_endpoint_reports_orders_ahead_and_forbids_other_users(): void
    {
        $first = $this->student();
        $second = $this->student();
        $counter = Counter::create(['name' => 'Main Grill', 'slug' => 'main-grill', 'location' => 'West Wing']);

        $firstOrder = Order::create([
            'user_id' => $first->id,
            'counter_id' => $counter->id,
            'total_amount' => 1000,
            'status' => OrderStatus::Preparing,
            'pickup_slot' => 'asap',
        ]);

        $secondOrder = Order::create([
            'user_id' => $second->id,
            'counter_id' => $counter->id,
            'total_amount' => 1000,
            'status' => OrderStatus::Pending,
            'pickup_slot' => '12:00',
        ]);

        $this->actingAs($second)
            ->getJson(route('orders.live', $secondOrder))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('counter_name', 'Main Grill')
            ->assertJsonPath('counter_location', 'West Wing')
            ->assertJsonPath('pickup_slot_label', '12:00 PM Lunch')
            ->assertJsonPath('orders_ahead', 1)
            ->assertJsonPath('can_cancel', true);

        $this->actingAs($first)
            ->getJson(route('orders.live', $secondOrder))
            ->assertForbidden();

        // Once first order completes, second has 0 ahead.
        $firstOrder->update(['status' => OrderStatus::Completed]);

        $this->actingAs($second)
            ->getJson(route('orders.live', $secondOrder))
            ->assertOk()
            ->assertJsonPath('orders_ahead', 0);
    }

    public function test_student_can_cancel_pending_order_for_refund_but_not_preparing_order(): void
    {
        $student = $this->student(10000);
        $cat = Category::create(['name' => 'Bowls', 'slug' => 'bowls']);
        $counter = Counter::create(['name' => 'Noodle Bar', 'slug' => 'noodle-bar']);
        $dish = MenuItem::create([
            'category_id' => $cat->id,
            'counter_id' => $counter->id,
            'name' => 'Beef Noodle',
            'price' => 3000,
            'is_available' => true,
        ]);

        $order = app(OrderService::class)->place($student, [$dish->id => 1]);
        $this->assertSame(7000.0, (float) $student->wallet()->first()->balance);

        // Pending order cancels and refunds wallet.
        $this->actingAs($student)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10000.0, (float) $student->wallet()->first()->balance);

        // A preparing order cannot be cancelled by the student.
        $orderTwo = app(OrderService::class)->place($student, [$dish->id => 1]);
        app(OrderService::class)->transition($orderTwo->fresh(), OrderStatus::Preparing);

        $this->actingAs($student)
            ->post(route('orders.cancel', $orderTwo))
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Preparing, $orderTwo->fresh()->status);
    }

    public function test_pickup_board_api_includes_counter_location_and_pickup_slot(): void
    {
        $student = $this->student();
        $counter = Counter::create(['name' => 'Drinks & Cafe', 'slug' => 'drinks-cafe', 'location' => 'Atrium']);

        $order = Order::create([
            'user_id' => $student->id,
            'counter_id' => $counter->id,
            'total_amount' => 500,
            'status' => OrderStatus::Ready,
            'pickup_slot' => '14:30',
        ]);

        $this->getJson(route('api.pickup-board'))
            ->assertOk()
            ->assertJsonFragment([
                'ref' => $order->reference_no,
                'counter' => 'Drinks & Cafe',
                'location' => 'Atrium',
                'pickup_slot' => '02:30 PM Break',
            ]);
    }
}
