<?php

use App\Concerns\PasswordValidationRules;
use App\Models\SecurityEvent;
use App\Notifications\SecurityAlertNotification;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Security settings')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    #[Locked]
    public bool $canManagePasskeys;

    #[Locked]
    public array $passkeys = [];

    public bool $showDeleteModal = false;

    public bool $showDisableTwoFactorModal = false;

    public string $disableTwoFactorPassword = '';

    public string $deletePasskeyPassword = '';

    #[Locked]
    public ?int $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $this->canManagePasskeys = Features::canManagePasskeys();

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        $user = Auth::user();

        $user->update([
            'password' => $validated['password'],
        ]);

        SecurityEvent::record($user, 'password_changed', 'Account password updated from security settings');
        $user->notify(new SecurityAlertNotification(
            headline: __('Account password updated'),
            summary: __('Your Campus Dining account password was changed from security settings.'),
            ipAddress: request()?->ip(),
        ));
        unset($this->recentSecurityEvents);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }

    /**
     * Load the user's passkeys.
     */
    public function loadPasskeys(): void
    {
        $this->passkeys = auth()->user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Show the delete confirmation modal.
     */
    public function confirmDelete(int $passkeyId): void
    {
        $passkey = auth()->user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->deletePasskeyPassword = '';
        $this->resetValidation('deletePasskeyPassword');
        $this->showDeleteModal = true;
    }

    /**
     * Delete the passkey after fresh password verification.
     */
    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        if (! $this->deletingPasskeyId) {
            return;
        }

        try {
            $this->validate([
                'deletePasskeyPassword' => $this->currentPasswordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('deletePasskeyPassword');

            throw $e;
        }

        $user = auth()->user();
        $passkey = $user->passkeys()->findOrFail($this->deletingPasskeyId);
        $passkeyName = $passkey->name;

        $deletePasskey($user, $passkey);

        SecurityEvent::record($user, 'passkey_removed', "Passkey '{$passkeyName}' removed from account");
        $user->notify(new SecurityAlertNotification(
            headline: __('Passkey removed'),
            summary: __("The passkey ':name' was removed from your account.", ['name' => $passkeyName]),
            ipAddress: request()?->ip(),
        ));
        unset($this->recentSecurityEvents);

        $this->closeDeleteModal();
        $this->loadPasskeys();

        Flux::toast(variant: 'success', text: __('Passkey removed.'));
    }

    /**
     * Close the delete confirmation modal.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
        $this->deletePasskeyPassword = '';
        $this->resetValidation('deletePasskeyPassword');
    }

    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;

        SecurityEvent::record(Auth::user(), 'two_factor_enabled', 'Two-factor authenticator app enabled');
        unset($this->recentSecurityEvents);
    }

    /**
     * Open the step-up verification modal before disabling 2FA.
     */
    public function confirmDisableTwoFactor(): void
    {
        $this->disableTwoFactorPassword = '';
        $this->resetValidation('disableTwoFactorPassword');
        $this->showDisableTwoFactorModal = true;
    }

    /**
     * Close the Disable 2FA confirmation modal.
     */
    public function closeDisableTwoFactorModal(): void
    {
        $this->showDisableTwoFactorModal = false;
        $this->disableTwoFactorPassword = '';
        $this->resetValidation('disableTwoFactorPassword');
    }

    /**
     * Disable two-factor authentication after verifying the user's current password.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        try {
            $this->validate([
                'disableTwoFactorPassword' => $this->currentPasswordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('disableTwoFactorPassword');

            throw $e;
        }

        $user = auth()->user();

        $disableTwoFactorAuthentication($user);

        $this->twoFactorEnabled = false;
        $this->closeDisableTwoFactorModal();

        SecurityEvent::record($user, 'two_factor_disabled', 'Two-factor authentication turned off');
        $user->notify(new SecurityAlertNotification(
            headline: __('Two-factor authentication disabled'),
            summary: __('Two-factor authentication was disabled on your Campus Dining account. Existing recovery codes are now invalid.'),
            ipAddress: request()?->ip(),
        ));
        unset($this->recentSecurityEvents);

        Flux::toast(variant: 'success', text: __('Two-factor authentication disabled.'));
    }

    /**
     * Recent security audit events for the authenticated user.
     *
     * @return Collection<int, SecurityEvent>
     */
    #[Computed]
    public function recentSecurityEvents(): Collection
    {
        $user = Auth::user();

        if (! $user) {
            return collect();
        }

        return $user->securityEvents()
            ->select(['id', 'event_type', 'description', 'ip_address', 'user_agent', 'created_at'])
            ->limit(10)
            ->get();
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-pages::settings.layout bare>
        {{-- Protection Overview Strip --}}
        @php
            $hasStrongAuth = ($canManageTwoFactor && $twoFactorEnabled) || ($canManagePasskeys && count($passkeys) > 0);
        @endphp
        <div class="student-glass-card rounded-2xl px-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $hasStrongAuth ? 'bg-[#ECFDF3] text-[#15803D] dark:bg-[#143020] dark:text-[#86EFAC]' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' }}">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        @if ($hasStrongAuth)
                            <path d="m9 12 2 2 4-4"/>
                        @endif
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900 dark:text-white">
                        {{ $hasStrongAuth ? __('Strong account protection') : __('Standard password protection') }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $hasStrongAuth ? __('Multi-factor verification is guarding your Campus Dining wallet and orders.') : __('Enable 2FA or add a passkey to protect your wallet balance and account.') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 text-xs">
                <span class="inline-flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-300">
                    <span class="h-2 w-2 rounded-full bg-[#16A34A]"></span>
                    {{ __('Password') }}
                </span>
                @if ($canManageTwoFactor)
                    <span class="inline-flex items-center gap-1.5 font-medium {{ $twoFactorEnabled ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
                        <span class="h-2 w-2 rounded-full {{ $twoFactorEnabled ? 'bg-[#16A34A]' : 'bg-amber-400' }}"></span>
                        {{ __('2FA') }}: {{ $twoFactorEnabled ? __('On') : __('Off') }}
                    </span>
                @endif
                @if ($canManagePasskeys)
                    <span class="inline-flex items-center gap-1.5 font-medium {{ count($passkeys) > 0 ? 'text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
                        <span class="h-2 w-2 rounded-full {{ count($passkeys) > 0 ? 'bg-[#16A34A]' : 'bg-slate-300 dark:bg-slate-600' }}"></span>
                        {{ __('Passkeys') }}: {{ count($passkeys) }}
                    </span>
                @endif
            </div>
        </div>

        {{-- Update Password Card --}}
        <section class="student-glass-card rounded-2xl p-6 sm:p-7">
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="lg:col-span-4 space-y-1.5">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Update password') }}</h3>
                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        {{ __('Use a long, random password — 12+ characters with mixed letters, numbers, and symbols.') }}
                    </p>
                </div>

                <form method="POST" wire:submit="updatePassword" class="lg:col-span-8 space-y-4">
                    <flux:input
                        wire:model="current_password"
                        :label="__('Current password')"
                        type="password"
                        required
                        autocomplete="current-password"
                        viewable
                        placeholder="••••••••"
                    />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input
                            wire:model="password"
                            :label="__('New password')"
                            type="password"
                            required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable
                            placeholder="••••••••"
                        />
                        <flux:input
                            wire:model="password_confirmation"
                            :label="__('Confirm password')"
                            type="password"
                            required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable
                            placeholder="••••••••"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                        <button
                            type="submit"
                            data-test="update-password-button"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#16A34A] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#15803D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#16A34A] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#131D17] cursor-pointer"
                        >
                            {{ __('Save password') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Two-Factor Authentication Card --}}
        @if ($canManageTwoFactor)
            <section class="student-glass-card rounded-2xl p-6 sm:p-7 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2.5">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Two-factor authentication') }}</h3>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $twoFactorEnabled ? 'bg-[#ECFDF3] text-[#15803D] dark:bg-[#143020] dark:text-[#86EFAC]' : 'bg-slate-100 text-slate-600 dark:bg-white/8 dark:text-slate-400' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $twoFactorEnabled ? 'bg-[#16A34A]' : 'bg-slate-400' }}"></span>
                                {{ $twoFactorEnabled ? __('Enabled') : __('Disabled') }}
                            </span>
                        </div>
                        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ __('Add an extra layer of security with a TOTP authenticator app during sign-in.') }}
                        </p>
                    </div>

                    <div wire:cloak>
                        @if ($twoFactorEnabled)
                            <button
                                type="button"
                                wire:click="confirmDisableTwoFactor"
                                data-test="open-disable-two-factor-modal"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-red-500/30 bg-red-500/8 px-3.5 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-500/15 dark:border-red-400/25 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 cursor-pointer"
                            >
                                {{ __('Disable 2FA') }}
                            </button>
                        @else
                            <flux:modal.trigger name="two-factor-setup-modal">
                                <button
                                    type="button"
                                    wire:click="$dispatch('start-two-factor-setup')"
                                    class="inline-flex items-center gap-2 rounded-xl bg-[#16A34A] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#15803D] cursor-pointer"
                                >
                                    {{ __('Enable 2FA') }}
                                </button>
                            </flux:modal.trigger>

                            <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                        @endif
                    </div>
                </div>

                @if ($twoFactorEnabled)
                    <div class="space-y-5" wire:cloak>
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            {{ __('You will be prompted for a secure, random pin from your phone authenticator app each time you sign in.') }}
                        </p>

                        <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />
                    </div>
                @endif
            </section>
        @endif

        {{-- Passkeys Card --}}
        @if ($canManagePasskeys)
            <section class="student-glass-card rounded-2xl p-6 sm:p-7 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Passkeys') }}</h3>
                        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ __('Passwordless sign-in using Touch ID, Apple Passwords, or Google Password Manager.') }}
                        </p>
                    </div>
                    @if (count($passkeys) > 0)
                        <span class="rounded-full bg-[#ECFDF3] px-2.5 py-0.5 text-[11px] font-semibold text-[#15803D] dark:bg-[#143020] dark:text-[#86EFAC]">
                            {{ trans_choice(':count registered|:count registered', count($passkeys), ['count' => count($passkeys)]) }}
                        </span>
                    @endif
                </div>

                <div class="space-y-4" wire:cloak>
                    @forelse ($passkeys as $passkey)
                        @if ($loop->first)
                            <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 dark:divide-white/8 dark:border-white/10">
                        @endif
                        <div class="flex items-center justify-between gap-4 py-3.5">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF3] text-[#15803D] dark:bg-[#143020] dark:text-[#86EFAC]">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>
                                    </svg>
                                </div>
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $passkey['name'] }}</p>
                                        @if ($passkey['authenticator'])
                                            <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:border-white/10 dark:bg-white/6 dark:text-slate-300">
                                                {{ $passkey['authenticator'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                        @if ($passkey['last_used_at_diff'])
                                            <span class="mx-1 opacity-50">•</span>
                                            {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="confirmDelete({{ $passkey['id'] }})"
                                aria-label="{{ __('Remove passkey') }}"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-500/10 hover:text-red-500 cursor-pointer"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                        @if ($loop->last)
                            </div>
                        @endif
                    @empty
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-t border-slate-200/80 pt-4 dark:border-white/10">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-white/6 dark:text-slate-400">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('No passkeys yet') }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Add a passkey to sign in without a password') }}</p>
                                </div>
                            </div>
                        </div>
                    @endforelse

                    <x-passkey-registration />
                </div>
            </section>
        @endif

        {{-- Security Activity Card --}}
        <section class="student-glass-card rounded-2xl p-6 sm:p-7 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Security activity') }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Recent sign-ins, failed attempts, and credential changes on your account.') }}
                    </p>
                </div>
                <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-white/10 dark:bg-white/6 dark:text-slate-300">
                    {{ __('Audit Log') }}
                </span>
            </div>

            @forelse ($this->recentSecurityEvents as $event)
                @if ($loop->first)
                    <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 dark:divide-white/8 dark:border-white/10">
                @endif
                @php
                    $tone = $event->badgeTone();
                    $dotClasses = match ($tone) {
                        'amber' => 'bg-amber-400',
                        'emerald' => 'bg-[#16A34A]',
                        default => 'bg-slate-400 dark:bg-slate-500',
                    };
                    $pillClasses = match ($tone) {
                        'amber' => 'bg-amber-500/12 text-amber-700 dark:text-amber-300',
                        'emerald' => 'bg-[#ECFDF3] text-[#15803D] dark:bg-[#143020] dark:text-[#86EFAC]',
                        default => 'bg-slate-100 text-slate-700 dark:bg-white/8 dark:text-slate-300',
                    };
                @endphp
                <div class="flex flex-col gap-1.5 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $dotClasses }}"></span>
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $pillClasses }}">
                                    {{ $event->label() }}
                                </span>
                                <span class="text-xs font-medium text-slate-900 dark:text-slate-100">
                                    {{ $event->description }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pl-5 sm:pl-0 shrink-0 text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ $event->deviceLabel() }}</span>
                        @if ($event->ip_address)
                            <span class="opacity-40">•</span>
                            <span class="font-mono text-[11px]">{{ $event->ip_address }}</span>
                        @endif
                        <span class="opacity-40">•</span>
                        <span class="tabular-nums">{{ $event->created_at?->diffForHumans() }}</span>
                    </div>
                </div>
                @if ($loop->last)
                    </div>
                @endif
            @empty
                <div class="border-t border-slate-200/80 pt-5 text-center dark:border-white/10">
                    <p class="text-xs font-medium text-slate-900 dark:text-white">{{ __('No recent security activity recorded yet') }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Sign-ins, password updates, and 2FA changes will appear here automatically.') }}</p>
                </div>
            @endforelse
        </section>
    </x-pages::settings.layout>

    <flux:modal
        name="disable-two-factor-modal"
        class="max-w-md md:min-w-md"
        @close="closeDisableTwoFactorModal"
        wire:model="showDisableTwoFactorModal"
    >
        <form wire:submit="disable" class="space-y-5">
            <div class="space-y-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-red-700 dark:bg-red-950/60 dark:text-red-300">
                    {{ __('Step-Up Verification') }}
                </span>
                <flux:heading size="lg">{{ __('Disable two-factor authentication?') }}</flux:heading>
                <flux:text>
                    {{ __('Turning off 2FA lowers your account protection and permanently invalidates your saved recovery codes. Confirm your current password to continue.') }}
                </flux:text>
            </div>

            <flux:input
                wire:model="disableTwoFactorPassword"
                :label="__('Current password')"
                type="password"
                required
                autocomplete="current-password"
                viewable
                placeholder="••••••••"
                data-test="disable-two-factor-password"
            />

            <div class="flex justify-end gap-2.5 pt-1">
                <button
                    type="button"
                    wire:click="closeDisableTwoFactorModal"
                    class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 cursor-pointer"
                >
                    {{ __('Cancel') }}
                </button>
                <button
                    type="submit"
                    data-test="confirm-disable-two-factor-button"
                    class="inline-flex items-center rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 cursor-pointer"
                >
                    {{ __('Confirm & Disable 2FA') }}
                </button>
            </div>
        </form>
    </flux:modal>

    <flux:modal
        name="delete-passkey-modal"
        class="max-w-md md:min-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <form wire:submit="deletePasskey" class="space-y-5">
            <div class="space-y-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-red-700 dark:bg-red-950/60 dark:text-red-300">
                    {{ __('Step-Up Verification') }}
                </span>
                <flux:heading size="lg">{{ __('Remove passkey') }}</flux:heading>
                <flux:text>
                    {{ __('Are you sure you want to remove the passkey ":name"? Confirm your current password to continue.', ['name' => $deletingPasskeyName]) }}
                </flux:text>
            </div>

            <flux:input
                wire:model="deletePasskeyPassword"
                :label="__('Current password')"
                type="password"
                required
                autocomplete="current-password"
                viewable
                placeholder="••••••••"
                data-test="delete-passkey-password"
            />

            <div class="flex justify-end gap-2.5 pt-1">
                <button
                    type="button"
                    wire:click="closeDeleteModal"
                    class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 cursor-pointer"
                >
                    {{ __('Cancel') }}
                </button>
                <button
                    type="submit"
                    data-test="confirm-delete-passkey-button"
                    class="inline-flex items-center rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 cursor-pointer"
                >
                    {{ __('Remove passkey') }}
                </button>
            </div>
        </form>
    </flux:modal>
</section>
