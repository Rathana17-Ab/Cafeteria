<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Counter\OrderQueue;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\OrderReadyNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The counter works from a screen left open on the pass, so the queue has to
 * keep itself current and has to enforce the same rules the HTTP route does.
 */
class CounterOrderQueueTest extends TestCase
{
    use RefreshDatabase;

    private function counter(): Counter
    {
        return Counter::create(['name' => 'Main Hall', 'slug' => 'main-hall']);
    }

    private function staff(Counter $counter): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $counter->users()->attach($user, ['role' => 'staff']);

        return $user;
    }

    private function order(Counter $counter, OrderStatus $status = OrderStatus::Pending): Order
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance' => 50000]);

        $order = Order::create([
            'user_id' => $user->id,
            'counter_id' => $counter->id,
            'total_amount' => 5000,
            'status' => $status,
        ]);

        return $order;
    }

    public function test_the_queue_polls(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSeeHtml('wire:poll.5s');
    }

    public function test_an_order_arriving_after_mount_shows_up_without_a_reload(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $component = Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSee('Nothing waiting');

        // Placed while the screen sits open.
        $order = $this->order($counter);

        $component->call('$refresh')
            ->assertSee($order->reference_no)
            ->assertSee('A new order just came in.');
    }

    public function test_settled_orders_leave_the_queue(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $order = $this->order($counter);

        $component = Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSee($order->reference_no);

        $order->update(['status' => OrderStatus::Completed]);

        $component->call('$refresh')->assertDontSee($order->reference_no);
    }

    public function test_another_counters_orders_are_not_shown(): void
    {
        $mine = $this->counter();
        $theirs = Counter::create(['name' => 'Annex', 'slug' => 'annex']);

        $this->actingAs($this->staff($mine));

        $theirOrder = $this->order($theirs);

        Livewire::test(OrderQueue::class, ['counter' => $mine])
            ->assertDontSee($theirOrder->reference_no);
    }

    public function test_advancing_an_order_moves_it_and_notifies_the_student(): void
    {
        Notification::fake();

        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $order = $this->order($counter, OrderStatus::Preparing);

        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->call('advance', $order->id, OrderStatus::Ready->value);

        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);

        Notification::assertSentTo(
            $order->user,
            OrderReadyNotification::class
        );
    }

    public function test_an_illegal_transition_is_refused_from_the_live_view(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $order = $this->order($counter, OrderStatus::Completed);

        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->call('advance', $order->id, OrderStatus::Preparing->value);

        // The live endpoint must not be a way around the transition rules.
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_a_settled_order_offers_no_further_transitions(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $this->order($counter, OrderStatus::Completed);

        // Nothing is actionable once an order has settled, so it leaves the
        // queue entirely rather than sitting there with dead buttons.
        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSee('Nothing waiting')
            ->assertDontSeeHtml('wire:click="advance(');
    }

    public function test_a_preparing_order_offers_only_the_next_steps(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $order = $this->order($counter, OrderStatus::Preparing);

        // Asserted on the button targets rather than the visible text: the
        // status badge also says "Preparing", so the label alone proves nothing.
        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSeeHtml("wire:click=\"advance({$order->id}, 'ready')\"")
            ->assertSeeHtml("wire:click=\"advance({$order->id}, 'cancelled')\"")
            // Backwards is the move that must never be offered.
            ->assertDontSeeHtml("wire:click=\"advance({$order->id}, 'pending')\"")
            ->assertDontSeeHtml("wire:click=\"advance({$order->id}, 'preparing')\"");
    }

    public function test_cash_due_orders_require_cash_confirmation_before_completing_in_live_queue(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $order = $this->order($counter, OrderStatus::Ready);
        $order->forceFill([
            'payment_method' => 'counter_cash',
            'payment_status' => Order::PAYMENT_CASH_DUE,
        ])->save();

        $component = Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSee('Cash Due')
            ->assertSeeHtml("wire:click=\"confirmCash({$order->id})\"")
            ->call('advance', $order->id, OrderStatus::Completed->value)
            ->assertDispatched('toast');

        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);

        $component->call('confirmCash', $order->id)
            ->call('advance', $order->id, OrderStatus::Completed->value);

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame(OrderStatus::Completed, $order->status);
    }

    public function test_counter_order_detail_and_live_queue_render_item_price_customizations_and_notes(): void
    {
        $counter = $this->counter();
        $staff = $this->staff($counter);
        $this->actingAs($staff);

        $category = Category::create(['name' => 'Soups & Stews']);

        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Tom Yum',
            'price' => 6500,
            'counter_id' => $counter->id,
            'is_available' => true,
        ]);

        $order = $this->order($counter, OrderStatus::Pending);
        $order->forceFill([
            'total_amount' => 6030,
            'discount_amount' => 670,
            'promo_code' => 'CAMPUS10',
            'notes' => 'Extra napkins please',
        ])->save();

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
            'price' => 6700,
            'customizations' => [
                'portion' => 'large',
                'spice' => 'hot',
                'addons' => ['extra_sauce'],
            ],
        ]);

        $this->assertSame('$67.00', $orderItem->formatted_price);

        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSee('Large Portion · Hot Spice · Extra Sauce')
            ->assertSee('Extra napkins please');

        $this->get(route('counter.orders.show', [$counter, $order]))
            ->assertOk()
            ->assertSee("Order #{$order->id}")
            ->assertSee('$67.00 each')
            ->assertSee('Large Portion')
            ->assertSee('Hot Spice')
            ->assertSee('Extra Sauce')
            ->assertSee('Extra napkins please')
            ->assertSee('-$6.70');
    }

    public function test_unpaid_khqr_orders_stay_hidden_and_filter_switches_do_not_falsely_announce(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $visiblePending = $this->order($counter, OrderStatus::Pending);
        $visibleReady = $this->order($counter, OrderStatus::Ready);

        $unpaidKhqr = $this->order($counter, OrderStatus::Pending);
        $unpaidKhqr->forceFill([
            'payment_method' => 'khqr_demo',
            'payment_status' => Order::PAYMENT_AWAITING,
        ])->save();

        Livewire::test(OrderQueue::class, ['counter' => $counter])
            ->assertSee($visiblePending->reference_no)
            ->assertSee($visibleReady->reference_no)
            ->assertDontSee($unpaidKhqr->reference_no)
            ->assertDontSee('A new order just came in.')
            ->set('statusFilter', OrderStatus::Ready->value)
            ->assertSee($visibleReady->reference_no)
            ->assertDontSee($visiblePending->reference_no)
            ->assertDontSee('A new order just came in.')
            ->set('statusFilter', '')
            ->assertDontSee('A new order just came in.');
    }

    public function test_dashboard_summary_endpoint_returns_live_kpi_json(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $completed = $this->order($counter, OrderStatus::Completed);
        $pending = $this->order($counter, OrderStatus::Pending);

        $this->getJson(route('counter.dashboard', [$counter, 'summary' => 1]))
            ->assertOk()
            ->assertJsonPath('in_flight', 1)
            ->assertJsonPath('stats.pending_orders', 1)
            ->assertJsonPath('formatted.today_revenue', '$50.00')
            ->assertSee($completed->reference_no);
    }

    public function test_counter_orders_index_filters_by_slot_status_and_sort_with_kpis(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $pendingAsap = $this->order($counter, OrderStatus::Pending);
        $pendingAsap->forceFill(['pickup_slot' => 'asap', 'total_amount' => 1200])->save();

        $readySlot = $this->order($counter, OrderStatus::Ready);
        $readySlot->forceFill(['pickup_slot' => '12:00', 'total_amount' => 4500])->save();

        $this->get(route('counter.orders.index', [$counter, 'slot' => '12:00', 'status' => 'ready', 'sort' => 'highest']))
            ->assertOk()
            ->assertSee('Orders Processing & Ledger')
            ->assertSee($readySlot->reference_no)
            ->assertDontSee($pendingAsap->reference_no);
    }

    public function test_counter_menu_items_index_filters_and_json_stock_toggle(): void
    {
        $counter = $this->counter();
        $this->actingAs($this->staff($counter));

        $category = Category::create(['name' => 'Noodles', 'slug' => 'noodles']);

        $availableDish = MenuItem::create([
            'counter_id' => $counter->id,
            'category_id' => $category->id,
            'name' => 'Spicy Beef Noodle',
            'price' => 500,
            'is_available' => true,
        ]);
        $soldOutDish = MenuItem::create([
            'counter_id' => $counter->id,
            'category_id' => $category->id,
            'name' => 'Smoked Duck Ramen',
            'price' => 750,
            'is_available' => false,
        ]);

        $this->get(route('counter.menu-items.index', [$counter, 'stock' => 'sold_out', 'search' => 'Smoked']))
            ->assertOk()
            ->assertSee('Smoked Duck Ramen')
            ->assertDontSee($availableDish->name);

        $this->postJson(route('counter.menu-items.toggle', [$counter, $soldOutDish]))
            ->assertOk()
            ->assertJsonPath('is_available', true);

        $this->assertTrue((bool) $soldOutDish->fresh()->is_available);
    }

    public function test_counter_staff_index_filters_by_role_and_supports_cards_view(): void
    {
        $counter = $this->counter();
        $admin = User::factory()->create(['name' => 'Alice Counter Admin', 'email_verified_at' => now()]);
        $otherAdmin = User::factory()->create(['name' => 'Charlie Other Admin', 'email_verified_at' => now()]);
        $staff = User::factory()->create(['name' => 'Bob Kitchen Helper', 'email_verified_at' => now()]);
        $counter->users()->attach($admin->id, ['role' => 'admin']);
        $counter->users()->attach($otherAdmin->id, ['role' => 'admin']);
        $counter->users()->attach($staff->id, ['role' => 'staff']);

        $this->actingAs($admin);

        $this->get(route('counter.users.index', [$counter, 'role' => 'staff', 'search' => 'Bob', 'view' => 'cards']))
            ->assertOk()
            ->assertSee('Staff Management')
            ->assertSee('Bob Kitchen Helper')
            ->assertDontSee('Charlie Other Admin');
    }
}
