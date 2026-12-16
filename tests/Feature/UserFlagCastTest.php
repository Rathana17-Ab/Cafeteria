<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A flag column with no boolean cast arrives as 1 or 0, so a strict `=== true`
 * check fails against a perfectly valid admin. That is not hypothetical: it is
 * why AdminMiddleware's truthy check hid the gap, and it broke the first batch
 * of Form Requests that authorised with `=== true`.
 */
class UserFlagCastTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    public function test_is_admin_is_a_real_boolean(): void
    {
        $this->assertTrue($this->admin()->is_admin);
        $this->assertFalse(User::factory()->create()->fresh()->is_admin);
    }

    public function test_is_admin_survives_a_reload_from_the_database(): void
    {
        $admin = $this->admin();

        $this->assertTrue(User::findOrFail($admin->id)->is_admin);
    }

    public function test_toggling_the_flag_flips_it(): void
    {
        $admin = $this->admin();

        // forceFill, matching how the controller changes it: the flag is not
        // mass-assignable on purpose.
        $admin->forceFill(['is_admin' => ! $admin->is_admin])->save();

        $this->assertFalse($admin->fresh()->is_admin);
    }

    public function test_the_toggle_admin_button_actually_toggles(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-admin', $target))
            ->assertRedirect();

        // is_admin is not mass-assignable, so a plain update() would have
        // dropped this and left the button doing nothing at all.
        $this->assertTrue($target->fresh()->is_admin);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-admin', $target->fresh()))
            ->assertRedirect();

        $this->assertFalse($target->fresh()->is_admin);
    }

    public function test_an_admin_cannot_demote_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-admin', $admin))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_a_strict_admin_check_agrees_with_the_middleware(): void
    {
        // If these two ever disagree again, an admin form request will start
        // returning 403 for somebody the middleware lets through.
        $this->actingAs($this->admin())
            ->post(route('admin.users.adjust-wallet', User::factory()->create()), [
                'type' => 'credit',
                'amount' => 100,
                'description' => 'Top up',
            ])
            ->assertSessionHasNoErrors();
    }
}
