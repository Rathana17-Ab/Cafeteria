<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($user = User::factory()->create());

        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $user->refresh();

        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser');

        $response
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertFalse(auth()->check());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $response->assertHasErrors(['password']);

        $this->assertNotNull($user->fresh());
    }

    public function test_extended_profile_preferences_avatar_and_session_signout_work(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        Livewire::test('pages::settings.profile')
            ->set('name', 'Kong Rathana')
            ->set('email', $user->email)
            ->set('phone', '+855 12 345 678')
            ->set('student_id', 'USEA-2026-0099')
            ->set('department', 'Computer Science')
            ->set('bio', 'Prefer less ice')
            ->set('preferred_service_mode', 'dine_in')
            ->set('preferred_pickup_slot', '12:00')
            ->set('dietary_preference', 'halal')
            ->set('notify_order_ready', false)
            ->set('notify_promos', true)
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $fresh = $user->fresh();
        $this->assertSame('+855 12 345 678', $fresh->phone);
        $this->assertSame('USEA-2026-0099', $fresh->campusId());
        $this->assertSame('Computer Science', $fresh->department);
        $this->assertSame('dine_in', $fresh->preferred_service_mode);
        $this->assertSame('12:00', $fresh->preferred_pickup_slot);
        $this->assertSame('halal', $fresh->dietary_preference);
        $this->assertFalse($fresh->notify_order_ready);

        Livewire::test('pages::settings.profile')
            ->set('avatarUpload', UploadedFile::fake()->image('avatar.jpg', 200, 200))
            ->assertHasNoErrors();

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->avatar_path);
        Storage::disk('public')->assertExists($fresh->avatar_path);

        Livewire::test('pages::settings.profile')
            ->call('removeAvatar')
            ->assertHasNoErrors();

        $this->assertNull($user->fresh()->avatar_path);

        Livewire::test('pages::settings.profile')
            ->set('session_password', 'wrong-password')
            ->call('logoutOtherSessions')
            ->assertHasErrors(['session_password']);

        Livewire::test('pages::settings.profile')
            ->set('session_password', 'password')
            ->call('logoutOtherSessions')
            ->assertHasNoErrors();
    }
}
