<?php

use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->loadRecoveryCodes();
    }

    /**
     * Generate new recovery codes for the user.
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    /**
     * Load the recovery codes for the user.
     */
    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            try {
                $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            } catch (Exception) {
                $this->addError('recoveryCodes', 'Failed to load recovery codes');

                $this->recoveryCodes = [];
            }
        }
    }
}; ?>

<div
    class="border-t border-slate-200/80 pt-5 dark:border-white/10 space-y-4"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <h4 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('2FA recovery codes') }}</h4>
            </div>
            <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                x-show="!showRecoveryCodes"
                @click="showRecoveryCodes = true;"
                aria-expanded="false"
                aria-controls="recovery-codes-section"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-[#16A34A]/40 hover:text-[#15803D] dark:border-white/12 dark:bg-white/5 dark:text-slate-200 dark:hover:border-[#16A34A]/40 dark:hover:text-[#86EFAC] cursor-pointer"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                </svg>
                {{ __('View recovery codes') }}
            </button>

            <button
                type="button"
                x-show="showRecoveryCodes"
                x-cloak
                @click="showRecoveryCodes = false"
                aria-expanded="true"
                aria-controls="recovery-codes-section"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 dark:border-white/12 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>
                </svg>
                {{ __('Hide recovery codes') }}
            </button>

            @if (filled($recoveryCodes))
                <button
                    type="button"
                    x-show="showRecoveryCodes"
                    x-cloak
                    wire:click="regenerateRecoveryCodes"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-transparent px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-white/12 dark:text-slate-300 dark:hover:bg-white/8 cursor-pointer"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>
                    </svg>
                    {{ __('Regenerate codes') }}
                </button>
            @endif
        </div>
    </div>

    <div
        x-show="showRecoveryCodes"
        x-transition
        id="recovery-codes-section"
        class="relative overflow-hidden"
        x-bind:aria-hidden="!showRecoveryCodes"
    >
        <div class="space-y-3 pt-1">
            @error('recoveryCodes')
                <flux:callout variant="danger" icon="x-circle" heading="{{$message}}"/>
            @enderror

            @if (filled($recoveryCodes))
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 rounded-xl border border-slate-200/80 bg-slate-50/80 p-4 font-mono text-xs text-slate-800 dark:border-white/10 dark:bg-black/25 dark:text-slate-200"
                    role="list"
                    aria-label="{{ __('Recovery codes') }}"
                >
                    @foreach($recoveryCodes as $code)
                        <div
                            role="listitem"
                            class="select-text py-0.5 tracking-wider"
                            wire:loading.class="opacity-50 animate-pulse"
                        >
                            {{ $code }}
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.') }}
                </p>
            @endif
        </div>
    </div>
</div>
