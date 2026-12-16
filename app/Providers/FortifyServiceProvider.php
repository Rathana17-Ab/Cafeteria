<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureMailNotifications();
        $this->configureRateLimiting();
        $this->configureSecurityAuditHooks();
    }

    /**
     * Record authentication and credential lifecycle events to the user security audit log.
     */
    private function configureSecurityAuditHooks(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                SecurityEvent::record($event->user, 'login', 'Signed in to Campus Dining account');
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->user instanceof User) {
                SecurityEvent::record($event->user, 'failed_login', 'Unsuccessful sign-in attempt detected');
            }
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            if ($event->user instanceof User) {
                SecurityEvent::record($event->user, 'password_reset', 'Password reset via email recovery link');
            }
        });

        Event::listen(Registered::class, function (Registered $event): void {
            if ($event->user instanceof User) {
                app(NotificationDispatcher::class)->notifyAdminsNewRegistration($event->user);
            }
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request): User {
            $email = Str::lower(trim((string) $request->input(Fortify::username(), '')));
            $password = (string) $request->input('password', '');

            $user = User::query()->where('email', $email)->first();

            if (! $user) {
                app(LoginRateLimiter::class)->increment($request);
                event(new Failed((string) config('fortify.guard', 'web'), null, [
                    Fortify::username() => $email,
                    'password' => $password,
                ]));

                throw ValidationException::withMessages([
                    Fortify::username() => [__('Email is incorrect. No account found with this email.')],
                ]);
            }

            if (! Hash::check($password, (string) $user->password)) {
                app(LoginRateLimiter::class)->increment($request);
                event(new Failed((string) config('fortify.guard', 'web'), $user, [
                    Fortify::username() => $email,
                    'password' => $password,
                ]));

                throw ValidationException::withMessages([
                    'password' => [__('Password is incorrect. Please try again or reset your password.')],
                ]);
            }

            if (Hash::needsRehash((string) $user->password)) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Customize authentication email notifications for the Cafeteria brand.
     */
    private function configureMailNotifications(): void
    {
        ResetPassword::toMailUsing(function (mixed $notifiable, string $token): MailMessage {
            $email = $notifiable->getEmailForPasswordReset();
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $email,
            ], false));

            $broker = (string) config('auth.defaults.passwords', 'users');
            $expireMinutes = (int) config("auth.passwords.{$broker}.expire", 60);
            $name = (string) ($notifiable->name ?? __('there'));

            return (new MailMessage)
                ->subject(__('Reset Your Cafeteria Password'))
                ->view(['emails.auth.reset-password', 'emails.auth.reset-password-text'], [
                    'name' => $name,
                    'email' => $email,
                    'url' => $url,
                    'expireMinutes' => $expireMinutes,
                ]);
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
