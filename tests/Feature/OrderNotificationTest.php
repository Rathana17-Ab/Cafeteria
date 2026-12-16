<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientFunds;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderReadyNotification;
use App\Notifications\WalletTransactionNotification;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The counter workflow is only useful if the student finds out about it, so
 * these cover the two moments worth telling someone about: paying, and the food
 * being ready.
 */
class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $balance = 100000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    private function item(int $price = 5000): MenuItem
    {
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);

        return MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => $price,
            'is_available' => true,
        ]);
    }

    public function test_placing_an_order_notifies_the_student(): void
    {
        Notification::fake();

        $user = $this->customer();
        $order = app(OrderService::class)->place($user, [$this->item()->id => 2]);

        Notification::assertSentTo($user, OrderPlacedNotification::class);
        Notification::assertSentTo(
            $user,
            OrderPlacedNotification::class,
            fn (OrderPlacedNotification $n): bool => $n->order->is($order)
        );
    }

    public function test_a_refused_order_notifies_nobody(): void
    {
        Notification::fake();

        $user = $this->customer(balance: 10);

        try {
            app(OrderService::class)->place($user, [$this->item(5000)->id => 1]);
        } catch (InsufficientFunds) {
            // expected
        }

        // A rolled-back order must not leave a student holding a confirmation
        // for an order that does not exist.
        Notification::assertNothingSent();
    }

    public function test_marking_an_order_ready_notifies_the_student_with_the_counter(): void
    {
        Notification::fake();

        $user = $this->customer();
        $counter = Counter::create(['name' => 'Main Hall', 'slug' => 'main-hall']);

        $order = app(OrderService::class)->place($user, [$this->item()->id => 1]);
        $order->update(['counter_id' => $counter->id]);

        app(OrderService::class)->transition($order->fresh(), OrderStatus::Preparing);
        app(OrderService::class)->transition($order->fresh(), OrderStatus::Ready);

        Notification::assertSentTo(
            $user,
            OrderReadyNotification::class,
            fn (OrderReadyNotification $n): bool => $n->order->is($order) && $n->counterName === 'Main Hall'
        );
    }

    public function test_other_transitions_are_quiet(): void
    {
        Notification::fake();

        $user = $this->customer();
        $order = app(OrderService::class)->place($user, [$this->item()->id => 1]);

        Notification::fake(); // ignore the placement notification
        app(OrderService::class)->transition($order->fresh(), OrderStatus::Preparing);
        app(OrderService::class)->transition($order->fresh(), OrderStatus::Completed);

        Notification::assertNotSentTo($user, OrderReadyNotification::class);
    }

    public function test_an_admin_top_up_notifies_the_student(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->forceFill(['is_admin' => true])->save();

        $user = $this->customer();

        $this->actingAs($admin->fresh())
            ->post(route('admin.users.adjust-wallet', $user), [
                'type' => 'credit',
                'amount' => 2500,
                'description' => 'Cash top up',
            ]);

        Notification::assertSentTo($user, WalletTransactionNotification::class);
    }

    public function test_notifications_are_recorded_for_the_notifications_page(): void
    {
        Notification::fake();

        $user = $this->customer();
        app(OrderService::class)->place($user, [$this->item()->id => 1]);

        // Queue notifications bypass the database channel when faked, so this
        // asserts the payload shape rather than a stored row.
        Notification::assertSentTo($user, OrderPlacedNotification::class, function (OrderPlacedNotification $n): bool {
            $payload = $n->toArray($n->order->user);

            return str_contains($payload['message'], 'ORD-')
                && $payload['url'] !== '';
        });
    }
}
