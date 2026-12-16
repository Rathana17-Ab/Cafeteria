@props([
    'title' => null,
    'fullBleed' => false,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">

    <title>{{ $title ?? 'Campus Cafeteria' }} - {{ config('app.name', 'CampusBite') }}</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        try {
            if (!localStorage.getItem('campus_dining_theme_v2') || !localStorage.getItem('flux.appearance')) {
                localStorage.setItem('flux.appearance', 'light');
                localStorage.setItem('campus_dining_theme_v2', '1');
            }
        } catch (e) {}
    </script>
    @fluxAppearance
</head>

<body class="student-body min-h-screen flex flex-col antialiased selection:bg-[#FF6B00]/20 pb-[68px] lg:pb-0">
    @php
        $cartCount = session('cart') ? collect(session('cart'))->sum() : 0;
        $user = auth()->user();
        $bitePoints = (int) ($user?->bite_points ?? 0);
        $walletFormatted = $user?->wallet?->formatted_balance ?? \App\Support\Money::format(0);
        $isMenuHome = request()->routeIs('menu.index') && !request()->boolean('favorites');
        $isFavs = request()->routeIs('menu.index') && request()->boolean('favorites');
        $isOrders = request()->routeIs('orders.*') && !request()->routeIs('orders.pickup-board');
        $isCart = request()->routeIs('cart.*') || request()->routeIs('checkout');
        $isWallet = request()->routeIs('wallet.*');
        $isHelp = request()->routeIs('help.*');
    @endphp

    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-full focus:bg-white focus:text-[#FF6B00] focus:font-bold focus:text-xs focus:shadow-lg">
        Skip to content
    </a>

    <!-- Noticeable Android Brand Orange Top Header -->
    <header class="sticky top-0 z-40 w-full student-nav-shell">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <!-- Left: Mobile Menu Trigger + Brand -->
            <div class="flex items-center gap-3 shrink-0">
                <button type="button"
                        onclick="toggleStudentSidebar(true)"
                        class="lg:hidden w-9 h-9 rounded-full bg-white/18 border border-white/30 text-white hover:bg-white/28 flex items-center justify-center shrink-0 cursor-pointer transition-colors"
                        aria-label="Open navigation menu"
                        aria-controls="studentSidebar">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <a href="{{ route('menu.index') }}" class="flex items-center gap-2.5 shrink-0 group no-underline" aria-label="CampusBite home">
                    <span class="w-9 h-9 rounded-xl bg-white text-[#FF6B00] shadow-sm flex items-center justify-center group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </span>
                    <span class="text-base sm:text-lg font-extrabold tracking-tight text-white">
                        CampusBite
                    </span>
                </a>
            </div>

            <!-- Center: Clean Primary Navigation -->
            <nav class="hidden lg:flex items-center gap-1 text-[13px] font-bold min-w-0" aria-label="Primary">
                <a href="{{ route('menu.index') }}"
                   @if($isMenuHome) aria-current="page" @endif
                   class="px-3.5 py-2 rounded-full transition-colors whitespace-nowrap {{ $isMenuHome ? 'bg-white text-[#FF6B00] shadow-xs dark:bg-[#FF6B00] dark:text-white' : 'text-white/90 hover:bg-white/16 hover:text-white' }}">
                    Menu
                </a>

                @auth
                    <a href="{{ route('orders.index') }}"
                       @if($isOrders) aria-current="page" @endif
                       class="px-3.5 py-2 rounded-full transition-colors whitespace-nowrap {{ $isOrders ? 'bg-white text-[#FF6B00] shadow-xs dark:bg-[#FF6B00] dark:text-white' : 'text-white/90 hover:bg-white/16 hover:text-white' }}">
                        Orders
                    </a>

                    <a href="{{ route('menu.index', ['favorites' => 1]) }}"
                       @if($isFavs) aria-current="page" @endif
                       class="px-3.5 py-2 rounded-full transition-colors whitespace-nowrap {{ $isFavs ? 'bg-white text-[#FF6B00] shadow-xs dark:bg-[#FF6B00] dark:text-white' : 'text-white/90 hover:bg-white/16 hover:text-white' }}">
                        Favourites
                    </a>

                    <a href="{{ route('wallet.index') }}"
                       @if($isWallet) aria-current="page" @endif
                       class="px-3.5 py-2 rounded-full transition-colors whitespace-nowrap {{ $isWallet ? 'bg-white text-[#FF6B00] shadow-xs dark:bg-[#FF6B00] dark:text-white' : 'text-white/90 hover:bg-white/16 hover:text-white' }}">
                        Wallet
                    </a>
                @endauth

                <button type="button"
                        onclick="window.openPickupBoardDrawer()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-white/90 hover:bg-white/16 hover:text-white transition-colors whitespace-nowrap font-bold cursor-pointer">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                    <span>Pickup Board</span>
                </button>
            </nav>

            <!-- Right: Search, Theme, Bell, Profile & Cart -->
            <div class="flex items-center justify-end gap-2 shrink-0">
                <form action="{{ route('menu.index') }}" method="GET" class="relative hidden xl:block w-44 2xl:w-56" onsubmit="if (window.__onMenuHeaderSearchSubmit) { return window.__onMenuHeaderSearchSubmit(event); }">
                    <label for="headerGlobalSearch" class="sr-only">Search dishes or stalls</label>
                    <svg class="w-4 h-4 text-white/80 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input id="headerGlobalSearch"
                           name="q"
                           type="search"
                           value="{{ request('q') }}"
                           placeholder="Search dishes..."
                           oninput="if (window.syncMenuSearchFromHeader) window.syncMenuSearchFromHeader(this.value)"
                           class="w-full h-9 pl-9 pr-3.5 rounded-full bg-white/18 border border-white/30 text-xs font-medium text-white placeholder:text-white/80 focus:outline-none focus:bg-white focus:text-slate-900 focus:placeholder:text-slate-400 transition-all">
                </form>

                <!-- Single-Button Theme Toggle -->
                <button type="button"
                        onclick="window.toggleStudentTheme()"
                        class="hidden sm:inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/18 border border-white/30 text-white hover:bg-white/28 dark:bg-white/8 dark:border-white/15 dark:hover:border-[#FF6B00] transition-colors cursor-pointer"
                        aria-label="Toggle color theme"
                        title="Switch light / dark theme">
                    <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </button>

                @auth
                    <x-notification-bell variant="student" />

                    <a href="{{ route('profile.edit') }}"
                       class="hidden sm:inline-flex items-center justify-center w-9 h-9 rounded-full bg-white p-0.5 shadow-xs hover:scale-105 transition-transform shrink-0"
                       title="{{ $user->name }} (Account Settings)">
                        @if($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="w-full h-full rounded-full object-cover">
                        @else
                            <span
                                class="w-full h-full rounded-full bg-[#FFF4E6] text-[#FF6B00] text-xs font-extrabold flex items-center justify-center">
                                {{ $user->initials() }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('cart.index') }}"
                       class="inline-flex items-center gap-2 px-4 h-9 rounded-full bg-white text-[#FF6B00] hover:bg-[#FFF4E6] text-xs font-extrabold shadow-sm transition-colors shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span class="hidden sm:inline">Cart</span>
                        @if($cartCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#FF6B00] text-white text-[10px] font-extrabold tabular-nums leading-none">{{ $cartCount }}</span>
                        @endif
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-1.5 px-4 h-9 rounded-full bg-white text-[#FF6B00] hover:bg-[#FFF4E6] text-xs font-extrabold shadow-sm transition-colors shrink-0">
                        <span>Login</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Slide-Out Drawer -->
    <div id="studentSidebarBackdrop" onclick="toggleStudentSidebar(false)"
        class="hidden fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs lg:hidden"></div>

    <aside id="studentSidebar"
        class="student-sidebar-shell fixed inset-y-0 left-0 z-50 w-[280px] -translate-x-full flex flex-col justify-between transition-transform duration-200 ease-out shadow-2xl"
        aria-label="Mobile menu">
        <div class="p-5 flex flex-col gap-5 overflow-y-auto cafe-scroll">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[var(--app-border)]">
                <a href="{{ route('menu.index') }}" class="flex items-center gap-2.5 text-[var(--app-ink)]">
                    <span
                        class="w-10 h-10 rounded-2xl bg-[#FF6B00] text-white flex items-center justify-center font-extrabold text-base shadow-sm">C</span>
                    <span>
                        <span class="block font-extrabold text-sm tracking-tight">CampusBite</span>
                        <span class="block text-[11px] text-[var(--app-ink-3)]">University Cafeteria</span>
                    </span>
                </a>
                <button type="button" onclick="toggleStudentSidebar(false)"
                    class="w-8 h-8 rounded-full bg-[var(--app-surface-2)] flex items-center justify-center text-[var(--app-ink-2)] hover:text-[#FF6B00] cursor-pointer"
                    aria-label="Close navigation">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex flex-col gap-1 text-sm font-semibold" aria-label="Mobile primary">
                <a href="{{ route('menu.index') }}"
                    class="px-3.5 py-2.5 rounded-xl {{ $isMenuHome ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                    Menu
                </a>

                @auth
                    <a href="{{ route('orders.index') }}"
                        class="px-3.5 py-2.5 rounded-xl {{ $isOrders ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                        My Orders
                    </a>
                    <a href="{{ route('cart.index') }}"
                        class="px-3.5 py-2.5 rounded-xl flex items-center justify-between {{ $isCart ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                        <span>My Cart</span>
                        @if ($cartCount > 0)
                            <span
                                class="px-2 py-0.5 rounded-full bg-[#FF6B00] text-white text-[11px] font-bold tabular-nums">{{ $cartCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('menu.index', ['favorites' => 1]) }}"
                        class="px-3.5 py-2.5 rounded-xl {{ $isFavs ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                        Favourites
                    </a>
                    <a href="{{ route('wallet.index') }}"
                        class="px-3.5 py-2.5 rounded-xl {{ $isWallet ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                        Wallet &amp; Points
                    </a>
                @endauth

                <button type="button" onclick="toggleStudentSidebar(false); window.openPickupBoardDrawer();"
                    class="w-full text-left px-3.5 py-2.5 rounded-xl text-[var(--app-ink)] hover:bg-[var(--app-surface-2)] font-semibold cursor-pointer">
                    Live Pickup Board
                </button>
                <a href="{{ route('help.index') }}"
                    class="px-3.5 py-2.5 rounded-xl {{ $isHelp ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                    Order Help &amp; FAQ
                </a>

                @auth
                    <a href="{{ route('profile.edit') }}"
                        class="px-3.5 py-2.5 rounded-xl {{ request()->is('settings*') ? 'bg-[#FFF4E6] text-[#FF6B00] font-bold dark:bg-[#FF7A1A]/15' : 'text-[var(--app-ink)] hover:bg-[var(--app-surface-2)]' }}">
                        Account Settings
                    </a>
                    @if ($user->canAccessAdminConsole())
                        <a href="{{ route('admin.dashboard') }}"
                            class="px-3.5 py-2.5 rounded-xl text-[#FF6B00] font-bold hover:bg-[#FFF4E6]">
                            Admin Console &rarr;
                        </a>
                    @endif
                @endauth
            </nav>
        </div>

        <div class="p-5 border-t border-[var(--app-border)] space-y-3">
            <div
                class="flex items-center justify-between px-3.5 py-2 rounded-xl bg-[var(--app-surface-2)] text-xs font-semibold">
                <span class="text-[var(--app-ink-2)]">Appearance</span>
                <button type="button" onclick="window.toggleStudentTheme()"
                    class="px-2.5 py-1 rounded-full bg-[var(--app-surface)] border border-[var(--app-border)] text-[var(--app-ink)] font-bold cursor-pointer">
                    Light / Dark
                </button>
            </div>

            @auth
                <div
                    class="px-3.5 py-3 rounded-2xl bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 border border-[#FF6B00]/20 flex items-center justify-between gap-2">
                    <div>
                        <span
                            class="block text-[10px] font-bold uppercase tracking-wider text-[#EA580C] dark:text-[#FDBA74]">Bite
                            Points</span>
                        <span
                            class="text-sm font-extrabold text-[var(--app-ink)] tabular-nums">{{ number_format($bitePoints) }}
                            pts</span>
                    </div>
                    <a href="{{ route('wallet.index') }}"
                        class="text-xs font-extrabold text-[#FF6B00] hover:underline tabular-nums">
                        {{ $walletFormatted }}
                    </a>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-full border border-rose-500/30 text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 text-xs font-bold transition-colors cursor-pointer">
                        Sign Out
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="mp-btn mp-btn-terra w-full">Login</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}"
                        class="w-full h-11 rounded-full border border-[var(--app-border-strong)] text-[var(--app-ink)] text-xs font-bold flex items-center justify-center hover:border-[#FF6B00]">Create
                        Account</a>
                @endif
            @endauth
        </div>
    </aside>

    <!-- Main Workspace -->
    <main id="main-content"
        class="flex-1 w-full {{ $fullBleed ? '' : 'max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-7' }}">
        {{ $slot }}
    </main>

    @stack('bottom-bar')

    <!-- Android-Style Mobile Bottom Tab Bar (< lg) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 h-[66px] bg-white/95 dark:bg-[#171F2B]/95 backdrop-blur-md border-t border-[var(--app-border)] shadow-[0_-8px_24px_rgba(15,23,42,0.06)] px-2 flex items-center justify-around"
        aria-label="Mobile bottom navigation">
        <a href="{{ route('menu.index') }}"
            class="flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition-colors {{ $isMenuHome ? 'bg-[#FFF4E6] dark:bg-[#FF7A1A]/18 text-[#FF6B00]' : 'text-[var(--app-ink-3)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="text-[10px] font-bold">Menu</span>
        </a>

        <a href="{{ route('menu.index', ['favorites' => 1]) }}"
            class="flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition-colors {{ $isFavs ? 'bg-[#FFF4E6] dark:bg-[#FF7A1A]/18 text-[#FF6B00]' : 'text-[var(--app-ink-3)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
            <span class="text-[10px] font-bold">Saved</span>
        </a>

        <a href="{{ route('cart.index') }}"
            class="relative flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition-colors {{ $isCart ? 'bg-[#FFF4E6] dark:bg-[#FF7A1A]/18 text-[#FF6B00]' : 'text-[var(--app-ink-3)]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <span class="text-[10px] font-bold">Cart</span>
            @if ($cartCount > 0)
                <span
                    class="absolute top-0.5 right-3 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center tabular-nums">{{ $cartCount }}</span>
            @endif
        </a>

        @auth
            <a href="{{ route('orders.index') }}"
                class="flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition-colors {{ $isOrders ? 'bg-[#FFF4E6] dark:bg-[#FF7A1A]/18 text-[#FF6B00]' : 'text-[var(--app-ink-3)]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span class="text-[10px] font-bold">Orders</span>
            </a>

            <a href="{{ route('wallet.index') }}"
                class="flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition-colors {{ $isWallet ? 'bg-[#FFF4E6] dark:bg-[#FF7A1A]/18 text-[#FF6B00]' : 'text-[var(--app-ink-3)]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                <span class="text-[10px] font-bold">Wallet</span>
            </a>
        @else
            <button type="button" onclick="window.openPickupBoardDrawer()"
                class="flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 text-[var(--app-ink-3)] cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span class="text-[10px] font-bold">Board</span>
            </button>

            <a href="{{ route('login') }}"
                class="flex-1 max-w-[74px] py-1.5 rounded-2xl flex flex-col items-center justify-center gap-0.5 text-[var(--app-ink-3)]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="text-[10px] font-bold">Login</span>
            </a>
        @endauth
    </nav>

    <!-- Clean Modern Campus Cafeteria Footer -->
    <footer class="bg-white dark:bg-[#131A24] border-t border-[var(--app-border)] mt-auto">
        <div class="max-w-[1440px] mx-auto px-5 sm:px-8 py-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-8 border-b border-[var(--app-border)]">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-9 h-9 rounded-xl bg-[#FF6B00] text-white flex items-center justify-center font-extrabold text-sm shadow-xs">C</span>
                        <div>
                            <span class="block font-extrabold text-sm text-[var(--app-ink)]">CampusBite
                                Cafeteria</span>
                            <span class="block text-[11px] text-[var(--app-ink-3)]">Web &amp; Android Student
                                Ordering</span>
                        </div>
                    </div>
                    <p class="text-xs text-[var(--app-ink-2)] mt-3 max-w-[260px] leading-relaxed">
                        Pre-order fresh meals from campus stalls, pay with Campus Wallet or Bakong KHQR, and skip the
                        break rush.
                    </p>
                </div>

                <div>
                    <h5 class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-3">Explore</h5>
                    <ul class="space-y-2 text-xs font-medium text-[var(--app-ink-2)]">
                        <li><a href="{{ route('menu.index') }}" class="hover:text-[#FF6B00] transition-colors">Full
                                Campus Menu</a></li>
                        <li><a href="{{ route('menu.index') }}#stalls"
                                class="hover:text-[#FF6B00] transition-colors">Campus Stalls</a></li>
                        <li>
                            <button type="button" onclick="window.openPickupBoardDrawer()"
                                class="hover:text-[#FF6B00] transition-colors cursor-pointer text-left">
                                Live Pickup Board
                            </button>
                        </li>
                    </ul>
                </div>

                <div>
                    <h5 class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-3">Student Account
                    </h5>
                    <ul class="space-y-2 text-xs font-medium text-[var(--app-ink-2)]">
                        @auth
                            <li><a href="{{ route('orders.index') }}" class="hover:text-[#FF6B00] transition-colors">My
                                    Orders &amp; Tracker</a></li>
                            <li><a href="{{ route('wallet.index') }}"
                                    class="hover:text-[#FF6B00] transition-colors">Wallet &amp; Bite Points</a></li>
                            <li><a href="{{ route('menu.index', ['favorites' => 1]) }}"
                                    class="hover:text-[#FF6B00] transition-colors">Saved Favourites</a></li>
                            <li><a href="{{ route('profile.edit') }}"
                                    class="hover:text-[#FF6B00] transition-colors">Account Settings</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-[#FF6B00] transition-colors">Student
                                    Login</a></li>
                            @if (Route::has('register'))
                                <li><a href="{{ route('register') }}"
                                        class="hover:text-[#FF6B00] transition-colors">Register Student ID</a></li>
                            @endif
                        @endauth
                    </ul>
                </div>

                <div>
                    <h5 class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-3">Campus Hours &amp;
                        Help</h5>
                    <p class="text-xs text-[var(--app-ink-2)] leading-relaxed">
                        Monday – Saturday, 7:00 AM – 7:00 PM across all university dining counters.
                    </p>
                    <a href="{{ route('help.index') }}"
                        class="inline-flex items-center gap-1 mt-3 text-xs font-bold text-[#FF6B00] hover:underline">
                        <span>Order Help &amp; Promo Codes</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            <div
                class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[var(--app-ink-3)]">
                <span>Synced live with Campus Cafeteria Android App &amp; Kitchen Counters.</span>
                <span>&copy; {{ date('Y') }} CampusBite University Cafeteria.</span>
            </div>
        </div>
    </footer>

    @stack('modals')
    <x-student.pickup-board-drawer />
    <x-toast-region theme="student" />
    @fluxScripts
    <script>
        (function() {
            window.toggleStudentSidebar = function(open) {
                const sidebar = document.getElementById('studentSidebar');
                const backdrop = document.getElementById('studentSidebarBackdrop');
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
            };

            function syncThemeButton() {
                const isDark = document.documentElement.classList.contains('dark');
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                document.querySelectorAll('[data-theme-mode]').forEach((btn) => {
                    const active = (btn.dataset.themeMode === 'dark') === isDark;
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            }

            window.setStudentTheme = function(mode) {
                const target = mode === 'dark' ? 'dark' : 'light';
                if (window.Flux && typeof window.Flux.applyAppearance === 'function') {
                    window.Flux.applyAppearance(target);
                } else {
                    localStorage.setItem('flux.appearance', target);
                    document.documentElement.classList.toggle('dark', target === 'dark');
                }
                syncThemeButton();
            };

            window.toggleStudentTheme = function() {
                const isDark = document.documentElement.classList.contains('dark');
                window.setStudentTheme(isDark ? 'light' : 'dark');
            };

            document.addEventListener('DOMContentLoaded', syncThemeButton);
            document.addEventListener('livewire:navigated', syncThemeButton);
            syncThemeButton();
        })();
    </script>
</body>

</html>
