<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Notifications\WalletTransactionNotification;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Cancelling gives the money back.
 *
 * The student was charged when the order was placed, so a cancelled order that
 * keeps its charge is a student paying for food they never received. These lock
 * that down, including the case that is easy to get wrong: cancelling twice.
 */
class OrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $balance = 100000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    private function place(User $user, int $price = 5000, int $quantity = 2): Order
    {
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);
        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => $price,
            'is_available' => true,
        ]);

        return app(OrderService::class)->place($user, [$item->id => $quantity]);
    }

    public function test_cancelling_returns_the_money(): void
    {
        $user = $this->customer();
        $order = $this->place($user);

        $this->assertSame(90000.0, (float) $user->wallet()->first()->balance);

        app(OrderService::class)->transition($order->fresh(), OrderStatus::Cancelled);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        // Back to the full starting balance: nothing lost, nothing gained.
        $this->assertSame(100000.0, (float) $user->wallet()->first()->balance);
    }

    public function test_the_refund_is_written_to_the_ledger(): void
    {
        $user = $this->customer();
        $order = $this->place($user);

        app(OrderService::class)->transition($order->fresh(), OrderStatus::Cancelled);

        $refund = WalletTransaction::where('type', WalletTransactionType::Credit)->sole();

        $this->assertSame(10000.0, (float) $refund->amount);
        $this->assertSame($order->reference_no, $refund->reference);
        $this->assertSame(90000.0, (float) $refund->balance_before);
        $this->assertSame(100000.0, (float) $refund->balance_after);
    }

    public function test_cancelling_twice_does_not_pay_twice(): void
    {
        $user = $this->customer();
        $order = $this->place($user);

        $service = app(OrderService::class);
        $service->transition($order->fresh(), OrderStatus::Cancelled);

        // Cancelled is settled, so the second attempt is refused outright.
        $this->assertFalse($service->transition($order->fresh(), OrderStatus::Cancelled));

        $this->assertSame(100000.0, (float) $user->wallet()->first()->balance);
        $this->assertSame(1, WalletTransaction::where('type', WalletTransactionType::Credit)->count());
    }

    public function test_a_forced_second_cancellation_still_refunds_only_once(): void
    {
        $user = $this->customer();
        $order = $this->place($user);

        $service = app(OrderService::class);
        $service->transition($order->fresh(), OrderStatus::Cancelled);

        // Even if the status is somehow pushed back to in-flight and cancelled
        // again, the ledger must not record a second payout.
        $order->forceFill(['status' => OrderStatus::Preparing])->save();
        $service->transition($order->fresh(), OrderStatus::Cancelled);

        $this->assertSame(100000.0, (float) $user->wallet()->first()->balance);
        $this->assertSame(1, WalletTransaction::where('type', WalletTransactionType::Credit)->count());
    }

    public function test_cancelling_from_ready_still_refunds(): void
    {
        $user = $this->customer();
        $order = $this->place($user);

        $service = app(OrderService::class);
        $service->transition($order->fresh(), OrderStatus::Preparing);
        $service->transition($order->fresh(), OrderStatus::Ready);
        $service->transition($order->fresh(), OrderStatus::Cancelled);

        $this->assertSame(100000.0, (float) $user->wallet()->first()->balance);
    }

    public function test_an_unpaid_order_has_nothing_to_refund(): void
    {
        $user = $this->customer();
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);

        // An order recorded by hand has never been charged.
        $order = Order::create([
            'user_id' => $user->id,
            'total_amount' => 999900,
            'status' => OrderStatus::Pending,
        ]);

        app(OrderService::class)->transition($order->fresh(), OrderStatus::Cancelled);

        $this->assertSame(100000.0, (float) $user->wallet()->first()->balance);
        $this->assertSame(0, WalletTransaction::where('type', WalletTransactionType::Credit)->count());
    }

    public function test_the_student_is_told_about_the_refund(): void
    {
        Notification::fake();

        $user = $this->customer();
        $order = $this->place($user);

        Notification::fake(); // ignore the placement notification

        app(OrderService::class)->transition($order->fresh(), OrderStatus::Cancelled);

        Notification::assertSentTo($user, WalletTransactionNotification::class);
    }

    public function test_a_refund_does_not_disturb_completed_orders(): void
    {
        $user = $this->customer();
        $order = $this->place($user);

        app(OrderService::class)->transition($order->fresh(), OrderStatus::Completed);

        // Completed is settled and cannot be cancelled, so the money stays taken.
        $this->assertFalse(app(OrderService::class)->transition($order->fresh(), OrderStatus::Cancelled));
        $this->assertSame(90000.0, (float) $user->wallet()->first()->balance);
    }
}
