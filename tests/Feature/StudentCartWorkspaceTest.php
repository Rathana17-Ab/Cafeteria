<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCartWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $balance = 50000): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    public function test_menu_renders_editorial_banner_dish_cards_and_bottom_cart_bar(): void
    {
        $user = $this->customer();
        $counter = Counter::create(['name' => 'Asian Kitchen', 'slug' => 'asian-kitchen', 'location' => 'North Wing', 'status' => 'active']);
        $drinks = Category::create(['name' => 'Beverages', 'slug' => 'beverages']);

        $dish = MenuItem::create([
            'category_id' => $drinks->id,
            'counter_id' => $counter->id,
            'name' => 'Iced Coffee',
            'description' => 'Strong Thai-style iced coffee.',
            'price' => 2500,
            'is_available' => true,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['cart' => [$dish->id => 1]])
            ->get(route('menu.index'))
            ->assertOk();

        $response->assertSee('Today&rsquo;s campus menu', false)
            ->assertSee('Skip the Break Rush')
            ->assertSee('Explore by counter')
            ->assertSee('Asian Kitchen')
            ->assertSee('North Wing')
            ->assertSee('Explore food')
            ->assertSee(route('menu.counter', $counter))
            ->assertSee('All stalls')
            ->assertSee('All dishes')
            ->assertSee('1 item in your cart')
            ->assertSee('View cart')
            ->assertSee('$25.00')
            ->assertSee('dishSpotlightModal');
    }

    public function test_stall_page_displays_counter_details_queue_and_only_its_available_food(): void
    {
        $user = $this->customer();
        $asian = Counter::create([
            'name' => 'Asian Kitchen',
            'slug' => 'asian-kitchen',
            'location' => 'North Wing',
            'description' => 'Wok bowls, Thai iced coffee, and fresh rolls.',
            'status' => 'active',
        ]);
        $grill = Counter::create([
            'name' => 'Grill House',
            'slug' => 'grill-house',
            'location' => 'South Patio',
            'status' => 'active',
        ]);

        $mains = Category::create(['name' => 'Rice & Noodles', 'slug' => 'rice-noodles']);

        MenuItem::create([
            'category_id' => $mains->id,
            'counter_id' => $asian->id,
            'name' => 'Chicken Pad Thai',
            'price' => 550,
            'is_available' => true,
        ]);

        MenuItem::create([
            'category_id' => $mains->id,
            'counter_id' => $asian->id,
            'name' => 'Sold Out Curry',
            'price' => 600,
            'is_available' => false,
        ]);

        MenuItem::create([
            'category_id' => $mains->id,
            'counter_id' => $grill->id,
            'name' => 'Smoked Burger',
            'price' => 750,
            'is_available' => true,
        ]);

        \App\Models\Order::create([
            'user_id' => $user->id,
            'counter_id' => $asian->id,
            'total_amount' => 550,
            'status' => 'preparing',
        ]);

        $response = $this->actingAs($user)
            ->get(route('menu.counter', $asian))
            ->assertOk();

        $response->assertSee('Asian Kitchen')
            ->assertSee('North Wing')
            ->assertSee('Open Now')
            ->assertSee('1 order in queue')
            ->assertSee('Chicken Pad Thai')
            ->assertDontSee('Sold Out Curry')
            ->assertDontSee('Smoked Burger');
    }

    public function test_empty_cart_renders_single_empty_state_without_duplicate_sidebar(): void
    {
        $user = $this->customer();

        $content = $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($content, 'Your tray is empty'));
    }

    public function test_cart_page_renders_one_tap_steppers_shortfall_and_order_summary(): void
    {
        $user = $this->customer(0);
        $counter = Counter::create(['name' => 'Asian Kitchen', 'slug' => 'asian-kitchen', 'location' => 'Center Hall', 'status' => 'active']);
        $drinks = Category::create(['name' => 'Beverages', 'slug' => 'beverages']);

        $coffee = MenuItem::create([
            'category_id' => $drinks->id,
            'counter_id' => $counter->id,
            'name' => 'Iced Coffee',
            'price' => 2500,
            'is_available' => true,
        ]);

        MenuItem::create([
            'category_id' => $drinks->id,
            'counter_id' => $counter->id,
            'name' => 'Water',
            'price' => 1000,
            'is_available' => true,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['cart' => [$coffee->id => 1]])
            ->get(route('cart.index'))
            ->assertOk();

        $response->assertSee('My cart')
            ->assertSee('Your items')
            ->assertSee('Order summary')
            ->assertSee('Iced Coffee')
            ->assertSee('Asian Kitchen')
            ->assertSee('$25.00 each')
            ->assertSee('Recommended pairings')
            ->assertSee('Water')
            ->assertSee('$25.00 short')
            ->assertSee('View wallet balance');

        // Summary card should not duplicate the dish row
        $this->assertSame(1, substr_count($response->getContent(), '$25.00 each'));

        // Funded customer sees pickup slot checkout CTA
        $user->wallet->update(['balance' => 5000]);
        $this->actingAs($user->fresh())
            ->withSession(['cart' => [$coffee->id => 1]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Choose pickup slot');

        // 1-tap stepper decrements 2 -> 1 -> 0 cleanly
        $this->actingAs($user)
            ->withSession(['cart' => [$coffee->id => 2]])
            ->put(route('cart.update', $coffee), ['quantity' => 1])
            ->assertRedirect();

        $this->assertSame([$coffee->id => 1], session('cart'));

        $this->actingAs($user)
            ->withSession(['cart' => [$coffee->id => 1]])
            ->put(route('cart.update', $coffee), ['quantity' => 0])
            ->assertRedirect();

        $this->assertSame([], session('cart'));
    }

    public function test_my_orders_empty_state_renders_clean_editorial_layout(): void
    {
        $user = $this->customer();

        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('My orders')
            ->assertSee('Open pickup board')
            ->assertSee('No orders yet')
            ->assertSee('Browse menu');
    }
}
