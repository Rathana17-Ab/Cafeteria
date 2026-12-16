<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        if (blank($clientId) || blank($clientSecret)) {
            return redirect()
                ->route('login')
                ->with('error', __('Google Sign-In is not configured yet. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to your .env file.'));
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $this->redirectUri($request),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $receivedState = (string) $request->query('state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect()
                ->route('login')
                ->with('error', __('Google sign-in session expired. Please try again.'));
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()
                ->route('login')
                ->with('error', __('Google sign-in was cancelled or denied.'));
        }

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => (string) $request->query('code'),
            'client_id' => (string) config('services.google.client_id'),
            'client_secret' => (string) config('services.google.client_secret'),
            'redirect_uri' => $this->redirectUri($request),
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful() || blank($tokenResponse->json('access_token'))) {
            Log::warning('Google OAuth token exchange failed', [
                'status' => $tokenResponse->status(),
                'error' => $tokenResponse->json('error'),
            ]);

            return redirect()
                ->route('login')
                ->with('error', __('Could not complete Google authentication. Please check your Google OAuth credentials and redirect URI.'));
        }

        $userInfoResponse = Http::withToken((string) $tokenResponse->json('access_token'))
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        $email = Str::lower(trim((string) $userInfoResponse->json('email', '')));

        if (! $userInfoResponse->successful() || $email === '') {
            return redirect()
                ->route('login')
                ->with('error', __('Unable to retrieve your Google account email address.'));
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => (string) ($userInfoResponse->json('name') ?: Str::before($email, '@')),
                'email' => $email,
                'password' => Str::random(32),
            ]);
        }

        if (is_null($user->email_verified_at) && (bool) $userInfoResponse->json('email_verified', false)) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('menu.index', absolute: false));
    }

    private function redirectUri(Request $request): string
    {
        $configured = (string) config('services.google.redirect', '/auth/google/callback');

        if (Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        return $request->getSchemeAndHttpHost().'/'.ltrim($configured, '/');
    }
}
