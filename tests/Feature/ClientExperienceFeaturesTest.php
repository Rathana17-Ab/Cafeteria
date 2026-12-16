<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientExperienceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function student(int $balance = 10000, int $points = 200): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'bite_points' => $points,
        ]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user->fresh();
    }

    public function test_client_menu_renders_new_three_column_workspace_and_help_page(): void
    {
        $user = $this->student();
        $counter = Counter::create(['name' => 'Asian Kitchen', 'slug' => 'asian-kitchen', 'status' => 'active']);
        $category = Category::create(['name' => 'Rice & Noodles', 'slug' => 'rice-noodles']);
        MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Spicy Tom Yum',
            'description' => 'Spicy shrimp soup',
            'price' => 6500,
            'is_available' => true,
        ]);

        $this->actingAs($user)
            ->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Discover Your Perfect Meal')
            ->assertSee('Order Details')
            ->assertSee('Dietary:')
            ->assertSee('Favourites')
            ->assertSee('Bite Points');

        $this->actingAs($user)
            ->get(route('help.index'))
            ->assertOk()
            ->assertSee('Order Help &amp; Pickup Guide', false)
            ->assertSee('Active Campus Promo Codes');
    }

    public function test_favorite_toggle_and_food_rating_persist_on_menu_item(): void
    {
        $user = $this->student();
        $category = Category::create(['name' => 'Beverages', 'slug' => 'beverages']);
        $dish = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Iced Coffee',
            'price' => 2500,
            'is_available' => true,
        ]);

        $this->actingAs($user)
            ->postJson(route('favorites.toggle', $dish))
            ->assertOk()
            ->assertJson(['success' => true, 'favorited' => true]);

        $this->assertTrue($user->favoriteMenuItems()->where('menu_item_id', $dish->id)->exists());

        $this->actingAs($user)
            ->postJson(route('menu-items.reviews.store', $dish), ['rating' => 5, 'comment' => 'Great!'])
            ->assertOk()
            ->assertJson(['success' => true, 'rating_avg' => '5.0', 'rating_count' => 1]);

        $dish->refresh();
        $this->assertSame(1, $dish->rating_count);
    }

    public function test_customization_promo_bite_points_and_demo_payment_apply_to_order(): void
    {
        $user = $this->student(balance: 5000, points: 200);
        $counter = Counter::create(['name' => 'Main Station', 'slug' => 'main-station', 'status' => 'active']);
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains']);
        $dish = MenuItem::create([
            'category_id' => $category->id,
            'counter_id' => $counter->id,
            'name' => 'Grilled Chicken',
            'price' => 1000, // $10.00
            'is_available' => true,
        ]);

        PromoCode::firstOrCreate(
            ['code' => 'CAMPUS10'],
            [
                'title' => 'Campus 10% Off',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order_amount' => 0,
                'is_active' => true,
            ]
        );

        // Customize: large (+150 cents) + extra_sauce (+50 cents) => unit 1200 cents ($12.00)
        $this->actingAs($user)->post(route('cart.add', $dish), [
            'quantity' => 1,
            'portion' => 'large',
            'spice' => 'medium',
            'addons' => ['extra_sauce'],
            'note' => 'Less ice',
        ])->assertRedirect();

        // Apply promo CAMPUS10 (10% of 1200 = 120 cents) & redeem 200 Bite Points (200 cents) => total 880 cents
        $this->actingAs($user)->post(route('cart.promo.apply'), ['promo_code' => 'CAMPUS10'])->assertRedirect();
        $this->actingAs($user)->post(route('cart.points.toggle'))->assertRedirect();

        $this->actingAs($user)->post(route('orders.store'), [
            'service_mode' => 'dine_in',
            'payment_method' => 'khqr_demo',
            'pickup_slot' => '12:00',
        ])->assertRedirect();

        $order = $user->orders()->with('items')->latest()->firstOrFail();
        $this->assertSame('dine_in', $order->service_mode);
        $this->assertSame('khqr_demo', $order->payment_method);
        $this->assertSame('CAMPUS10', $order->promo_code);
        $this->assertSame(880, (int) round((float) $order->total_amount));
        $this->assertSame(320, (int) round((float) $order->discount_amount));
        $this->assertSame(200, $order->points_redeemed);
        $this->assertSame(8, $order->points_earned);

        // Wallet untouched because demo payment method was selected
        $this->assertSame(5000, (int) round((float) $user->wallet->fresh()->balance));
        // Bite points updated: 200 - 200 + 8 = 8
        $this->assertSame(8, $user->fresh()->bite_points);
        $this->assertSame('large', $order->items->first()->customizations['portion']);
    }
}
