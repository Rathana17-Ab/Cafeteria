<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_returns_helpful_error_when_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get(route('auth.google'));

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_google_redirect_forwards_to_google_oauth_when_configured(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $response = $this->get(route('auth.google'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id=test-client-id', $location);
        $this->assertStringContainsString('redirect_uri='.urlencode(url('/auth/google/callback')), $location);
        $this->assertNotEmpty(session('google_oauth_state'));
    }

    public function test_google_callback_authenticates_and_creates_user_and_wallet(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'email_verified' => true,
            ], 200),
        ]);

        $response = $this->withSession(['google_oauth_state' => 'valid-state'])
            ->get(route('auth.google.callback', [
                'state' => 'valid-state',
                'code' => 'auth-code-123',
            ]));

        $response->assertRedirect(route('menu.index', absolute: false));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'jane@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->wallet);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_google_callback_rejects_mismatched_state(): void
    {
        $response = $this->withSession(['google_oauth_state' => 'expected-state'])
            ->get(route('auth.google.callback', [
                'state' => 'wrong-state',
                'code' => 'auth-code-123',
            ]));

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }
}
