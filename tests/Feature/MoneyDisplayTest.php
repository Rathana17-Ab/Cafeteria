<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'name' => 'Money Tester',
            'email' => 'money@example.com',
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    public function test_menu_shows_prices_in_dollars_not_cents(): void
    {
        $category = Category::create(['name' => 'Mains']);
        MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => 5000,
            'is_available' => true,
        ]);

        $content = $this->get(route('menu.index'))->assertOk()->getContent();

        $this->assertStringContainsString('$50.00', $content);
        $this->assertStringNotContainsString('$5000.00', $content);
    }

    public function test_student_wallet_shows_balance_in_dollars(): void
    {
        $user = $this->customer();
        Wallet::create(['user_id' => $user->id, 'balance' => 50000]);

        $content = $this->actingAs($user)->get(route('wallet.index'))->assertOk()->getContent();

        $this->assertStringContainsString('$500.00', $content);
        $this->assertStringNotContainsString('$50,000.00', $content);
    }

    public function test_student_orders_page_shows_order_totals_in_dollars(): void
    {
        $user = $this->customer();
        Wallet::create(['user_id' => $user->id, 'balance' => 100000]);

        $category = Category::create(['name' => 'Mains']);
        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Noodles',
            'price' => 1000,
            'is_available' => true,
        ]);

        $completed = Order::create(['user_id' => $user->id, 'total_amount' => 53000, 'status' => 'completed']);
        $completed->items()->create(['menu_item_id' => $item->id, 'quantity' => 1, 'price' => 1000]);

        $content = $this->actingAs($user)->get(route('orders.index'))->assertOk()->getContent();

        $this->assertStringContainsString('$530.00', $content);
        $this->assertStringNotContainsString('$53,000.00', $content);
    }

    public function test_admin_user_pages_divide_wallet_balance(): void
    {
        $admin = $this->admin();
        $user = $this->customer();
        Wallet::create(['user_id' => $user->id, 'balance' => 30467]);

        $index = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->getContent();
        $this->assertStringContainsString('$304.67', $index);
        $this->assertStringNotContainsString('$30,467.00', $index);

        $show = $this->actingAs($admin)->get(route('admin.users.show', $user))->assertOk()->getContent();
        $this->assertStringContainsString('$304.67', $show);
        $this->assertStringNotContainsString('$30,467.00', $show);
    }

    public function test_admin_user_page_handles_missing_wallet(): void
    {
        $admin = $this->admin();
        $user = $this->customer();

        $content = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->getContent();

        $this->assertStringContainsString('$0.00', $content);
    }

    public function test_admin_order_page_divides_customer_wallet(): void
    {
        $admin = $this->admin();
        $user = $this->customer();
        Wallet::create(['user_id' => $user->id, 'balance' => 12500]);

        $order = Order::create(['user_id' => $user->id, 'total_amount' => 2500, 'status' => 'pending']);

        $content = $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->getContent();

        $this->assertStringContainsString('$125.00', $content);
        $this->assertStringNotContainsString('$12,500.00', $content);
    }

    public function test_order_confirmation_shows_dollars(): void
    {
        $user = $this->customer();
        Wallet::create(['user_id' => $user->id, 'balance' => 100000]);

        $order = Order::create(['user_id' => $user->id, 'total_amount' => 1450, 'status' => 'completed']);

        $content = $this->actingAs($user)->get(route('orders.show', $order))->assertOk()->getContent();

        $this->assertStringContainsString('$14.50', $content);
        $this->assertStringNotContainsString('$1,450.00', $content);
    }

    public function test_public_layout_nav_shows_wallet_in_dollars(): void
    {
        $user = $this->customer();
        Wallet::create(['user_id' => $user->id, 'balance' => 25000]);

        $content = $this->actingAs($user)->get(route('menu.index'))->assertOk()->getContent();

        $this->assertStringContainsString('$250.00', $content);
        $this->assertStringNotContainsString('$25,000.00', $content);
    }
}
