<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every movement of money has to leave a ledger row behind, and that row has
 * to use the same vocabulary as the column's constraint. These are the only
 * tests covering the two write paths that move a balance, so a mismatch here
 * is invisible everywhere else.
 */
class WalletLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function customer(int $balance = 0): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    private function item(int $price = 5000): MenuItem
    {
        $category = Category::create(['name' => 'Mains '.uniqid()]);

        return MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => $price,
            'is_available' => true,
        ]);
    }

    public function test_admin_credit_is_recorded_in_the_ledger(): void
    {
        $admin = $this->admin();
        $user = $this->customer();

        $this->actingAs($admin)
            ->post(route('admin.users.adjust-wallet', $user), [
                'type' => 'credit',
                'amount' => 2500,
                'description' => 'Cash top up',
            ])
            ->assertRedirect();

        $this->assertSame(2500.0, (float) $user->wallet()->first()->balance);

        $txn = WalletTransaction::where('wallet_id', $user->wallet->id)->sole();

        $this->assertSame(WalletTransactionType::Credit, $txn->type);
        $this->assertSame(2500.0, (float) $txn->amount);
    }

    public function test_admin_debit_is_recorded_and_reduces_the_balance(): void
    {
        $admin = $this->admin();
        $user = $this->customer(5000);

        $this->actingAs($admin)
            ->post(route('admin.users.adjust-wallet', $user), [
                'type' => 'debit',
                'amount' => 1200,
                'description' => 'Correction',
            ])
            ->assertRedirect();

        $this->assertSame(3800.0, (float) $user->wallet()->first()->balance);
        $this->assertSame(WalletTransactionType::Debit, WalletTransaction::sole()->type);
    }

    public function test_admin_debit_larger_than_the_balance_is_refused(): void
    {
        $admin = $this->admin();
        $user = $this->customer(500);

        $this->actingAs($admin)
            ->post(route('admin.users.adjust-wallet', $user), [
                'type' => 'debit',
                'amount' => 900,
                'description' => 'Too much',
            ])
            ->assertSessionHas('error');

        $this->assertSame(500.0, (float) $user->wallet()->first()->balance);
        $this->assertSame(0, WalletTransaction::count());
    }

    public function test_every_ledger_row_records_the_balance_it_left_behind(): void
    {
        $admin = $this->admin();
        $user = $this->customer();

        $this->actingAs($admin)
            ->post(route('admin.users.adjust-wallet', $user), [
                'type' => 'credit',
                'amount' => 1000,
                'description' => 'First',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.users.adjust-wallet', $user), [
                'type' => 'credit',
                'amount' => 500,
                'description' => 'Second',
            ]);

        $running = WalletTransaction::orderBy('id')->pluck('balance_after');

        $this->assertSame([1000.0, 1500.0], $running->map(fn ($v): float => (float) $v)->all());
    }

    public function test_checkout_records_a_debit_and_empties_the_cart(): void
    {
        $user = $this->customer(20000);
        $item = $this->item(5000);

        $this->actingAs($user)
            ->withSession(['cart' => [$item->id => 2]])
            ->post(route('orders.store'))
            ->assertRedirect();

        $order = Order::where('user_id', $user->id)->sole();

        $this->assertSame(10000.0, (float) $order->total_amount);
        $this->assertSame(10000.0, (float) $user->wallet()->first()->balance);
        $this->assertSame(WalletTransactionType::Debit, WalletTransaction::sole()->type);
    }

    public function test_checkout_is_refused_without_funds_and_writes_nothing(): void
    {
        $user = $this->customer(100);
        $item = $this->item(5000);

        $this->actingAs($user)
            ->withSession(['cart' => [$item->id => 1]])
            ->post(route('orders.store'))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, WalletTransaction::count());
        $this->assertSame(100.0, (float) $user->wallet()->first()->balance);
    }

    public function test_admin_user_page_shows_the_recorded_balance(): void
    {
        $admin = $this->admin();
        $user = $this->customer(2000);

        WalletTransaction::create([
            'wallet_id' => $user->wallet->id,
            'type' => 'credit',
            'amount' => 2000,
            'description' => 'Opening balance',
            'balance_after' => 2000,
        ]);

        $content = $this->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('$20.00', $content);
    }
}
