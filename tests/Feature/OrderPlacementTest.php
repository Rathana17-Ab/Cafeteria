<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientFunds;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Placing an order is the one action that takes a student's money, so these
 * cover both halves of the promise: the order is created against the ledger
 * entry, or neither happens.
 */
class OrderPlacementTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $balance = 50000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    private function item(int $price = 5000, bool $available = true): MenuItem
    {
        // Created per call: each test gets a freshly migrated database, so a
        // cached category id would point at a row that no longer exists.
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);

        return MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => $price,
            'is_available' => $available,
        ]);
    }

    public function test_a_placed_order_waits_at_the_counter_rather_than_being_finished(): void
    {
        $user = $this->customer();
        $item = $this->item();

        $order = app(OrderService::class)->place($user, [$item->id => 2]);

        // Money is taken up front, but the food still has to be made, so the
        // order must not skip the counter queue.
        $this->assertSame(OrderStatus::Pending, $order->status);
    }

    public function test_every_order_carries_a_reference(): void
    {
        $user = $this->customer();
        $item = $this->item();

        $order = app(OrderService::class)->place($user, [$item->id => 1]);

        $this->assertMatchesRegularExpression('/^ORD-[A-Z0-9]{8}$/', $order->reference_no);
    }

    public function test_the_ledger_entry_points_at_the_order(): void
    {
        $user = $this->customer();
        $item = $this->item(5000);

        $order = app(OrderService::class)->place($user, [$item->id => 2]);

        $txn = WalletTransaction::sole();

        $this->assertSame(WalletTransactionType::Debit, $txn->type);
        $this->assertSame($order->reference_no, $txn->reference);
        $this->assertSame(10000.0, (float) $txn->amount);
    }

    public function test_the_ledger_records_both_sides_of_the_balance(): void
    {
        $user = $this->customer(50000);
        $item = $this->item(12500);

        app(OrderService::class)->place($user, [$item->id => 2]);

        $txn = WalletTransaction::sole();

        $this->assertSame(50000.0, (float) $txn->balance_before);
        $this->assertSame(25000.0, (float) $txn->balance_after);
        $this->assertSame(25000.0, (float) $user->wallet()->first()->balance);
    }

    public function test_an_unavailable_item_is_refused_and_nothing_is_charged(): void
    {
        $user = $this->customer();
        $item = $this->item(5000, available: false);

        try {
            app(OrderService::class)->place($user, [$item->id => 1]);
            $this->fail('Expected the unavailable item to be refused.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('Signature Bowl', $e->getMessage());
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(0, WalletTransaction::count());
        $this->assertSame(50000.0, (float) $user->wallet()->first()->balance);
    }

    public function test_an_unaffordable_order_leaves_no_trace(): void
    {
        $user = $this->customer(balance: 100);
        $item = $this->item(5000);

        try {
            app(OrderService::class)->place($user, [$item->id => 1]);
            $this->fail('Expected the order to be refused for lack of funds.');
        } catch (InsufficientFunds) {
            // expected
        }

        // The whole placement rolls back together: no orphan order, no money
        // taken, and no ledger entry pointing at an order that does not exist.
        $this->assertSame(0, Order::count());
        $this->assertSame(0, WalletTransaction::count());
        $this->assertSame(100.0, (float) $user->wallet()->first()->balance);
    }

    public function test_an_empty_basket_is_refused(): void
    {
        $this->expectException(\DomainException::class);

        app(OrderService::class)->place($this->customer(), []);
    }

    public function test_the_basket_is_priced_at_the_current_menu_price(): void
    {
        $user = $this->customer();
        $item = $this->item(3000);

        $order = app(OrderService::class)->place($user, [$item->id => 3]);

        $this->assertSame(9000.0, (float) $order->total_amount);
        $this->assertSame(3, $order->items()->sole()->quantity);
    }

    public function test_a_deleted_menu_item_does_not_break_checkout(): void
    {
        $user = $this->customer();
        $item = $this->item(5000);

        // A basket can outlive the products in it.
        $quantities = [$item->id => 1, 999999 => 2];

        $order = app(OrderService::class)->place($user, $quantities);

        $this->assertSame(1, $order->items()->count());
        $this->assertSame(5000.0, (float) $order->total_amount);
    }
}
