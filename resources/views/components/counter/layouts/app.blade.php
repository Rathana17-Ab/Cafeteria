<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Counter Panel' }} - {{ $counter->name }}</title>
    <meta name="description" content="Counter operations portal for {{ $counter->name }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/bootstrap.css', 'resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body class="admin-body min-h-screen antialiased">
    <!-- Atmospheric Ambient Radial Glow -->
    <div class="crystal-glow" aria-hidden="true">
        <span class="glow-indigo"></span>
        <span class="glow-cyan"></span>
        <span class="glow-amber"></span>
    </div>

    @php
        $user = auth()->user();
        $firstName = trim(strtok($user?->name ?? 'Staff', ' ')) ?: 'Staff';
        $counterPivotRole = $user?->counters()->where('counters.id', $counter->id)->first()?->pivot?->role;
        $displayRole = $counterPivotRole ? ucfirst($counterPivotRole) : ($user?->is_admin ? 'Super Admin' : 'Staff');
        $pendingNavRaw = (int) $counter->orders()->kitchenVisible()->whereIn('status', ['pending', 'preparing'])->count();
        $pendingNavCount = $pendingNavRaw > 99 ? '99+' : (string) $pendingNavRaw;
        $readyNavCount = (int) $counter->orders()->kitchenVisible()->where('status', 'ready')->count();
        $soldOutNavCount = (int) $counter->menuItems()->where('is_available', false)->count();
        $staffNavCount = (int) $counter->users()->count();

        $statusTone = match ($counter->status) {
            'active' => 'emerald',
            'maintenance' => 'amber',
            default => 'rose',
        };

        $routeName = request()->route()?->getName() ?? '';
        $pageCtx = match (true) {
            str_starts_with($routeName, 'counter.orders.show') => [
                'heading' => $title ?? 'Order Ticket',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Orders', 'url' => route('counter.orders.index', $counter)],
                    ['label' => $title ?? 'Detail', 'url' => null],
                ],
                'detector' => [
                    'text' => $counter->status === 'active' ? 'Station Active' : ucfirst($counter->status),
                    'tone' => $statusTone,
                    'url' => null,
                ],
                'searchPlaceholder' => 'Jump to orders, dishes, or pickup board...',
                'action' => [
                    'label' => 'All Orders',
                    'url' => route('counter.orders.index', $counter),
                    'kind' => 'back',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.orders.') => [
                'heading' => $title ?? 'Orders',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Orders Ledger', 'url' => null],
                ],
                'detector' => [
                    'text' => $pendingNavRaw > 0 ? "{$pendingNavRaw} Waiting Prep" : 'Queue Clear',
                    'tone' => $pendingNavRaw > 0 ? 'amber' : 'emerald',
                    'url' => route('counter.orders.index', [$counter, 'status' => 'pending']),
                ],
                'searchPlaceholder' => 'Search orders or jump to station pages...',
                'action' => [
                    'label' => 'Pickup Board',
                    'url' => route('orders.pickup-board', ['counter' => $counter->id]),
                    'kind' => 'external',
                    'external' => true,
                ],
            ],
            str_starts_with($routeName, 'counter.menu-items.create'), str_starts_with($routeName, 'counter.menu-items.edit') => [
                'heading' => $title ?? 'Menu Item',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Menu Items', 'url' => route('counter.menu-items.index', $counter)],
                    ['label' => str_ends_with($routeName, '.create') ? 'Create' : 'Edit', 'url' => null],
                ],
                'detector' => [
                    'text' => ucfirst($counter->status) . ' Station',
                    'tone' => $statusTone,
                    'url' => null,
                ],
                'searchPlaceholder' => 'Jump to dishes, orders, or staff...',
                'action' => [
                    'label' => 'Back to Menu',
                    'url' => route('counter.menu-items.index', $counter),
                    'kind' => 'back',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.menu-items.') => [
                'heading' => $title ?? 'Menu Items',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Menu Catalog', 'url' => null],
                ],
                'detector' => [
                    'text' => $soldOutNavCount > 0 ? "{$soldOutNavCount} Sold Out" : 'All Dishes Live',
                    'tone' => $soldOutNavCount > 0 ? 'amber' : 'emerald',
                    'url' => route('counter.menu-items.index', [$counter, 'stock' => $soldOutNavCount > 0 ? 'sold_out' : 'available']),
                ],
                'searchPlaceholder' => 'Search station dishes or jump to pages...',
                'action' => [
                    'label' => 'Add Menu Item',
                    'url' => route('counter.menu-items.create', $counter),
                    'kind' => 'add',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.inventory.counts.') => [
                'heading' => $title ?? 'Physical Stock Counts',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Inventory', 'url' => route('counter.inventory.index', $counter)],
                    ['label' => 'Stock Counts', 'url' => $routeName === 'counter.inventory.counts.show' ? route('counter.inventory.counts.index', $counter) : null],
                ],
                'detector' => [
                    'text' => ucfirst($counter->status) . ' Station',
                    'tone' => $statusTone,
                    'url' => null,
                ],
                'searchPlaceholder' => 'Jump to inventory, dishes, or orders...',
                'action' => [
                    'label' => 'Stock Overview',
                    'url' => route('counter.inventory.index', $counter),
                    'kind' => 'back',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.inventory.') => [
                'heading' => $title ?? 'Station Inventory',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Inventory', 'url' => null],
                ],
                'detector' => [
                    'text' => 'Stock Ledger',
                    'tone' => 'indigo',
                    'url' => route('counter.inventory.counts.index', $counter),
                ],
                'searchPlaceholder' => 'Search ingredients or stock balances...',
                'action' => [
                    'label' => 'Stock Counts',
                    'url' => route('counter.inventory.counts.index', $counter),
                    'kind' => 'external',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.recipes.') => [
                'heading' => $title ?? 'Dish Recipes & BOM',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Recipes', 'url' => $routeName === 'counter.recipes.edit' ? route('counter.recipes.index', $counter) : null],
                ],
                'detector' => [
                    'text' => 'BOM & COGS',
                    'tone' => 'emerald',
                    'url' => route('counter.inventory.index', $counter),
                ],
                'searchPlaceholder' => 'Jump to inventory or dishes...',
                'action' => [
                    'label' => 'Menu Catalogue',
                    'url' => route('counter.menu-items.index', $counter),
                    'kind' => 'back',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.purchasing.') => [
                'heading' => $title ?? 'Purchasing & Suppliers',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Purchasing', 'url' => $routeName === 'counter.purchasing.index' ? null : route('counter.purchasing.index', $counter)],
                ],
                'detector' => [
                    'text' => 'Procurement',
                    'tone' => 'indigo',
                    'url' => route('counter.purchasing.invoices.index', $counter),
                ],
                'searchPlaceholder' => 'Jump to inventory, orders, or invoices...',
                'action' => [
                    'label' => 'Supplier Invoices',
                    'url' => route('counter.purchasing.invoices.index', $counter),
                    'kind' => 'external',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.finance.') => [
                'heading' => $title ?? 'Counter Finance',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Finance', 'url' => null],
                ],
                'detector' => [
                    'text' => 'P&L & Expenses',
                    'tone' => 'indigo',
                    'url' => null,
                ],
                'searchPlaceholder' => 'Jump to inventory, orders, or cash register...',
                'action' => [
                    'label' => 'Cash Register',
                    'url' => route('counter.cash-sessions.index', $counter),
                    'kind' => 'external',
                    'external' => false,
                ],
            ],
            str_starts_with($routeName, 'counter.users.') => [
                'heading' => $title ?? 'Staff Management',
                'subText' => null,
                'liveDot' => false,
                'crumbs' => [
                    ['label' => $counter->name, 'url' => route('counter.dashboard', $counter)],
                    ['label' => 'Station Team', 'url' => null],
                ],
                'detector' => [
                    'text' => "{$staffNavCount} Active " . \Illuminate\Support\Str::plural('Member', $staffNavCount),
                    'tone' => 'indigo',
                    'url' => null,
                ],
                'searchPlaceholder' => 'Search station team or jump to pages...',
                'action' => [
                    'label' => 'Dashboard',
                    'url' => route('counter.dashboard', $counter),
                    'kind' => 'back',
                    'external' => false,
                ],
            ],
            default => [
                'heading' => $title ?? 'Station Dashboard',
                'subText' => "{$counter->name} · Live Kitchen Telemetry",
                'liveDot' => $counter->status === 'active',
                'crumbs' => [],
                'detector' => [
                    'text' => $pendingNavRaw > 0 ? "{$pendingNavRaw} Active · {$readyNavCount} Ready" : ucfirst($counter->status) . ' Station',
                    'tone' => $pendingNavRaw > 0 ? 'amber' : $statusTone,
                    'url' => route('counter.orders.index', $counter),
                ],
                'searchPlaceholder' => 'Jump to orders, dishes, staff, or TV board...',
                'action' => [
                    'label' => 'Pickup Board',
                    'url' => route('orders.pickup-board', ['counter' => $counter->id]),
                    'kind' => 'external',
                    'external' => true,
                ],
            ],
        };
        $detector = $pageCtx['detector'];
        $detectorClass = 'header-detector-' . $detector['tone'];
        $quickAction = $pageCtx['action'];
    @endphp

    <div class="flex">
        <!-- Crystal Glass Sidebar: 68px rail, expands on hover or pin -->
        <aside id="admin-sidebar" class="sidebar fixed inset-y-0 left-0 z-40 flex flex-col lg:translate-x-0">
            <div class="sidebar-header">
                <a href="{{ route('counter.dashboard', $counter) }}" class="brand-mark" title="{{ $counter->name }}" aria-label="{{ $counter->name }}">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m15 1.784-.796.795a1.125 1.125 0 1 0 1.591 0L15 1.784ZM12 1.784l-.796.795a1.125 1.125 0 1 0 1.591 0L12 1.784ZM9 1.784l-.796.795a1.125 1.125 0 1 0 1.591 0L9 1.784ZM9.75 7.547c.498-.021.998-.035 1.5-.042V6.75a.75.75 0 0 1 1.5 0v.755c.502.007 1.002.021 1.5.042V6.75a.75.75 0 0 1 1.5 0v.88l.307.022c1.55.117 2.693 1.427 2.693 2.946v1.018a62.182 62.182 0 0 0-13.5 0v-1.018c0-1.519 1.143-2.829 2.693-2.946l.307-.022v-.88a.75.75 0 0 1 1.5 0v.797ZM12 12.75c-2.472 0-4.9.184-7.274.54-1.454.217-2.476 1.482-2.476 2.916v.384a4.104 4.104 0 0 1 2.585.364 2.605 2.605 0 0 0 2.33 0 4.104 4.104 0 0 1 3.67 0 2.605 2.605 0 0 0 2.33 0 4.104 4.104 0 0 1 3.67 0 2.605 2.605 0 0 0 2.33 0 4.104 4.104 0 0 1 2.585-.364v-.384c0-1.434-1.022-2.7-2.476-2.917A49.138 49.138 0 0 0 12 12.75ZM21.75 18.131a2.604 2.604 0 0 0-1.915.165 4.104 4.104 0 0 1-3.67 0 2.605 2.605 0 0 0-2.33 0 4.104 4.104 0 0 1-3.67 0 2.605 2.605 0 0 0-2.33 0 4.104 4.104 0 0 1-3.67 0 2.604 2.604 0 0 0-1.915-.165v2.494c0 1.035.84 1.875 1.875 1.875h15.75c1.035 0 1.875-.84 1.875-1.875v-2.494Z"/></svg>
                </a>
                <span class="sidebar-logo truncate">{{ $counter->name }}</span>
                <button type="button" id="sidebar-pin" class="pin-btn hidden lg:flex" aria-pressed="false" aria-label="Pin sidebar" title="Pin sidebar">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16.5 9.4l-1.9-1.9-3.1 3.1 1.9 1.9-4.4 1.1-2.4-2.4-1.3 1.3 5 5 1.3-1.3-2.4-2.4 1.1-4.4 1.9 1.9 3.1-3.1zM12 15l-3 3"/></svg>
                </button>
                <button onclick="closeSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full hover:bg-black/5 dark:hover:bg-white/10 flex-shrink-0" aria-label="Close navigation">
                    <svg class="w-4 h-4" style="color: var(--color-muted)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 py-3 space-y-1 overflow-y-auto cafe-scroll flex flex-col">
                <a href="{{ route('counter.dashboard', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.dashboard') ? 'active' : '' }}" aria-label="Dashboard">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span class="nav-label">Dashboard</span>
                    <span class="nav-tip">Dashboard</span>
                </a>

                <div class="nav-divider" aria-hidden="true"></div>

                <a href="{{ route('counter.menu-items.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.menu-items.*') ? 'active' : '' }}" aria-label="Menu Items">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span class="nav-label">Menu Items</span>
                    <span class="nav-tip">Menu Items</span>
                </a>

                <a href="{{ route('counter.orders.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.orders.*') ? 'active' : '' }}" aria-label="Orders">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span class="nav-label">Orders</span>
                    @if($pendingNavRaw > 0)
                        <span class="order-mini-badge" aria-hidden="true">{{ $pendingNavCount }}</span>
                    @endif
                    <span class="nav-tip">Orders</span>
                </a>

                <a href="{{ route('counter.inventory.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.inventory.*') ? 'active' : '' }}" aria-label="Inventory">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span class="nav-label">Inventory</span>
                    <span class="nav-tip">Inventory</span>
                </a>

                <a href="{{ route('counter.recipes.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.recipes.*') ? 'active' : '' }}" aria-label="Recipes">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2m-4 4h4m-4 4h4m-4 4h2"/></svg>
                    <span class="nav-label">Recipes</span>
                    <span class="nav-tip">Recipes</span>
                </a>

                <a href="{{ route('counter.purchasing.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.purchasing.*') ? 'active' : '' }}" aria-label="Purchasing">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span class="nav-label">Purchasing</span>
                    <span class="nav-tip">Purchasing</span>
                </a>

                <a href="{{ route('counter.cash-sessions.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.cash-sessions.*') ? 'active' : '' }}" aria-label="Cash Register">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span class="nav-label">Cash Register</span>
                    <span class="nav-tip">Cash Register</span>
                </a>

                @can('view-counter-financials', $counter)
                    <a href="{{ route('counter.finance.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.finance.*') ? 'active' : '' }}" aria-label="Finance">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="nav-label">Finance</span>
                        <span class="nav-tip">Finance</span>
                    </a>
                @endcan

                @can('manage-counter-users', $counter)
                    <div class="nav-divider" aria-hidden="true"></div>

                    <a href="{{ route('counter.users.index', $counter) }}" class="sidebar-nav-link {{ request()->routeIs('counter.users.*') ? 'active' : '' }}" aria-label="Staff">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span class="nav-label">Staff</span>
                        <span class="nav-tip">Staff</span>
                    </a>
                @endcan

                <a href="{{ route('orders.pickup-board', ['counter' => $counter->id]) }}" target="_blank" rel="noopener" class="sidebar-nav-link" aria-label="Pickup Board">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span class="nav-label">Pickup Board</span>
                    <span class="nav-tip">Pickup Board</span>
                </a>
            </nav>

            <!-- Sidebar Footer -->
            <div class="py-2.5 flex flex-col gap-1 flex-shrink-0" style="border-top: 1px solid var(--color-border-subtle)">
                @if($user?->is_admin)
                    <a href="{{ route('admin.counters.show', $counter) }}" class="sidebar-nav-link" aria-label="Back to Admin">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 17l-5-5m0 0l5-5m-5 5h12"/></svg>
                        <span class="nav-label">Back to Admin</span>
                        <span class="nav-tip">Back to Admin</span>
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}" class="sidebar-nav-link" aria-label="Settings">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span class="nav-label">Settings</span>
                    <span class="nav-tip">Settings</span>
                </a>
                <a href="{{ route('menu.index') }}" class="sidebar-nav-link" aria-label="View Site">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span class="nav-label">View Site</span>
                    <span class="nav-tip">View Site</span>
                </a>
            </div>
        </aside>

        <div id="admin-overlay" onclick="closeSidebar()" class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm z-30 lg:hidden"></div>

        <!-- Main Content -->
        <div id="admin-main" class="admin-main flex-1 min-w-0 min-h-screen flex flex-col">
            <div class="admin-scrim" data-scrim aria-hidden="true"></div>

            <!-- Floating Frosted Glass Header matching Admin Crystal Shell -->
            <header class="admin-header" data-header>
                <div class="admin-header-row flex items-center justify-between gap-3 lg:gap-4 px-4 lg:px-5 h-[60px]">
                    <div class="admin-header-left flex items-center gap-2.5 min-w-0 flex-1 overflow-hidden">
                        <button onclick="openSidebar()" class="lg:hidden p-2 -ml-1 rounded-full hover:bg-black/5 dark:hover:bg-white/10 transition-colors shrink-0" aria-label="Open navigation">
                            <svg class="w-5 h-5" style="color: var(--color-text)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <div class="min-w-0 flex-1 flex flex-col justify-center">
                            @if($pageCtx['subText'])
                                <span class="header-meta-sub hidden sm:inline-flex max-w-full min-w-0 overflow-hidden">
                                    @if($pageCtx['liveDot'])
                                        <span class="header-live-dot" aria-hidden="true"></span>
                                    @endif
                                    <span class="truncate">{{ $pageCtx['subText'] }}</span>
                                </span>
                            @elseif(!empty($pageCtx['crumbs']))
                                <nav aria-label="Breadcrumb" class="header-meta-sub hidden sm:flex items-center max-w-full min-w-0 overflow-hidden">
                                    @foreach($pageCtx['crumbs'] as $crumb)
                                        @if(!$loop->first)
                                            <span aria-hidden="true">/</span>
                                        @endif
                                        @if($crumb['url'])
                                            <a href="{{ $crumb['url'] }}" class="header-crumb-link truncate max-w-[140px]">{{ $crumb['label'] }}</a>
                                        @else
                                            <span class="truncate max-w-[180px]" style="color: var(--color-body)">{{ $crumb['label'] }}</span>
                                        @endif
                                    @endforeach
                                </nav>
                            @endif

                            <div class="flex items-center gap-2 min-w-0 w-full">
                                <h1 class="font-display font-bold tracking-tight truncate min-w-0" style="color: var(--color-text)">{{ $pageCtx['heading'] }}</h1>
                                @if(!empty($detector['text']))
                                    @if(!empty($detector['url']))
                                        <a href="{{ $detector['url'] }}" class="header-detector-pill {{ $detectorClass }} hidden lg:inline-flex" data-page-detector>
                                            <span class="header-detector-dot" aria-hidden="true"></span>
                                            <span>{{ $detector['text'] }}</span>
                                        </a>
                                    @else
                                        <span class="header-detector-pill {{ $detectorClass }} hidden lg:inline-flex" data-page-detector>
                                            <span class="header-detector-dot" aria-hidden="true"></span>
                                            <span>{{ $detector['text'] }}</span>
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Center: Smart Command Search pill -->
                    <div class="admin-header-search hidden md:flex flex-1 min-w-[148px] max-w-[260px] xl:max-w-[310px] 2xl:max-w-[360px] justify-center">
                        <button id="admin-search-trigger" type="button" class="search-pill relative w-full min-w-0 flex items-center gap-2.5 pl-9 pr-2.5 text-left cursor-pointer">
                            <svg class="search-icon absolute left-3.5 w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <span class="search-placeholder flex-1 min-w-0 truncate">{{ $pageCtx['searchPlaceholder'] }}</span>
                            <kbd id="search-kbd" class="hidden xl:inline-flex shrink-0 items-center px-2 py-0.5 text-[10px]">⌘ K</kbd>
                        </button>
                    </div>

                    <!-- Right: Contextual Action + Light/Dark Switch + Divider + Bell + Account Pill -->
                    <div class="admin-header-right flex items-center justify-end gap-2 shrink-0">
                        @if($quickAction)
                            <a
                                href="{{ $quickAction['url'] }}"
                                @if($quickAction['external']) target="_blank" rel="noopener" @endif
                                class="header-action-pill hidden xl:inline-flex"
                                data-page-action
                            >
                                @if($quickAction['kind'] === 'add')
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M12 4v16m8-8H4"/></svg>
                                @elseif($quickAction['kind'] === 'back')
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                @else
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                @endif
                                <span>{{ $quickAction['label'] }}</span>
                            </a>
                        @endif

                        <!-- Segmented Light / Dark Pill Switch -->
                        <div class="glass-theme-switch" role="group" aria-label="Theme appearance">
                            <button type="button" id="theme-pill-light" data-theme-mode="light" onclick="setAdminTheme('light')" class="glass-theme-option" aria-pressed="false">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span class="hidden sm:inline">Light</span>
                            </button>
                            <button type="button" id="theme-pill-dark" data-theme-mode="dark" onclick="setAdminTheme('dark')" class="glass-theme-option" aria-pressed="false">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                                <span class="hidden sm:inline">Dark</span>
                            </button>
                        </div>

                        <span class="header-divider hidden sm:block" aria-hidden="true"></span>

                        <x-notification-bell variant="counter" />

                        <div class="relative">
                            <button id="admin-profile-btn" type="button" class="header-profile-pill" aria-label="Account menu" title="{{ $user?->name }}">
                                <span class="header-profile-avatar">
                                    {{ $user?->initials() }}
                                    <span class="header-profile-online" aria-hidden="true"></span>
                                </span>
                                <span class="header-profile-name hidden xl:inline text-[12.5px] font-semibold max-w-[100px] truncate">{{ $firstName }}</span>
                                <svg class="header-profile-caret hidden xl:block w-3.5 h-3.5 shrink-0 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="admin-profile-menu" class="hidden absolute right-0 mt-3 w-64 profile-dropdown z-50">
                                <div class="px-4 py-3.5 flex items-center gap-3" style="background: var(--color-surface-sunken)">
                                    <span class="avatar-ring">{{ $user?->initials() }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm font-semibold truncate" style="color: var(--color-text)">{{ $user?->name }}</p>
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider shrink-0" style="background: rgba(79, 70, 229, 0.14); color: var(--color-indigo);">{{ $displayRole }}</span>
                                        </div>
                                        <p class="text-xs truncate" style="color: var(--color-muted)">{{ $user?->email }}</p>
                                    </div>
                                </div>
                                <div class="py-1.5 px-1.5">
                                    @if($user?->is_admin)
                                        <a href="{{ route('admin.counters.show', $counter) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-medium text-slate-800 dark:text-slate-100 hover:bg-indigo-500/12 hover:text-indigo-700 dark:hover:bg-indigo-400/15 dark:hover:text-indigo-200 transition-colors">
                                            <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 17l-5-5m0 0l5-5m-5 5h12"/></svg> Back to Admin
                                        </a>
                                    @endif
                                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-medium text-slate-800 dark:text-slate-100 hover:bg-indigo-500/12 hover:text-indigo-700 dark:hover:bg-indigo-400/15 dark:hover:text-indigo-200 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg> Profile
                                    </a>
                                    <a href="{{ route('menu.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-medium text-slate-800 dark:text-slate-100 hover:bg-indigo-500/12 hover:text-indigo-700 dark:hover:bg-indigo-400/15 dark:hover:text-indigo-200 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6z"/></svg> Storefront Menu
                                    </a>
                                </div>
                                <div style="border-top: 1px solid var(--color-border-subtle)"></div>
                                <form method="POST" action="{{ route('logout') }}" class="p-1.5">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm hover:bg-red-500/10 transition-colors cursor-pointer" style="color: var(--color-red-soft)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg> Log out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Mobile search trigger -->
                <div class="md:hidden px-3.5 pb-3">
                    <button id="admin-search-trigger-mobile" type="button" class="search-pill w-full flex items-center gap-2 pl-9 pr-3 text-left relative">
                        <svg class="search-icon absolute left-3 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span class="search-placeholder text-xs flex-1 truncate">{{ $pageCtx['searchPlaceholder'] }}</span>
                        <kbd class="ml-auto px-2 py-0.5 text-[10px]">⌘ K</kbd>
                    </button>
                </div>
            </header>

            <div class="admin-content-column flex-1 p-4 lg:p-6 lg:pb-10">
                {{ $slot }}

                <!-- Bottom Floating Frosted Dock -->
                <nav class="glass-bottom-dock-wrap" aria-label="Quick section dock">
                    <div class="glass-bottom-dock">
                        <a href="{{ route('counter.dashboard', $counter) }}" class="glass-dock-pill {{ request()->routeIs('counter.dashboard') ? 'is-active' : '' }}">Dashboard</a>
                        <a href="{{ route('counter.orders.index', $counter) }}" class="glass-dock-pill {{ request()->routeIs('counter.orders.*') ? 'is-active' : '' }}">Orders</a>
                        <a href="{{ route('counter.menu-items.index', $counter) }}" class="glass-dock-pill {{ request()->routeIs('counter.menu-items.*') ? 'is-active' : '' }}">Menu Items</a>
                        @can('manage-counter-users', $counter)
                            <a href="{{ route('counter.users.index', $counter) }}" class="glass-dock-pill {{ request()->routeIs('counter.users.*') ? 'is-active' : '' }}">Staff</a>
                        @endcan
                        <a href="{{ route('orders.pickup-board', ['counter' => $counter->id]) }}" target="_blank" rel="noopener" class="glass-dock-pill">Pickup Board</a>
                        <a href="{{ route('counter.menu-items.index', [$counter, 'create' => 1]) }}" data-open-dialog="createCounterMenuItemDialog" class="glass-dock-add" aria-label="Add Menu Item" title="Add Menu Item">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                        </a>
                    </div>
                </nav>
            </div>
        </div>
    </div>

    @fluxScripts
    <script>
        function openSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-overlay');
            if (sidebar) sidebar.classList.add('open');
            if (overlay) overlay.classList.remove('hidden');
        }
        function closeSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-overlay');
            if (sidebar) sidebar.classList.remove('open');
            if (overlay) overlay.classList.add('hidden');
        }
        function updateThemeUI(appearance) {
            const v = appearance || localStorage.getItem('flux.appearance') || 'system';
            const isDark = v === 'dark' || (v !== 'light' && document.documentElement.classList.contains('dark'));
            const lightBtn = document.getElementById('theme-pill-light');
            const darkBtn = document.getElementById('theme-pill-dark');
            if (lightBtn) {
                lightBtn.classList.toggle('is-active', !isDark);
                lightBtn.setAttribute('aria-pressed', (!isDark).toString());
            }
            if (darkBtn) {
                darkBtn.classList.toggle('is-active', isDark);
                darkBtn.setAttribute('aria-pressed', isDark.toString());
            }
        }
        function setAdminTheme(appearance) {
            if (window.Flux && window.Flux.applyAppearance) {
                window.Flux.applyAppearance(appearance);
            } else if (appearance === 'dark') {
                localStorage.setItem('flux.appearance', 'dark');
                document.documentElement.classList.add('dark');
            } else if (appearance === 'light') {
                localStorage.setItem('flux.appearance', 'light');
                document.documentElement.classList.remove('dark');
            }
            updateThemeUI(appearance);
        }

        const counterPages = [
            { title: 'Station Dashboard', desc: 'Live queue, KPIs & analytics for {{ $counter->name }}', url: @json(route('counter.dashboard', $counter)), keywords: 'dashboard home overview live queue kpi' },
            { title: 'Orders Ledger', desc: 'Inspect, confirm cash, and advance station orders', url: @json(route('counter.orders.index', $counter)), keywords: 'orders tickets kitchen queue cash' },
            { title: 'Pending Orders', desc: 'Filter station orders awaiting prep', url: @json(route('counter.orders.index', [$counter, 'status' => 'pending'])), keywords: 'pending waiting orders' },
            { title: 'Menu Items Catalog', desc: 'Manage station dishes, prices & live stock', url: @json(route('counter.menu-items.index', $counter)), keywords: 'menu food dishes prices stock' },
            { title: 'Add Menu Item', desc: 'Create a new dish for {{ $counter->name }}', url: @json(route('counter.menu-items.create', $counter)), keywords: 'create new dish add food' },
            @can('manage-counter-users', $counter)
            { title: 'Staff Management', desc: 'Assign counter admins & kitchen staff', url: @json(route('counter.users.index', $counter)), keywords: 'staff users roles team permissions' },
            @endcan
            { title: 'Pickup Display Board', desc: 'Open student-facing ready queue TV screen', url: @json(route('orders.pickup-board', ['counter' => $counter->id])), keywords: 'tv board pickup screen display' },
            { title: 'Profile Settings', desc: 'Edit your personal account details', url: @json(route('profile.edit')), keywords: 'profile password account settings' },
        ];
        let counterSelectedIdx = 0;

        function openSearch() {
            const m = document.getElementById('admin-search-modal');
            const inp = document.getElementById('admin-command-input');
            if (!m || !inp) return;
            m.classList.remove('hidden');
            inp.value = '';
            inp.focus();
            renderCounterResults('');
        }
        function closeSearch() {
            const m = document.getElementById('admin-search-modal');
            if (m) m.classList.add('hidden');
        }
        function renderCounterResults(q) {
            const c = document.getElementById('admin-command-results');
            if (!c) return;
            const query = (q || '').toLowerCase().trim();
            const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
            const filtered = counterPages.filter(p => !query || p.title.toLowerCase().includes(query) || p.desc.toLowerCase().includes(query) || p.keywords.includes(query));
            if (filtered.length) {
                c.innerHTML = filtered.map((p, i) => {
                    const itemPath = new URL(p.url, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                    const isHere = !query && itemPath === currentPath;
                    const badge = isHere ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background: rgba(79,70,229,0.12); color: var(--color-indigo);">Current</span>' : '';
                    return `
                        <a href="${p.url}${query ? (p.url.includes('?') ? '&' : '?') + 'search=' + encodeURIComponent(query) : ''}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl no-underline hover:bg-black/5 dark:hover:bg-white/5 transition-colors" style="text-decoration: none; ${i === counterSelectedIdx ? 'background: var(--color-surface-sunken); border: 1px solid var(--color-border)' : 'border: 1px solid transparent'}">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--color-surface-sunken); color: var(--color-muted)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg></span>
                            <span class="flex-1 min-w-0"><span class="block text-sm font-medium truncate" style="color: var(--color-text)">${p.title}</span><span class="block text-xs truncate" style="color: var(--color-muted)">${p.desc}</span></span>
                            ${badge}
                            <span class="text-xs" style="color: var(--color-muted)">↵</span>
                        </a>
                    `;
                }).join('');
            } else {
                const ordersUrl = @json(route('counter.orders.index', $counter)) + '?search=' + encodeURIComponent(query);
                const dishesUrl = @json(route('counter.menu-items.index', $counter)) + '?search=' + encodeURIComponent(query);
                c.innerHTML = `
                    <div class="px-3 py-6 text-center space-y-3">
                        <p class="text-sm" style="color: var(--color-muted)">Search across counter data for <strong style="color: var(--color-text)">"${String(query).replace(/</g, '&lt;')}"</strong></p>
                        <div class="flex items-center justify-center gap-2 flex-wrap">
                            <a href="${ordersUrl}" class="btn-cafe text-xs rounded-full">Search Orders</a>
                            <a href="${dishesUrl}" class="btn-ghost text-xs rounded-full">Search Menu Dishes</a>
                        </div>
                    </div>
                `;
            }
        }

        function openAdminDialog(id) {
            const dlg = document.getElementById(id);
            if (!dlg) return;
            dlg.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            const firstField = dlg.querySelector('input:not([type="hidden"]), select, textarea');
            if (firstField) {
                setTimeout(() => firstField.focus({ preventScroll: true }), 20);
            }
        }
        function closeAdminDialog(id) {
            const dlg = document.getElementById(id);
            if (!dlg) return;
            dlg.classList.add('hidden');
            if (!document.querySelector('[data-admin-dialog]:not(.hidden)')) {
                document.body.style.overflow = '';
            }
        }

        (function () {
            const header = document.querySelector('[data-header]');
            const scrim = document.querySelector('[data-scrim]');
            const main = document.getElementById('admin-main');
            if (!header || !scrim || !main) return;
            const FADE = 100;
            const syncMetrics = () => {
                const height = header.offsetHeight;
                main.style.setProperty('--header-height', height + 'px');
                scrim.style.setProperty('--header-scrim-height', height + FADE + 'px');
            };
            const syncScrolled = () => header.classList.toggle('is-scrolled', window.scrollY > 4);
            window.addEventListener('scroll', syncScrolled, { passive: true });
            window.addEventListener('resize', syncMetrics, { passive: true });
            if ('ResizeObserver' in window) {
                new ResizeObserver(syncMetrics).observe(header);
            }
            syncMetrics();
            syncScrolled();
        })();

        document.addEventListener('DOMContentLoaded', function () {
            updateThemeUI();
            const pinBtn = document.getElementById('sidebar-pin');
            const sidebar = document.getElementById('admin-sidebar');
            const main = document.getElementById('admin-main');
            if (pinBtn && sidebar && main) {
                const pinned = localStorage.getItem('admin.sidebar.pinned') === '1';
                if (pinned) {
                    sidebar.classList.add('is-pinned');
                    main.classList.add('sidebar-pinned');
                    pinBtn.setAttribute('aria-pressed', 'true');
                }
                pinBtn.addEventListener('click', function () {
                    const next = !sidebar.classList.contains('is-pinned');
                    sidebar.classList.toggle('is-pinned', next);
                    main.classList.toggle('sidebar-pinned', next);
                    pinBtn.setAttribute('aria-pressed', next.toString());
                    localStorage.setItem('admin.sidebar.pinned', next ? '1' : '0');
                });
            }

            const profileBtn = document.getElementById('admin-profile-btn');
            const profileMenu = document.getElementById('admin-profile-menu');
            if (profileBtn && profileMenu) {
                profileBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    window.dispatchEvent(new CustomEvent('close-notification-bell'));
                    profileMenu.classList.toggle('hidden');
                });
                document.addEventListener('click', function () {
                    profileMenu.classList.add('hidden');
                });
            }

            const trigger = document.getElementById('admin-search-trigger');
            const triggerMobile = document.getElementById('admin-search-trigger-mobile');
            const searchModal = document.getElementById('admin-search-modal');
            const searchInput = document.getElementById('admin-command-input');
            if (trigger) trigger.addEventListener('click', openSearch);
            if (triggerMobile) triggerMobile.addEventListener('click', openSearch);
            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    counterSelectedIdx = 0;
                    renderCounterResults(searchInput.value);
                });
                searchInput.addEventListener('keydown', (e) => {
                    const items = document.querySelectorAll('#admin-command-results a');
                    if (e.key === 'ArrowDown' && items.length) {
                        e.preventDefault();
                        counterSelectedIdx = (counterSelectedIdx + 1) % items.length;
                        renderCounterResults(searchInput.value);
                    } else if (e.key === 'ArrowUp' && items.length) {
                        e.preventDefault();
                        counterSelectedIdx = (counterSelectedIdx - 1 + items.length) % items.length;
                        renderCounterResults(searchInput.value);
                    } else if (e.key === 'Enter' && items[counterSelectedIdx]) {
                        e.preventDefault();
                        window.location.href = items[counterSelectedIdx].href;
                    } else if (e.key === 'Escape') {
                        closeSearch();
                    }
                });
            }

            document.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (searchModal && !searchModal.classList.contains('hidden')) closeSearch();
                    else openSearch();
                } else if (e.key === 'Escape') {
                    if (searchModal && !searchModal.classList.contains('hidden')) closeSearch();
                    document.querySelectorAll('[data-admin-dialog]:not(.hidden)').forEach(d => closeAdminDialog(d.id));
                } else if (e.key === '/') {
                    if (searchModal && !searchModal.classList.contains('hidden')) return;
                    const active = document.activeElement;
                    if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.isContentEditable)) return;
                    e.preventDefault();
                    openSearch();
                }
            });

            if (document.querySelector('[data-admin-dialog]:not(.hidden)')) {
                document.body.style.overflow = 'hidden';
            }

            document.addEventListener('click', (e) => {
                const explicit = e.target.closest('[data-open-dialog]');
                if (explicit) {
                    const targetId = explicit.getAttribute('data-open-dialog');
                    if (targetId && document.getElementById(targetId)) {
                        e.preventDefault();
                        openAdminDialog(targetId);
                        return;
                    }
                }
                const headerAction = e.target.closest('[data-page-action]');
                if (headerAction) {
                    const href = headerAction.getAttribute('href') || '';
                    if (href.includes('/menu-items') && document.getElementById('createCounterMenuItemDialog')) {
                        e.preventDefault();
                        openAdminDialog('createCounterMenuItemDialog');
                    }
                }
            });
        });

        // Progressive custom dropdown fallback when CSS appearance: base-select is unsupported
        (function () {
            if (window.CSS && CSS.supports && CSS.supports('appearance', 'base-select')) {
                return;
            }
            let activeMenu = null;
            let activeTrigger = null;

            function closeCrystalSelectMenu() {
                if (activeMenu) {
                    activeMenu.classList.add('hidden');
                    activeMenu.remove();
                    activeMenu = null;
                }
                if (activeTrigger) {
                    activeTrigger.setAttribute('aria-expanded', 'false');
                    activeTrigger = null;
                }
            }

            function enhanceSelect(sel) {
                if (sel.dataset.crystalEnhanced === '1' || sel.hasAttribute('data-native-select') || sel.multiple) {
                    return;
                }
                sel.dataset.crystalEnhanced = '1';
                const wrap = sel.closest('.saas-select-wrap, .cmd-select-wrap');
                const oldCaret = wrap ? wrap.querySelector('.saas-select-caret, .cmd-select-caret') : null;
                if (oldCaret) oldCaret.style.display = 'none';

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = sel.className + ' crystal-select-trigger';
                trigger.setAttribute('aria-haspopup', 'listbox');
                trigger.setAttribute('aria-expanded', 'false');
                if (wrap) trigger.style.paddingRight = '0.85rem';
                if (sel.disabled) trigger.disabled = true;

                const labelSpan = document.createElement('span');
                labelSpan.className = 'truncate';
                const caretSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                caretSvg.setAttribute('viewBox', '0 0 24 24');
                caretSvg.setAttribute('fill', 'none');
                caretSvg.setAttribute('stroke', 'currentColor');
                caretSvg.setAttribute('aria-hidden', 'true');
                caretSvg.setAttribute('class', 'crystal-select-trigger-caret');
                caretSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>';

                trigger.appendChild(labelSpan);
                trigger.appendChild(caretSvg);

                function syncLabel() {
                    const opt = sel.options[sel.selectedIndex] || sel.options[0];
                    labelSpan.textContent = opt ? opt.textContent.trim() : '';
                    if (sel.classList.contains('status-select')) {
                        const tones = ['emerald', 'cyan', 'indigo', 'amber', 'rose', 'neutral'];
                        const optTone = opt?.dataset?.tone;
                        if (optTone && tones.includes(optTone)) {
                            tones.forEach((t) => {
                                sel.classList.toggle('status-tone-' + t, t === optTone);
                                trigger.classList.toggle('status-tone-' + t, t === optTone);
                            });
                        } else {
                            tones.forEach((t) => {
                                trigger.classList.toggle('status-tone-' + t, sel.classList.contains('status-tone-' + t));
                            });
                        }
                        if (opt?.dataset?.live !== undefined) {
                            const isLive = opt.dataset.live === '1';
                            sel.classList.toggle('status-badge--live', isLive);
                            trigger.classList.toggle('status-badge--live', isLive);
                        } else {
                            trigger.classList.toggle('status-badge--live', sel.classList.contains('status-badge--live'));
                        }
                        trigger.classList.remove('is-filtered');
                    } else {
                        const isFiltered = sel.selectedIndex > 0 && sel.value !== '' && sel.value !== 'all';
                        trigger.classList.toggle('is-filtered', isFiltered);
                    }
                }
                syncLabel();

                sel.style.display = 'none';
                sel.parentNode.insertBefore(trigger, sel.nextSibling);
                sel.addEventListener('change', syncLabel);

                trigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isSame = activeTrigger === trigger;
                    closeCrystalSelectMenu();
                    if (isSame) return;

                    const menu = document.createElement('div');
                    menu.className = 'crystal-select-menu cafe-scroll';
                    menu.setAttribute('role', 'listbox');

                    Array.from(sel.options).forEach((opt, idx) => {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.setAttribute('role', 'option');
                        const selected = idx === sel.selectedIndex;
                        item.setAttribute('aria-selected', selected ? 'true' : 'false');
                        item.className = 'crystal-select-option' + (selected ? ' is-selected' : '');

                        const checkSlot = document.createElement('span');
                        checkSlot.className = 'crystal-select-check';
                        if (selected) {
                            const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                            check.setAttribute('viewBox', '0 0 24 24');
                            check.setAttribute('fill', 'none');
                            check.setAttribute('stroke', 'currentColor');
                            check.setAttribute('class', 'w-3.5 h-3.5 shrink-0');
                            check.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>';
                            checkSlot.appendChild(check);
                        }
                        item.appendChild(checkSlot);

                        if (opt.dataset && opt.dataset.tone) {
                            const dot = document.createElement('span');
                            dot.className = 'crystal-select-option-dot is-' + opt.dataset.tone;
                            dot.setAttribute('aria-hidden', 'true');
                            item.appendChild(dot);
                        }

                        const text = document.createElement('span');
                        text.className = 'truncate flex-1';
                        text.textContent = opt.textContent.trim();
                        item.appendChild(text);
                        if (opt.disabled) item.disabled = true;

                        item.addEventListener('click', (ev) => {
                            ev.stopPropagation();
                            sel.selectedIndex = idx;
                            syncLabel();
                            closeCrystalSelectMenu();
                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        menu.appendChild(item);
                    });

                    const menuHost = sel.closest('dialog') || document.body;
                    menuHost.appendChild(menu);
                    const rect = trigger.getBoundingClientRect();
                    menu.style.minWidth = Math.max(rect.width, 170) + 'px';
                    const menuH = Math.min(menu.scrollHeight, 280);
                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                    const openUp = spaceBelow < menuH && rect.top > spaceBelow;
                    menu.style.left = Math.min(rect.left, window.innerWidth - menu.offsetWidth - 12) + 'px';
                    menu.style.top = openUp
                        ? Math.max(8, rect.top - menuH - 6) + 'px'
                        : Math.min(window.innerHeight - menuH - 8, rect.bottom + 6) + 'px';

                    trigger.setAttribute('aria-expanded', 'true');
                    activeMenu = menu;
                    activeTrigger = trigger;
                });
            }

            function initAllSelects(root) {
                const scope = (root instanceof Element || root instanceof Document) ? root : document;
                if (!document.body || !document.body.classList.contains('admin-body')) return;
                scope.querySelectorAll('select:not([data-native-select])').forEach(enhanceSelect);
            }

            window.enhanceCrystalSelects = initAllSelects;
            document.addEventListener('DOMContentLoaded', initAllSelects);
            document.addEventListener('livewire:navigated', initAllSelects);
            document.addEventListener('click', closeCrystalSelectMenu);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeCrystalSelectMenu();
            });
            window.addEventListener('resize', closeCrystalSelectMenu, { passive: true });
        })();
    </script>

    <!-- Command Palette (⌘K) -->
    <div id="admin-search-modal" data-admin-dialog class="hidden admin-dialog-backdrop backdrop-blur-lg" style="align-items: flex-start; padding-top: 14vh;" role="dialog" aria-modal="true" aria-label="Counter command palette" onclick="if (event.target === this) closeSearch()">
        <div class="admin-dialog-panel max-w-xl relative">
            <div class="admin-dialog-header" style="padding: 0.9rem 1.15rem; align-items: center;">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="admin-dialog-icon" style="width: 34px; height: 34px; border-radius: 10px;" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input id="admin-command-input" type="text" placeholder="Search counter pages, orders, or dishes..." autocomplete="off" class="flex-1 bg-transparent outline-none text-sm" style="color: var(--color-text)">
                </div>
                <button type="button" onclick="closeSearch()" class="admin-dialog-close" aria-label="Close search" title="Close (Esc)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div id="admin-command-results" class="max-h-80 overflow-y-auto p-2.5 cafe-scroll"></div>
            <div class="admin-dialog-footer" style="margin: 0; padding: 0.75rem 1.25rem;">
                <span class="flex items-center gap-2 text-[11px]" style="color: var(--color-muted)"><span class="hidden sm:inline">↑↓ navigate</span> <span>↵ select</span></span>
                <span class="flex items-center gap-1.5 text-[11px]" style="color: var(--color-muted)"><kbd class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/10 font-mono text-[10px]">⌘K</kbd> or <kbd class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/10 font-mono text-[10px]">Esc</kbd> to close</span>
            </div>
        </div>
    </div>

    @stack('modals')
    @stack('scripts')
    <x-toast-region theme="admin" />
</body>
</html>
