@props([
    'initialMode' => 'login',
])

@assets
@vite('resources/js/passkeys.js')
@endassets

@php
    $appLabel = config('app.name') === 'Laravel' ? 'Cafeteria' : config('app.name');
    $loginTitle = __('Log in').' - '.config('app.name', 'Laravel');
    $registerTitle = __('Register').' - '.config('app.name', 'Laravel');
    $forgotTitle = __('Forgot password').' - '.config('app.name', 'Laravel');
    $initialTitle = match ($initialMode) {
        'register' => __('Register'),
        'forgot' => __('Forgot password'),
        default => __('Log in'),
    };
    $loginEmailError = $initialMode === 'login' ? ($errors->first('email') ?: null) : null;
    $loginPasswordError = $initialMode === 'login' ? ($errors->first('password') ?: null) : null;
    $regNameError = $initialMode === 'register' ? ($errors->first('name') ?: null) : null;
    $regEmailError = $initialMode === 'register' ? ($errors->first('email') ?: null) : null;
    $regPasswordError = $initialMode === 'register' ? ($errors->first('password') ?: null) : null;
    $regConfirmError = $initialMode === 'register' ? ($errors->first('password_confirmation') ?: null) : null;
    $forgotEmailError = $initialMode === 'forgot' ? ($errors->first('email') ?: null) : null;
@endphp

