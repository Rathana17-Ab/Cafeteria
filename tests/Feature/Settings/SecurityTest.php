<?php

namespace Tests\Feature\Settings;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Notifications\SecurityAlertNotification;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);
        Features::passkeys([
            'confirmPassword' => true,
        ]);
    }

    public function test_security_settings_page_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'));

        $response->assertOk();

        $response->assertSee('Passkeys');
        $response->assertSee('No passkeys yet');
        $response->assertSee('Two-factor authentication');
        $response->assertSee('Enable 2FA');
    }

    public function test_security_settings_page_requires_password_confirmation_when_enabled(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('security.edit'));

        $response->assertRedirect(route('password.confirm'));
    }

    public function test_security_settings_page_renders_without_two_factor_when_feature_is_disabled(): void
    {
        config(['fortify.features' => []]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertOk()
            ->assertSee('Update password')
            ->assertDontSee('Manage your passkeys for passwordless sign-in')
            ->assertDontSee('Add a passkey to sign in without a password')
            ->assertDontSee('Two-factor authentication');
    }

    public function test_two_factor_authentication_disabled_when_confirmation_abandoned_between_requests(): void
    {
        $user = User::factory()->create();

        $user->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->actingAs($user);

        $component = Livewire::test('pages::settings.security');

        $component->assertSet('twoFactorEnabled', false);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
        ]);
    }

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.security')
            ->set('current_password', 'password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword');

        $response->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.security')
            ->set('current_password', 'wrong-password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword');

        $response->assertHasErrors(['current_password']);
    }

    public function test_password_update_records_security_audit_event(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        Livewire::test('pages::settings.security')
            ->set('current_password', 'password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSee('Password Changed')
            ->assertSee('Account password updated from security settings');

        $this->assertDatabaseHas('security_events', [
            'user_id' => $user->id,
            'event_type' => 'password_changed',
        ]);
    }

    public function test_login_and_failed_login_events_are_recorded_and_rendered(): void
    {
        $user = User::factory()->create();

        event(new Login('web', $user, false));
        event(new Failed('web', $user, ['email' => $user->email, 'password' => 'wrong']));

        $this->assertSame(2, SecurityEvent::where('user_id', $user->id)->count());

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()]);

        Livewire::test('pages::settings.security')
            ->assertSee('Sign-in')
            ->assertSee('Failed Sign-in');
    }

    public function test_confirm_password_screen_renders_with_campus_dining_security_ui(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertSee('Security Verification')
            ->assertSee('Confirm password')
            ->assertSee('Cancel and return to Profile');
    }

    public function test_disabling_two_factor_requires_valid_current_password(): void
    {
        $user = User::factory()->withTwoFactor()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        Livewire::test('pages::settings.security')
            ->call('confirmDisableTwoFactor')
            ->assertSet('showDisableTwoFactorModal', true)
            ->set('disableTwoFactorPassword', 'wrong-password')
            ->call('disable')
            ->assertHasErrors(['disableTwoFactorPassword'])
            ->assertSet('twoFactorEnabled', true);

        $this->assertNotNull($user->refresh()->two_factor_secret);
    }

    public function test_two_factor_can_be_disabled_with_valid_current_password_and_alerts_user(): void
    {
        Notification::fake();

        $user = User::factory()->withTwoFactor()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        Livewire::test('pages::settings.security')
            ->call('confirmDisableTwoFactor')
            ->set('disableTwoFactorPassword', 'password')
            ->call('disable')
            ->assertHasNoErrors()
            ->assertSet('showDisableTwoFactorModal', false)
            ->assertSet('twoFactorEnabled', false)
            ->assertSee('2FA Disabled');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
        ]);

        $this->assertDatabaseHas('security_events', [
            'user_id' => $user->id,
            'event_type' => 'two_factor_disabled',
        ]);

        Notification::assertSentTo($user, SecurityAlertNotification::class);
    }
}
