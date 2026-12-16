<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Tests\TestCase;

/**
 * The counter middleware is the only thing standing between a logged-in user
 * and another counter's menu, orders and staff list.
 */
class CounterAccessTest extends TestCase
{
    use RefreshDatabase;

    private function counter(): Counter
    {
        return Counter::create([
            'name' => 'Main Hall',
            'slug' => 'main-hall',
            'status' => 'active',
        ]);
    }

    private function member(Counter $counter, string $role): User
    {
        $user = User::factory()->create();

        $counter->users()->attach($user, ['role' => $role]);

        return $user;
    }

    public function test_guest_cannot_reach_a_counter(): void
    {
        $this->get(route('counter.dashboard', $this->counter()))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_a_counter_role_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('counter.dashboard', $this->counter()))
            ->assertForbidden();
    }

    public function test_staff_can_reach_staff_only_screens(): void
    {
        $counter = $this->counter();

        $this->actingAs($this->member($counter, 'staff'))
            ->get(route('counter.dashboard', $counter))
            ->assertOk();
    }

    public function test_staff_cannot_reach_admin_only_screens(): void
    {
        $counter = $this->counter();

        $this->actingAs($this->member($counter, 'staff'))
            ->get(route('counter.users.index', $counter))
            ->assertForbidden();
    }

    public function test_admin_can_reach_admin_only_screens(): void
    {
        $counter = $this->counter();

        $this->actingAs($this->member($counter, 'admin'))
            ->get(route('counter.users.index', $counter))
            ->assertOk();
    }

    public function test_membership_of_one_counter_does_not_grant_another(): void
    {
        $mine = $this->counter();
        $theirs = Counter::create(['name' => 'Annex', 'slug' => 'annex']);

        $this->actingAs($this->member($mine, 'admin'))
            ->get(route('counter.dashboard', $theirs))
            ->assertForbidden();
    }

    public function test_unknown_counter_is_not_found_rather_than_a_server_error(): void
    {
        $counter = $this->counter();

        // SubstituteBindings would normally 404 before the middleware runs, so
        // switch it off to hand the middleware the raw, unbound slug. That is
        // the case where a truthy-but-unresolved parameter used to reach the
        // pivot lookup and blow up.
        $this->withoutMiddleware(SubstituteBindings::class);

        $this->actingAs($this->member($counter, 'admin'))
            ->get('/counter/does-not-exist')
            ->assertNotFound();
    }

    public function test_staff_cannot_toggle_a_menu_item_they_do_not_own(): void
    {
        $counter = $this->counter();
        $category = Category::create(['name' => 'Mains']);

        $foreign = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Someone Elses Curry',
            'price' => 900,
        ]);

        $this->actingAs($this->member($counter, 'staff'))
            ->post(route('counter.menu-items.toggle', [$counter, $foreign]))
            ->assertForbidden();
    }

    public function test_global_admin_can_access_any_counter_portal(): void
    {
        $counter = $this->counter();
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->get(route('counter.dashboard', $counter))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('counter.users.index', $counter))
            ->assertOk();
    }

    public function test_counter_admin_sees_staff_link_while_counter_staff_does_not(): void
    {
        $counter = $this->counter();
        $counterAdmin = $this->member($counter, 'admin');
        $counterStaff = $this->member($counter, 'staff');

        $this->actingAs($counterAdmin)
            ->get(route('counter.dashboard', $counter))
            ->assertOk()
            ->assertSee(route('counter.users.index', $counter));

        $this->actingAs($counterStaff)
            ->get(route('counter.dashboard', $counter))
            ->assertOk()
            ->assertDontSee(route('counter.users.index', $counter));
    }

    public function test_counter_admin_can_update_staff_role_and_cannot_demote_last_admin(): void
    {
        $counter = $this->counter();
        $counterAdmin = $this->member($counter, 'admin');
        $staffMember = $this->member($counter, 'staff');

        $this->actingAs($counterAdmin)
            ->put(route('counter.users.update-role', [$counter, $staffMember]), ['role' => 'admin'])
            ->assertRedirect();

        $this->assertTrue($staffMember->fresh()->isCounterAdmin($counter));

        $this->actingAs($counterAdmin)
            ->put(route('counter.users.update-role', [$counter, $staffMember]), ['role' => 'staff'])
            ->assertRedirect();

        $this->assertFalse($staffMember->fresh()->isCounterAdmin($counter));

        $this->actingAs($counterAdmin)
            ->put(route('counter.users.update-role', [$counter, $counterAdmin]), ['role' => 'staff'])
            ->assertSessionHas('error');

        $this->assertTrue($counterAdmin->fresh()->isCounterAdmin($counter));
    }

    public function test_counter_orders_search_is_scoped_to_counter_and_matches_reference_no(): void
    {
        $mine = $this->counter();
        $theirs = Counter::create(['name' => 'Annex', 'slug' => 'annex']);
        $customer = User::factory()->create();

        $myOrder = Order::create([
            'user_id' => $customer->id,
            'counter_id' => $mine->id,
            'total_amount' => 2500,
            'status' => 'pending',
        ]);

        $theirOrder = Order::create([
            'user_id' => $customer->id,
            'counter_id' => $theirs->id,
            'total_amount' => 3000,
            'status' => 'pending',
        ]);

        $this->actingAs($this->member($mine, 'staff'))
            ->get(route('counter.orders.index', [$mine, 'search' => $myOrder->reference_no]))
            ->assertOk()
            ->assertSee($myOrder->reference_no)
            ->assertDontSee($theirOrder->reference_no);

        $this->actingAs($this->member($mine, 'staff'))
            ->get(route('counter.orders.index', [$mine, 'search' => (string) $theirOrder->id]))
            ->assertOk()
            ->assertDontSee($theirOrder->reference_no);
    }
}
