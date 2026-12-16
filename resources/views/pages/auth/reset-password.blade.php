<x-layouts::auth.landscape :title="__('Reset password')">
    <main
        x-data="{
            showPassword: false,
            showConfirmPassword: false,
            errors: {
                email: @js($errors->first('email') ?: null),
                password: @js($errors->first('password') ?: null),
                password_confirmation: @js($errors->first('password_confirmation') ?: null),
            },
            validateReset(event) {
                const emailEl = this.$refs.resetEmail;
                const passwordEl = this.$refs.resetPassword;
                const confirmEl = this.$refs.resetConfirmPassword;
                this.errors = { email: null, password: null, password_confirmation: null };

                if (!emailEl.value.trim()) {
                    this.errors.email = @js(__('Please enter your email address.'));
                } else if (emailEl.validity.typeMismatch) {
                    this.errors.email = @js(__('Please enter a valid email address.'));
                }

                if (!passwordEl.value) {
                    this.errors.password = @js(__('Please enter a new password.'));
                }

                if (!confirmEl.value) {
                    this.errors.password_confirmation = @js(__('Please confirm your new password.'));
                } else if (passwordEl.value && confirmEl.value !== passwordEl.value) {
                    this.errors.password_confirmation = @js(__('Passwords do not match.'));
                }

                const firstInvalid = this.errors.email ? emailEl
                    : (this.errors.password ? passwordEl
                    : (this.errors.password_confirmation ? confirmEl : null));

                if (firstInvalid) {
                    event.preventDefault();
                    firstInvalid.focus();
                }
            },
        }"
        class="auth-card-slider is-forgot relative w-full max-w-[430px] rounded-[24px] px-7 py-9 sm:px-10 sm:py-10 flex flex-col justify-center overflow-hidden"
    >
        <div class="mx-auto w-11 h-11 rounded-2xl bg-[#193738]/12 border border-[#193738]/15 flex items-center justify-center text-[#193738] mb-4">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
        </div>

        <div class="mb-6 text-center">
            <h1 class="text-[26px] sm:text-[28px] font-bold tracking-tight text-[#111827] leading-tight">
                {{ __('Reset password') }}
            </h1>
            <p class="mt-1.5 text-[13px] font-normal text-slate-700 leading-relaxed">
                {{ __('Please enter your new password below.') }}
            </p>
        </div>

        @if (session('status'))
            <div role="status" class="mb-4 rounded-2xl bg-emerald-950/85 border border-emerald-400/45 px-4 py-3 text-xs font-medium text-emerald-100 backdrop-blur-sm flex items-start gap-2">
                <svg class="w-4 h-4 text-emerald-300 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" @submit="validateReset($event)" novalidate class="flex flex-col">
            @csrf

            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <div>
                <label for="reset-email" class="block text-[12px] font-medium text-slate-800 mb-1.5">
                    {{ __('Email') }}
                </label>
                <input
                    id="reset-email"
                    x-ref="resetEmail"
                    name="email"
                    type="email"
                    value="{{ old('email', request('email')) }}"
                    @input="errors.email = null"
                    required
                    autocomplete="username"
                    spellcheck="false"
                    autocapitalize="none"
                    enterkeyhint="next"
                    placeholder="mail@abc.com"
                    :aria-invalid="errors.email ? 'true' : null"
                    :aria-describedby="errors.email ? 'reset-email-error' : null"
                    :class="errors.email ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200/80'"
                    class="w-full h-11 rounded-full bg-white px-5 text-[13px] text-slate-900 placeholder:text-slate-400 border shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                />
                <p
                    x-show="errors.email"
                    x-cloak
                    id="reset-email-error"
                    role="alert"
                    class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                >
                    <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-text="errors.email"></span>
                </p>
            </div>

            <div class="mt-3.5">
                <label for="reset-password" class="block text-[12px] font-medium text-slate-800 mb-1.5">
                    {{ __('Password') }}
                </label>
                <div class="relative">
                    <input
                        id="reset-password"
                        x-ref="resetPassword"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        @input="errors.password = null"
                        required
                        autofocus
                        autocomplete="new-password"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        enterkeyhint="next"
                        placeholder="••••••••••••"
                        :aria-invalid="errors.password ? 'true' : null"
                        :aria-describedby="errors.password ? 'reset-password-error' : null"
                        :class="errors.password ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200/80'"
                        class="w-full h-11 rounded-full bg-white px-5 pr-11 text-[13px] text-slate-900 placeholder:text-slate-400 border shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-pressed="showPassword.toString()"
                        aria-label="{{ __('Toggle password visibility') }}"
                        class="absolute right-3.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183839] rounded-full"
                    >
                        <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.828 2.826M9.363 5.365A9.466 9.466 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.72 9.72 0 0 1-1.918 3.36m-3.046 2.263A9.467 9.467 0 0 1 12 19c-4.477 0-8.268-2.943-9.542-7a9.724 9.724 0 0 1 2.755-4.382" />
                        </svg>
                    </button>
                </div>
                <p
                    x-show="errors.password"
                    x-cloak
                    id="reset-password-error"
                    role="alert"
                    class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                >
                    <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-text="errors.password"></span>
                </p>
            </div>

            <div class="mt-3.5">
                <label for="reset-password-confirmation" class="block text-[12px] font-medium text-slate-800 mb-1.5">
                    {{ __('Confirm password') }}
                </label>
                <div class="relative">
                    <input
                        id="reset-password-confirmation"
                        x-ref="resetConfirmPassword"
                        name="password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        @input="errors.password_confirmation = null"
                        required
                        autocomplete="new-password"
                        enterkeyhint="done"
                        placeholder="••••••••••••"
                        :aria-invalid="errors.password_confirmation ? 'true' : null"
                        :aria-describedby="errors.password_confirmation ? 'reset-password-confirmation-error' : null"
                        :class="errors.password_confirmation ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200/80'"
                        class="w-full h-11 rounded-full bg-white px-5 pr-11 text-[13px] text-slate-900 placeholder:text-slate-400 border shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                    />
                    <button
                        type="button"
                        @click="showConfirmPassword = !showConfirmPassword"
                        :aria-pressed="showConfirmPassword.toString()"
                        aria-label="{{ __('Toggle password visibility') }}"
                        class="absolute right-3.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183839] rounded-full"
                    >
                        <svg x-show="!showConfirmPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showConfirmPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.828 2.826M9.363 5.365A9.466 9.466 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.72 9.72 0 0 1-1.918 3.36m-3.046 2.263A9.467 9.467 0 0 1 12 19c-4.477 0-8.268-2.943-9.542-7a9.724 9.724 0 0 1 2.755-4.382" />
                        </svg>
                    </button>
                </div>
                <p
                    x-show="errors.password_confirmation"
                    x-cloak
                    id="reset-password-confirmation-error"
                    role="alert"
                    class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                >
                    <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-text="errors.password_confirmation"></span>
                </p>
            </div>

            <button
                type="submit"
                data-test="reset-password-button"
                class="mt-5 w-full h-11 rounded-full bg-[#193738] hover:bg-[#12292A] active:scale-[0.99] text-white text-[13px] font-semibold shadow-[0_6px_18px_rgba(12,30,31,0.24)] transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738]"
            >
                {{ __('Reset password') }}
            </button>
        </form>

        <div class="mt-5 flex items-center justify-center">
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="inline-flex items-center gap-1.5 text-[12px] font-medium text-slate-800 hover:text-slate-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738] rounded-full py-1 px-2"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>{{ __('Back to login') }}</span>
            </a>
        </div>
    </main>
</x-layouts::auth.landscape>
