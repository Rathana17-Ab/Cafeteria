@props([
    'vendor',
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $vendor->name }} - Vendor Portal</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/bootstrap.css', 'resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body class="admin-body min-h-screen antialiased">
    <div class="crystal-glow" aria-hidden="true">
        <span class="glow-indigo"></span>
        <span class="glow-cyan"></span>
        <span class="glow-amber"></span>
    </div>

    <div class="min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 border-b border-black/10 dark:border-white/10 backdrop-blur-xl" style="background: var(--color-surface)">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-indigo-500/14 border border-indigo-500/25 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M4 10h16v11H4V10zm1-6h14l2 6H3l2-6z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm truncate" style="color: var(--color-text)">{{ $vendor->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                {{ $vendor->status->label() }}
                            </span>
                        </div>
                        <p class="text-[11px] truncate" style="color: var(--color-muted)">Vendor Portal</p>
                    </div>
                </div>

                <nav class="hidden md:flex items-center gap-1.5" aria-label="Vendor navigation">
                    <a href="{{ route('vendor.dashboard', $vendor) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->routeIs('vendor.dashboard') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'hover:bg-black/5 dark:hover:bg-white/10' }}" style="{{ request()->routeIs('vendor.dashboard') ? '' : 'color: var(--color-body)' }}">
                        Overview
                    </a>
                    <a href="{{ route('vendor.inventory.index', $vendor) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->routeIs('vendor.inventory.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'hover:bg-black/5 dark:hover:bg-white/10' }}" style="{{ request()->routeIs('vendor.inventory.*') ? '' : 'color: var(--color-body)' }}">
                        Inventory
                    </a>
                    <a href="{{ route('vendor.purchasing.index', $vendor) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->routeIs('vendor.purchasing.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'hover:bg-black/5 dark:hover:bg-white/10' }}" style="{{ request()->routeIs('vendor.purchasing.*') ? '' : 'color: var(--color-body)' }}">
                        Purchasing
                    </a>
                    @can('viewFinancials', $vendor)
                        <a href="{{ route('vendor.finance.index', $vendor) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->routeIs('vendor.finance.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'hover:bg-black/5 dark:hover:bg-white/10' }}" style="{{ request()->routeIs('vendor.finance.*') ? '' : 'color: var(--color-body)' }}">
                            Finance
                        </a>
                        <a href="{{ route('vendor.agreements.index', $vendor) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->routeIs('vendor.agreements.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'hover:bg-black/5 dark:hover:bg-white/10' }}" style="{{ request()->routeIs('vendor.agreements.*') ? '' : 'color: var(--color-body)' }}">
                            Agreements
                        </a>
                    @endcan
                    @can('manageUsers', $vendor)
                        <a href="{{ route('vendor.users.index', $vendor) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->routeIs('vendor.users.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'hover:bg-black/5 dark:hover:bg-white/10' }}" style="{{ request()->routeIs('vendor.users.*') ? '' : 'color: var(--color-body)' }}">
                            Team &amp; Staff
                        </a>
                    @endcan
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    @if(auth()->user()?->canAccessAdminConsole())
                        <a href="{{ route('admin.vendors.show', $vendor) }}" class="btn-ghost rounded-full px-3 py-1.5 text-xs font-semibold">Admin View</a>
                    @endif
                    <a href="{{ route('menu.index') }}" class="btn-ghost rounded-full px-3 py-1.5 text-xs font-semibold">Storefront</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-ghost rounded-full px-3 py-1.5 text-xs font-semibold">Sign Out</button>
                    </form>
                </div>
            </div>

            <!-- Mobile sub-nav -->
            <div class="md:hidden border-t border-black/8 dark:border-white/10 px-4 py-2 flex items-center gap-2 overflow-x-auto">
                <a href="{{ route('vendor.dashboard', $vendor) }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ request()->routeIs('vendor.dashboard') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : '' }}">Overview</a>
                <a href="{{ route('vendor.inventory.index', $vendor) }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ request()->routeIs('vendor.inventory.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : '' }}">Inventory</a>
                <a href="{{ route('vendor.purchasing.index', $vendor) }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ request()->routeIs('vendor.purchasing.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : '' }}">Purchasing</a>
                @can('viewFinancials', $vendor)
                    <a href="{{ route('vendor.finance.index', $vendor) }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ request()->routeIs('vendor.finance.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : '' }}">Finance</a>
                    <a href="{{ route('vendor.agreements.index', $vendor) }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ request()->routeIs('vendor.agreements.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : '' }}">Agreements</a>
                @endcan
                @can('manageUsers', $vendor)
                    <a href="{{ route('vendor.users.index', $vendor) }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ request()->routeIs('vendor.users.*') ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : '' }}">Team</a>
                @endcan
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6">
            @if(session('success'))
                <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <x-toast-region theme="admin" />
    @fluxScripts
</body>
</html>