<x-layouts::auth.landscape :title="$initialTitle">
    <main
        x-data="{
            mode: @js($initialMode),
            animated: false,
            showLoginPassword: false,
            showRegisterPassword: false,
            showRegisterConfirmPassword: false,
            loginErrors: {
                email: @js($loginEmailError),
                password: @js($loginPasswordError),
            },
            registerErrors: {
                name: @js($regNameError),
                email: @js($regEmailError),
                password: @js($regPasswordError),
                password_confirmation: @js($regConfirmError),
            },
            forgotEmail: @js($initialMode === 'forgot' ? old('email', '') : ''),
            forgotLoading: false,
            forgotStatus: @js($initialMode === 'forgot' ? session('status') : null),
            forgotError: @js($forgotEmailError),
            passkeySupported: false,
            passkeyLoading: false,
            passkeyError: null,
            init() {
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        this.animated = true;
                    });
                });
                this.passkeySupported = Boolean(window.Passkeys?.isSupported());
                window.addEventListener('passkeys:ready', () => {
                    this.passkeySupported = Boolean(window.Passkeys?.isSupported());
                }, { once: true });
            },
            switchMode(target, push = true) {
                if (this.mode === target) return;

                if (target === 'forgot' && !this.forgotEmail && this.$refs.loginEmail?.value) {
                    this.forgotEmail = this.$refs.loginEmail.value;
                }

                this.mode = target;

                if (push) {
                    const nextUrl = target === 'register'
                        ? @js(route('register'))
                        : (target === 'forgot' && @js(Route::has('password.request'))
                            ? @js(Route::has('password.request') ? route('password.request') : route('login'))
                            : @js(route('login')));
                    window.history.pushState({ mode: target }, '', nextUrl);
                }

                document.title = target === 'register'
                    ? @js($registerTitle)
                    : (target === 'forgot' ? @js($forgotTitle) : @js($loginTitle));

                this.$nextTick(() => {
                    const heading = target === 'register'
                        ? this.$refs.registerHeading
                        : (target === 'forgot' ? this.$refs.forgotHeading : this.$refs.loginHeading);
                    heading?.focus({ preventScroll: true });
                });
            },
            handlePopState() {
                const path = window.location.pathname;
                if (path.endsWith('/register')) {
                    this.switchMode('register', false);
                } else if (path.endsWith('/forgot-password')) {
                    this.switchMode('forgot', false);
                } else {
                    this.switchMode('login', false);
                }
            },
            validateLogin(event) {
                const emailEl = this.$refs.loginEmail;
                const passwordEl = this.$refs.loginPassword;
                this.loginErrors = { email: null, password: null };

                if (!emailEl.value.trim()) {
                    this.loginErrors.email = @js(__('Please enter your email address.'));
                } else if (emailEl.validity.typeMismatch) {
                    this.loginErrors.email = @js(__('Please enter a valid email address.'));
                }

                if (!passwordEl.value) {
                    this.loginErrors.password = @js(__('Please enter your password.'));
                }

                if (this.loginErrors.email || this.loginErrors.password) {
                    event.preventDefault();
                    (this.loginErrors.email ? emailEl : passwordEl).focus();
                }
            },
            validateRegister(event) {
                const nameEl = this.$refs.registerName;
                const emailEl = this.$refs.registerEmail;
                const passwordEl = this.$refs.registerPassword;
                const confirmEl = this.$refs.registerConfirmPassword;
                this.registerErrors = { name: null, email: null, password: null, password_confirmation: null };

                if (!nameEl.value.trim()) {
                    this.registerErrors.name = @js(__('Please enter your full name.'));
                }

                if (!emailEl.value.trim()) {
                    this.registerErrors.email = @js(__('Please enter your email address.'));
                } else if (emailEl.validity.typeMismatch) {
                    this.registerErrors.email = @js(__('Please enter a valid email address.'));
                }

                if (!passwordEl.value) {
                    this.registerErrors.password = @js(__('Please create a password.'));
                }

                if (!confirmEl.value) {
                    this.registerErrors.password_confirmation = @js(__('Please confirm your password.'));
                } else if (passwordEl.value && confirmEl.value !== passwordEl.value) {
                    this.registerErrors.password_confirmation = @js(__('Passwords do not match.'));
                }

                const firstInvalid = this.registerErrors.name ? nameEl
                    : (this.registerErrors.email ? emailEl
                    : (this.registerErrors.password ? passwordEl
                    : (this.registerErrors.password_confirmation ? confirmEl : null)));

                if (firstInvalid) {
                    event.preventDefault();
                    firstInvalid.focus();
                }
            },
            async submitForgotPassword(event) {
                if (this.forgotLoading) return;
                this.forgotStatus = null;
                this.forgotError = null;

                const emailEl = this.$refs.forgotEmailInput;
                if (!this.forgotEmail.trim()) {
                    this.forgotError = @js(__('Please enter your email address.'));
                    emailEl?.focus();
                    return;
                }
                if (emailEl?.validity.typeMismatch) {
                    this.forgotError = @js(__('Please enter a valid email address.'));
                    emailEl?.focus();
                    return;
                }

                this.forgotLoading = true;

                const form = event.target;
                const formData = new FormData(form);

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': formData.get('_token') || '',
                        },
                        body: formData,
                    });

                    const data = await response.json().catch(() => ({}));

                    if (response.ok) {
                        this.forgotStatus = data.message || @js(__('A reset link will be sent if the account exists.'));
                    } else if (response.status === 422) {
                        this.forgotError = data.errors?.email?.[0] || data.message || @js(__('Please enter a valid email address.'));
                    } else if (response.status === 429) {
                        this.forgotError = data.message || @js(__('Too many reset attempts. Please wait a moment and try again.'));
                    } else {
                        this.forgotError = data.message || @js(__('Unable to send reset link right now. Please try again.'));
                    }
                } catch (e) {
                    this.forgotError = @js(__('Network error while sending reset link. Please try again.'));
                } finally {
                    this.forgotLoading = false;
                }
            },
            async verifyPasskey() {
                this.passkeyLoading = true;
                this.passkeyError = null;
                try {
                    const response = await window.Passkeys.verify({
                        routes: {
                            options: '{{ route('passkey.login-options') }}',
                            submit: '{{ route('passkey.login') }}',
                        },
                    });
                    Livewire.navigate(response.redirect || '/');
                } catch (e) {
                    if (e.constructor?.name !== 'UserCancelledError') {
                        this.passkeyError = e.message;
                    }
                } finally {
                    this.passkeyLoading = false;
                }
            },
        }"
        @popstate.window="handlePopState()"
        :class="{
            'is-animated': animated,
            'is-register': mode === 'register',
            'is-forgot': mode === 'forgot',
            'py-9 sm:py-10': mode === 'forgot',
            'py-9 sm:py-11': mode !== 'forgot',
        }"
        class="auth-card-slider relative w-full max-w-[430px] rounded-[24px] px-7 sm:px-10 flex flex-col justify-center overflow-hidden {{ $initialMode === 'forgot' ? 'is-forgot py-9 sm:py-10' : ($initialMode === 'register' ? 'is-register py-9 sm:py-11' : 'py-9 sm:py-11') }}"
    >
        <div class="relative w-full">
            <!-- LOGIN PANEL (Left) -->
            <section
                aria-labelledby="login-heading"
                :class="{ 'is-inactive': mode !== 'login' }"
                :inert="mode !== 'login'"
                @if($initialMode !== 'login') inert @endif
                class="auth-panel w-full flex flex-col {{ $initialMode !== 'login' ? 'is-inactive' : '' }}"
            >
                <div class="mb-6">
                    <h1
                        id="login-heading"
                        x-ref="loginHeading"
                        tabindex="-1"
                        class="text-[31px] sm:text-[33px] font-bold tracking-tight text-[#111827] leading-tight focus:outline-none"
                    >
                        {{ __('Welcome') }}
                    </h1>
                    <p class="mt-1.5 text-[13px] font-normal text-[#1E293B]/85">
                        {{ __('Login to access your :app account', ['app' => $appLabel]) }}
                    </p>
                </div>

                @if ($initialMode === 'login' && session('status'))
                    <div role="status" class="mb-4 rounded-2xl bg-emerald-950/85 border border-emerald-400/45 px-4 py-2.5 text-xs font-medium text-emerald-100 backdrop-blur-sm flex items-start gap-2">
                        <svg class="w-4 h-4 text-emerald-300 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-4 rounded-2xl bg-rose-50/95 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-800 shadow-xs flex items-start gap-2">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <div x-show="passkeyError" x-cloak role="alert" class="mb-4 rounded-2xl bg-rose-50/95 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-800 shadow-xs flex items-start gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-text="passkeyError"></span>
                </div>

                <form method="POST" action="{{ route('login.store') }}" @submit="validateLogin($event)" novalidate class="flex flex-col">
                    @csrf

                    <div>
                        <label for="login-email" class="block text-[12px] font-medium text-[#1E293B]/90 mb-1.5">
                            {{ __('Email') }}
                        </label>
                        <input
                            id="login-email"
                            x-ref="loginEmail"
                            name="email"
                            type="email"
                            value="{{ $initialMode === 'login' ? old('email') : '' }}"
                            @input="loginErrors.email = null"
                            required
                            @if($initialMode === 'login' && ! $loginPasswordError) autofocus @endif
                            autocomplete="username"
                            spellcheck="false"
                            autocapitalize="none"
                            enterkeyhint="next"
                            placeholder="mail@abc.com"
                            :aria-invalid="loginErrors.email ? 'true' : null"
                            :aria-describedby="loginErrors.email ? 'login-email-error' : null"
                            :class="loginErrors.email ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95'"
                            class="w-full h-11 rounded-full bg-white px-5 text-[13px] text-slate-900 placeholder:text-slate-400 border {{ $loginEmailError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95' }} shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                        />
                        <p
                            x-show="loginErrors.email"
                            @if(! $loginEmailError) x-cloak @endif
                            id="login-email-error"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                        >
                            <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span x-text="loginErrors.email">{{ $loginEmailError }}</span>
                        </p>
                    </div>

                    <div class="mt-4">
                        <label for="login-password" class="block text-[12px] font-medium text-[#1E293B]/90 mb-1.5">
                            {{ __('Password') }}
                        </label>
                        <div class="relative">
                            <input
                                id="login-password"
                                x-ref="loginPassword"
                                name="password"
                                :type="showLoginPassword ? 'text' : 'password'"
                                @input="loginErrors.password = null"
                                required
                                @if($initialMode === 'login' && $loginPasswordError) autofocus @endif
                                autocomplete="current-password"
                                enterkeyhint="done"
                                placeholder="••••••••••••"
                                :aria-invalid="loginErrors.password ? 'true' : null"
                                :aria-describedby="loginErrors.password ? 'login-password-error' : null"
                                :class="loginErrors.password ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95'"
                                class="w-full h-11 rounded-full bg-white px-5 pr-11 text-[13px] text-slate-900 placeholder:text-slate-400 border {{ $loginPasswordError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95' }} shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                            />
                            <button
                                type="button"
                                @click="showLoginPassword = !showLoginPassword"
                                :aria-pressed="showLoginPassword.toString()"
                                aria-label="{{ __('Toggle password visibility') }}"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183839] rounded-full"
                            >
                                <svg x-show="!showLoginPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg x-show="showLoginPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.828 2.826M9.363 5.365A9.466 9.466 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.72 9.72 0 0 1-1.918 3.36m-3.046 2.263A9.467 9.467 0 0 1 12 19c-4.477 0-8.268-2.943-9.542-7a9.724 9.724 0 0 1 2.755-4.382" />
                                </svg>
                            </button>
                        </div>
                        <p
                            x-show="loginErrors.password"
                            @if(! $loginPasswordError) x-cloak @endif
                            id="login-password-error"
                            role="alert"
                            class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                        >
                            <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span x-text="loginErrors.password">{{ $loginPasswordError }}</span>
                        </p>
                    </div>

                    <div class="mt-3.5 flex items-center justify-between gap-3 text-[12px]">
                        <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="size-3.5 rounded-[4px] border border-[#193738]/70 bg-white/90 text-[#193738] accent-[#193738] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738] cursor-pointer"
                            />
                            <span class="font-medium text-slate-800">
                                {{ __('Remember Me') }}
                            </span>
                        </label>

                        @if (Route::has('password.request'))
                            <a
                                href="{{ route('password.request') }}"
                                @click.prevent="switchMode('forgot')"
                                data-test="switch-to-forgot"
                                class="font-medium text-slate-900 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738] rounded-xs cursor-pointer"
                            >
                                {{ __('Forgot Password?') }}
                            </a>
                        @endif
                    </div>

                    <button
                        type="submit"
                        data-test="login-button"
                        class="mt-5 w-full h-11 rounded-full bg-[#193738] hover:bg-[#12292A] active:scale-[0.99] text-white text-[13px] font-semibold shadow-[0_6px_18px_rgba(12,30,31,0.28)] transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                    >
                        {{ __('Login') }}
                    </button>
                </form>

                <div class="my-5 flex items-center gap-3">
                    <div class="flex-1 border-t border-dashed border-white/55"></div>
                    <span class="text-[11.5px] font-medium text-white/95 drop-shadow-[0_1px_2px_rgba(0,0,0,0.45)] whitespace-nowrap">
                        {{ __('or Sign in Google') }}
                    </span>
                    <div class="flex-1 border-t border-dashed border-white/55"></div>
                </div>

                <a
                    href="{{ route('auth.google') }}"
                    class="w-full h-11 rounded-full bg-white hover:bg-slate-50 active:scale-[0.99] text-slate-800 text-[13px] font-medium shadow-[0_4px_14px_rgba(15,23,42,0.12)] flex items-center justify-center gap-2.5 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738]"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                    </svg>
                    <span>{{ __('Continue with Google') }}</span>
                </a>

                <div class="mt-5 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-[11.5px] text-white/90 drop-shadow-[0_1px_2px_rgba(0,0,0,0.35)]">
                    <template x-if="passkeySupported">
                        <button
                            type="button"
                            @click="verifyPasskey()"
                            :disabled="passkeyLoading"
                            class="inline-flex items-center gap-1 font-medium text-white hover:underline cursor-pointer disabled:opacity-60"
                        >
                            <span x-show="!passkeyLoading">{{ __('Use a passkey') }}</span>
                            <span x-show="passkeyLoading" x-cloak>{{ __('Authenticating...') }}</span>
                        </button>
                    </template>

                    <span x-show="passkeySupported" x-cloak aria-hidden="true" class="text-white/50">•</span>

                    @if (Route::has('register'))
                        <span>
                            {{ __('New here?') }}
                            <a
                                href="{{ route('register') }}"
                                @click.prevent="switchMode('register')"
                                data-test="switch-to-register"
                                class="font-semibold text-white hover:underline cursor-pointer"
                            >
                                {{ __('Create account') }}
                            </a>
                        </span>
                    @endif
                </div>
            </section>

            <!-- FORGOT PASSWORD PANEL (Center) -->
            @if (Route::has('password.request'))
                <section
                    aria-labelledby="forgot-heading"
                    :class="{ 'is-inactive': mode !== 'forgot' }"
                    :inert="mode !== 'forgot'"
                    @if($initialMode !== 'forgot') inert @endif
                    class="auth-panel w-full flex flex-col {{ $initialMode !== 'forgot' ? 'is-inactive' : '' }}"
                >
                    <div class="mx-auto w-11 h-11 rounded-2xl bg-[#193738]/12 border border-[#193738]/15 flex items-center justify-center text-[#193738] mb-4">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                        </svg>
                    </div>

                    <div class="mb-6 text-center">
                        <h1
                            id="forgot-heading"
                            x-ref="forgotHeading"
                            tabindex="-1"
                            class="text-[26px] sm:text-[28px] font-bold tracking-tight text-[#111827] leading-tight focus:outline-none"
                        >
                            {{ __('Forgot password?') }}
                        </h1>
                        <p class="mt-1.5 text-[13px] font-normal text-slate-700 leading-relaxed max-w-[300px] mx-auto">
                            {{ __('Enter your email and we will send you a password reset link.') }}
                        </p>
                    </div>

                    <div
                        x-show="forgotStatus"
                        x-cloak
                        role="status"
                        aria-live="polite"
                        class="mb-4 rounded-2xl bg-emerald-950/85 border border-emerald-400/45 px-4 py-3 text-xs font-medium text-emerald-100 backdrop-blur-sm flex items-start gap-2.5"
                    >
                        <svg class="w-4 h-4 text-emerald-300 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span x-text="forgotStatus"></span>
                    </div>

                    <form method="POST" action="{{ route('password.email') }}" @submit.prevent="submitForgotPassword($event)" novalidate class="flex flex-col">
                        @csrf

                        <div>
                            <label for="forgot-email" class="block text-[12px] font-medium text-slate-800 mb-1.5">
                                {{ __('Email') }}
                            </label>
                            <input
                                id="forgot-email"
                                x-ref="forgotEmailInput"
                                name="email"
                                type="email"
                                x-model="forgotEmail"
                                @input="forgotError = null"
                                required
                                @if($initialMode === 'forgot') autofocus @endif
                                autocomplete="username"
                                spellcheck="false"
                                autocapitalize="none"
                                enterkeyhint="send"
                                placeholder="mail@abc.com"
                                :aria-invalid="forgotError ? 'true' : null"
                                :aria-describedby="forgotError ? 'forgot-email-error' : null"
                                :class="forgotError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200/80'"
                                class="w-full h-11 rounded-full bg-white px-5 text-[13px] text-slate-900 placeholder:text-slate-400 border shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                            />
                            <p
                                x-show="forgotError"
                                @if(! $forgotEmailError) x-cloak @endif
                                id="forgot-email-error"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span x-text="forgotError">{{ $forgotEmailError }}</span>
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="forgotLoading"
                            data-test="email-password-reset-link-button"
                            class="mt-4 w-full h-11 rounded-full bg-[#193738] hover:bg-[#12292A] active:scale-[0.99] text-white text-[13px] font-semibold shadow-[0_6px_18px_rgba(12,30,31,0.24)] transition cursor-pointer disabled:opacity-70 inline-flex items-center justify-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738]"
                        >
                            <svg x-show="forgotLoading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span x-show="!forgotLoading">{{ __('Send reset link') }}</span>
                            <span x-show="forgotLoading" x-cloak>{{ __('Sending reset link...') }}</span>
                        </button>
                    </form>

                    <div class="mt-5 flex items-center justify-center">
                        <button
                            type="button"
                            @click="switchMode('login')"
                            data-test="back-to-login"
                            class="inline-flex items-center gap-1.5 text-[12px] font-medium text-slate-800 hover:text-slate-950 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738] rounded-full py-1 px-2"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>{{ __('Back to login') }}</span>
                        </button>
                    </div>
                </section>
            @endif

            <!-- REGISTER PANEL (Right) -->
            @if (Route::has('register'))
                <section
                    aria-labelledby="register-heading"
                    :class="{ 'is-inactive': mode !== 'register' }"
                    :inert="mode !== 'register'"
                    @if($initialMode !== 'register') inert @endif
                    class="auth-panel w-full flex flex-col {{ $initialMode !== 'register' ? 'is-inactive' : '' }}"
                >
                    <div class="mb-5">
                        <h1
                            id="register-heading"
                            x-ref="registerHeading"
                            tabindex="-1"
                            class="text-[29px] sm:text-[31px] font-bold tracking-tight text-[#111827] leading-tight focus:outline-none"
                        >
                            {{ __('Create account') }}
                        </h1>
                        <p class="mt-1 text-[13px] font-normal text-[#1E293B]/85">
                            {{ __('Sign up to access your :app account', ['app' => $appLabel]) }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('register.store') }}" @submit="validateRegister($event)" novalidate class="flex flex-col">
                        @csrf

                        <div>
                            <label for="register-name" class="block text-[12px] font-medium text-[#1E293B]/90 mb-1">
                                {{ __('Name') }}
                            </label>
                            <input
                                id="register-name"
                                x-ref="registerName"
                                name="name"
                                type="text"
                                value="{{ $initialMode === 'register' ? old('name') : '' }}"
                                @input="registerErrors.name = null"
                                required
                                @if($initialMode === 'register') autofocus @endif
                                autocomplete="name"
                                enterkeyhint="next"
                                placeholder="{{ __('Full name') }}"
                                :aria-invalid="registerErrors.name ? 'true' : null"
                                :aria-describedby="registerErrors.name ? 'register-name-error' : null"
                                :class="registerErrors.name ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95'"
                                class="w-full h-10.5 rounded-full bg-white px-5 text-[13px] text-slate-900 placeholder:text-slate-400 border {{ $regNameError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95' }} shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                            />
                            <p
                                x-show="registerErrors.name"
                                @if(! $regNameError) x-cloak @endif
                                id="register-name-error"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span x-text="registerErrors.name">{{ $regNameError }}</span>
                            </p>
                        </div>

                        <div class="mt-3">
                            <label for="register-email" class="block text-[12px] font-medium text-[#1E293B]/90 mb-1">
                                {{ __('Email') }}
                            </label>
                            <input
                                id="register-email"
                                x-ref="registerEmail"
                                name="email"
                                type="email"
                                value="{{ $initialMode === 'register' ? old('email') : '' }}"
                                @input="registerErrors.email = null"
                                required
                                autocomplete="username"
                                spellcheck="false"
                                autocapitalize="none"
                                enterkeyhint="next"
                                placeholder="mail@abc.com"
                                :aria-invalid="registerErrors.email ? 'true' : null"
                                :aria-describedby="registerErrors.email ? 'register-email-error' : null"
                                :class="registerErrors.email ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95'"
                                class="w-full h-10.5 rounded-full bg-white px-5 text-[13px] text-slate-900 placeholder:text-slate-400 border {{ $regEmailError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95' }} shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                            />
                            <p
                                x-show="registerErrors.email"
                                @if(! $regEmailError) x-cloak @endif
                                id="register-email-error"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span x-text="registerErrors.email">{{ $regEmailError }}</span>
                            </p>
                        </div>

                        <div class="mt-3">
                            <label for="register-password" class="block text-[12px] font-medium text-[#1E293B]/90 mb-1">
                                {{ __('Password') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="register-password"
                                    x-ref="registerPassword"
                                    name="password"
                                    :type="showRegisterPassword ? 'text' : 'password'"
                                    @input="registerErrors.password = null"
                                    required
                                    autocomplete="new-password"
                                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                                    enterkeyhint="next"
                                    placeholder="••••••••••••"
                                    :aria-invalid="registerErrors.password ? 'true' : null"
                                    :aria-describedby="registerErrors.password ? 'register-password-error' : null"
                                    :class="registerErrors.password ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95'"
                                    class="w-full h-10.5 rounded-full bg-white px-5 pr-11 text-[13px] text-slate-900 placeholder:text-slate-400 border {{ $regPasswordError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95' }} shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                                />
                                <button
                                    type="button"
                                    @click="showRegisterPassword = !showRegisterPassword"
                                    :aria-pressed="showRegisterPassword.toString()"
                                    aria-label="{{ __('Toggle password visibility') }}"
                                    class="absolute right-3.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183839] rounded-full"
                                >
                                    <svg x-show="!showRegisterPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showRegisterPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.828 2.826M9.363 5.365A9.466 9.466 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.72 9.72 0 0 1-1.918 3.36m-3.046 2.263A9.467 9.467 0 0 1 12 19c-4.477 0-8.268-2.943-9.542-7a9.724 9.724 0 0 1 2.755-4.382" />
                                    </svg>
                                </button>
                            </div>
                            <p
                                x-show="registerErrors.password"
                                @if(! $regPasswordError) x-cloak @endif
                                id="register-password-error"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span x-text="registerErrors.password">{{ $regPasswordError }}</span>
                            </p>
                        </div>

                        <div class="mt-3">
                            <label for="register-password-confirmation" class="block text-[12px] font-medium text-[#1E293B]/90 mb-1">
                                {{ __('Confirm password') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="register-password-confirmation"
                                    x-ref="registerConfirmPassword"
                                    name="password_confirmation"
                                    :type="showRegisterConfirmPassword ? 'text' : 'password'"
                                    @input="registerErrors.password_confirmation = null"
                                    required
                                    autocomplete="new-password"
                                    enterkeyhint="done"
                                    placeholder="••••••••••••"
                                    :aria-invalid="registerErrors.password_confirmation ? 'true' : null"
                                    :aria-describedby="registerErrors.password_confirmation ? 'register-password-confirmation-error' : null"
                                    :class="registerErrors.password_confirmation ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95'"
                                    class="w-full h-10.5 rounded-full bg-white px-5 pr-11 text-[13px] text-slate-900 placeholder:text-slate-400 border {{ $regConfirmError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-white/95' }} shadow-[0_2px_10px_rgba(15,23,42,0.06)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#183839]/40"
                                />
                                <button
                                    type="button"
                                    @click="showRegisterConfirmPassword = !showRegisterConfirmPassword"
                                    :aria-pressed="showRegisterConfirmPassword.toString()"
                                    aria-label="{{ __('Toggle password visibility') }}"
                                    class="absolute right-3.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183839] rounded-full"
                                >
                                    <svg x-show="!showRegisterConfirmPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showRegisterConfirmPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.828 2.826M9.363 5.365A9.466 9.466 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.72 9.72 0 0 1-1.918 3.36m-3.046 2.263A9.467 9.467 0 0 1 12 19c-4.477 0-8.268-2.943-9.542-7a9.724 9.724 0 0 1 2.755-4.382" />
                                    </svg>
                                </button>
                            </div>
                            <p
                                x-show="registerErrors.password_confirmation"
                                @if(! $regConfirmError) x-cloak @endif
                                id="register-password-confirmation-error"
                                role="alert"
                                class="mt-1.5 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/95 border border-rose-200/90 text-[12px] font-medium text-rose-800 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span x-text="registerErrors.password_confirmation">{{ $regConfirmError }}</span>
                            </p>
                        </div>

                        <button
                            type="submit"
                            data-test="register-user-button"
                            class="mt-5 w-full h-11 rounded-full bg-[#193738] hover:bg-[#12292A] active:scale-[0.99] text-white text-[13px] font-semibold shadow-[0_6px_18px_rgba(12,30,31,0.28)] transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                        >
                            {{ __('Create account') }}
                        </button>
                    </form>

                    <div class="my-4 flex items-center gap-3">
                        <div class="flex-1 border-t border-dashed border-white/55"></div>
                        <span class="text-[11.5px] font-medium text-white/95 drop-shadow-[0_1px_2px_rgba(0,0,0,0.45)] whitespace-nowrap">
                            {{ __('or Sign in Google') }}
                        </span>
                        <div class="flex-1 border-t border-dashed border-white/55"></div>
                    </div>

                    <a
                        href="{{ route('auth.google') }}"
                        class="w-full h-10.5 rounded-full bg-white hover:bg-slate-50 active:scale-[0.99] text-slate-800 text-[13px] font-medium shadow-[0_4px_14px_rgba(15,23,42,0.12)] flex items-center justify-center gap-2.5 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#193738]"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                        </svg>
                        <span>{{ __('Continue with Google') }}</span>
                    </a>

                    <div class="mt-4 text-center text-[11.5px] text-white/90 drop-shadow-[0_1px_2px_rgba(0,0,0,0.35)]">
                        <span>{{ __('Already have an account?') }}</span>
                        <a
                            href="{{ route('login') }}"
                            @click.prevent="switchMode('login')"
                            data-test="switch-to-login"
                            class="font-semibold text-white hover:underline cursor-pointer ms-1"
                        >
                            {{ __('Log in') }}
                        </a>
                    </div>
                </section>
            @endif
        </div>
    </main>
</x-layouts::auth.landscape>
