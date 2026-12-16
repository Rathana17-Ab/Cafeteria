<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Cafeteria System' }} - {{ config('app.name', 'University Cafeteria') }}</title>
    <meta name="description" content="Admin dashboard for University Cafeteria management system">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/bootstrap.css', 'resources/css/app.css', 'resources/js/app.js'])
    @foreach (($scripts ?? []) as $script)
        @vite($script)
    @endforeach
    @fluxAppearance

</head>
<body class="admin-body min-h-screen antialiased">
    {{-- Fixed so the colour stays put as the page scrolls. --}}
    <div class="crystal-glow" aria-hidden="true">
        <span class="glow-indigo"></span>
        <span class="glow-cyan"></span>
        <span class="glow-amber"></span>
    </div>
    <div class="flex">
        <!-- Sidebar -->
        <aside id="admin-sidebar" class="sidebar fixed inset-y-0 left-0 z-40 flex flex-col lg:translate-x-0">
            <!-- Logo & Pin row -->
            <div class="sidebar-header">
                <a href="{{ auth()->user()?->isSuperAdmin() ? route('admin.dashboard') : route('admin.vendors.index') }}" class="brand-mark" title="Cafeteria Admin" aria-label="Cafeteria Admin">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m15 1.784-.796.795a1.125 1.125 0 1 0 1.591 0L15 1.784ZM12 1.784l-.796.795a1.125 1.125 0 1 0 1.591 0L12 1.784ZM9 1.784l-.796.795a1.125 1.125 0 1 0 1.591 0L9 1.784ZM9.75 7.547c.498-.021.998-.035 1.5-.042V6.75a.75.75 0 0 1 1.5 0v.755c.502.007 1.002.021 1.5.042V6.75a.75.75 0 0 1 1.5 0v.88l.307.022c1.55.117 2.693 1.427 2.693 2.946v1.018a62.182 62.182 0 0 0-13.5 0v-1.018c0-1.519 1.143-2.829 2.693-2.946l.307-.022v-.88a.75.75 0 0 1 1.5 0v.797ZM12 12.75c-2.472 0-4.9.184-7.274.54-1.454.217-2.476 1.482-2.476 2.916v.384a4.104 4.104 0 0 1 2.585.364 2.605 2.605 0 0 0 2.33 0 4.104 4.104 0 0 1 3.67 0 2.605 2.605 0 0 0 2.33 0 4.104 4.104 0 0 1 3.67 0 2.605 2.605 0 0 0 2.33 0 4.104 4.104 0 0 1 2.585-.364v-.384c0-1.434-1.022-2.7-2.476-2.917A49.138 49.138 0 0 0 12 12.75ZM21.75 18.131a2.604 2.604 0 0 0-1.915.165 4.104 4.104 0 0 1-3.67 0 2.605 2.605 0 0 0-2.33 0 4.104 4.104 0 0 1 3.67 0 2.605 2.605 0 0 0-2.33 0 4.104 4.104 0 0 1-3.67 0 2.604 2.604 0 0 0-1.915-.165v2.494c0 1.035.84 1.875 1.875 1.875h15.75c1.035 0 1.875-.84 1.875-1.875v-2.494Z"/></svg>
                </a>
                <span class="sidebar-logo">Cafeteria</span>
                <button type="button" id="sidebar-pin" class="pin-btn hidden lg:flex" aria-pressed="false" aria-label="Pin sidebar" title="Pin sidebar">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16.5 9.4l-1.9-1.9-3.1 3.1 1.9 1.9-4.4 1.1-2.4-2.4-1.3 1.3 5 5 1.3-1.3-2.4-2.4 1.1-4.4 1.9 1.9 3.1-3.1zM12 15l-3 3"/></svg>
                </button>
                <button onclick="closeSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full hover:bg-black/5 dark:hover:bg-white/10 flex-shrink-0" aria-label="Close navigation">
                    <svg class="w-4 h-4" style="color: var(--color-muted)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 py-3 space-y-1 overflow-y-auto cafe-scroll flex flex-col">
                @if(auth()->user()?->isSuperAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" aria-label="Dashboard">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        <span class="nav-label">Dashboard</span>
                        <span class="nav-tip">Dashboard</span>
                    </a>

                    <div class="nav-divider" aria-hidden="true"></div>

                    <a href="{{ route('admin.categories.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" aria-label="Categories">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span class="nav-label">Categories</span>
                        <span class="nav-tip">Categories</span>
                    </a>

                    <a href="{{ route('admin.menu-items.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.menu-items.*') ? 'active' : '' }}" aria-label="Menu Items">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span class="nav-label">Menu Items</span>
                        <span class="nav-tip">Menu Items</span>
                    </a>

                    <a href="{{ route('admin.orders.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" aria-label="Orders">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <span class="nav-label">Orders</span>
                        <span class="order-mini-badge" aria-hidden="true">{!! $pendingNavCount !!}</span>
                        <span class="nav-tip">Orders</span>
                    </a>

                    <a href="{{ route('admin.counters.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.counters.*') ? 'active' : '' }}" aria-label="Counters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        <span class="nav-label">Counters</span>
                        <span class="nav-tip">Counters</span>
                    </a>
                @endif

                <a href="{{ route('admin.vendors.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.vendors.*') ? 'active' : '' }}" aria-label="Vendors">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 21h18M4 10h16v11H4V10zm1-6h14l2 6H3l2-6z"/></svg>
                    <span class="nav-label">Vendors</span>
                    <span class="nav-tip">Vendors</span>
                </a>

                <a href="{{ route('admin.agreements.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.agreements.*') ? 'active' : '' }}" aria-label="Agreements">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span class="nav-label">Agreements</span>
                    <span class="nav-tip">Agreements</span>
                </a>

                <a href="{{ route('admin.inventory.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}" aria-label="Inventory">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span class="nav-label">Inventory</span>
                    <span class="nav-tip">Inventory</span>
                </a>

                <a href="{{ route('admin.purchasing.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.purchasing.*') ? 'active' : '' }}" aria-label="Purchasing">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span class="nav-label">Purchasing</span>
                    <span class="nav-tip">Purchasing</span>
                </a>

                <a href="{{ route('admin.finance.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.finance.*') ? 'active' : '' }}" aria-label="Finance">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="nav-label">Finance</span>
                    <span class="nav-tip">Finance</span>
                </a>

                @if(auth()->user()?->isSuperAdmin())
                    <a href="{{ route('admin.reports') }}" class="sidebar-nav-link {{ request()->routeIs('admin.reports*') ? 'active' : '' }}" aria-label="Reports">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="nav-label">Reports</span>
                        <span class="nav-tip">Reports</span>
                    </a>

                    <div class="nav-divider" aria-hidden="true"></div>

                    <a href="{{ route('admin.users.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" aria-label="Users">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span class="nav-label">Users</span>
                        <span class="nav-tip">Users</span>
                    </a>

                    <a href="{{ route('admin.announcements.index') }}" class="sidebar-nav-link {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}" aria-label="Announcements">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        <span class="nav-label">Announcements</span>
                        <span class="nav-tip">Announcements</span>
                    </a>
                @endif
            </nav>

            <!-- Sidebar footer -->
            <div class="py-2.5 flex flex-col gap-1 flex-shrink-0" style="border-top: 1px solid var(--color-border-subtle)">
                <a id="admin-settings-trigger" href="{{ route('profile.edit') }}" class="sidebar-nav-link {{ request()->is('settings*') ? 'active' : '' }}" aria-label="Settings">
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

        <!-- Overlay for mobile -->
        <div id="admin-overlay" onclick="closeSidebar()" class="hidden fixed inset-0 bg-black/40 backdrop-blur-sm z-30 lg:hidden"></div>

        <!-- Main Content -->
        <div id="admin-main" class="admin-main flex-1 min-w-0 min-h-screen flex flex-col">
            {{-- Fixed band the content dissolves under. Sits below the bar in the
                 stacking order and covers the same horizontal span, so the two
                 edges line up exactly. --}}
            <div class="admin-scrim" data-scrim aria-hidden="true"></div>

            <!-- Header: floating frosted glass capsule with smart per-page detector -->
            <header class="admin-header" data-header>
                @php
                    $firstName = trim(strtok(auth()->user()->name ?? 'Admin', ' ')) ?: 'Admin';
                    $pageCtx = \App\Support\AdminPageContext::resolve(request(), $title ?? null);
                    $detector = $pageCtx['detector'];
                    $detectorClass = 'header-detector-'.$detector['tone'];
                    $quickAction = $pageCtx['action'];
                @endphp
                <div class="admin-header-row flex items-center justify-between gap-3 lg:gap-4 px-4 lg:px-5 h-[60px]">
                    <!-- Left: mobile toggle + contextual heading + smart page detector -->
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
                                            <a href="{{ $crumb['url'] }}" class="header-crumb-link truncate max-w-[120px]">{{ $crumb['label'] }}</a>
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

                    <!-- Right: Contextual Action + Segmented Light/Dark Switch + Divider + Bell + Unified Account Pill -->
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
                                @elseif($quickAction['kind'] === 'export')
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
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

                        {{-- Live notification bell dropdown --}}
                        <x-notification-bell variant="admin" />

                        <!-- Unified Account Pill -->
                        <div class="relative">
                            <button id="admin-profile-btn" type="button" class="header-profile-pill" aria-label="Account menu" title="{{ auth()->user()->name }}">
                                <span class="header-profile-avatar">
                                    {{ auth()->user()->initials() }}
                                    <span class="header-profile-online" aria-hidden="true"></span>
                                </span>
                                <span class="header-profile-name hidden xl:inline text-[12.5px] font-semibold max-w-[100px] truncate">{{ $firstName }}</span>
                                <svg class="header-profile-caret hidden xl:block w-3.5 h-3.5 shrink-0 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="admin-profile-menu" class="hidden absolute right-0 mt-3 w-64 profile-dropdown z-50">
                                <div class="px-4 py-3.5 flex items-center gap-3" style="background: var(--color-surface-sunken)">
                                    <span class="avatar-ring">{{ auth()->user()->initials() }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm font-semibold truncate" style="color: var(--color-text)">{{ auth()->user()->name }}</p>
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider shrink-0" style="background: rgba(79, 70, 229, 0.14); color: var(--color-indigo);">{{ auth()->user()?->isSuperAdmin() ? 'Super Admin' : 'Manager' }}</span>
                                        </div>
                                        <p class="text-xs truncate" style="color: var(--color-muted)">{{ auth()->user()->email }}</p>
                                    </div>
                                </div>
                                <div class="py-1.5 px-1.5">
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
                        @if(auth()->user()?->isSuperAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="glass-dock-pill {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">Dashboard</a>
                            <a href="{{ route('admin.orders.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}">Orders</a>
                            <a href="{{ route('admin.menu-items.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.menu-items.*') ? 'is-active' : '' }}">Menu Items</a>
                            <a href="{{ route('admin.categories.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">Categories</a>
                            <a href="{{ route('admin.counters.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.counters.*') ? 'is-active' : '' }}">Counters</a>
                        @endif
                        <a href="{{ route('admin.vendors.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.vendors.*') ? 'is-active' : '' }}">Vendors</a>
                        <a href="{{ route('admin.agreements.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.agreements.*') ? 'is-active' : '' }}">Agreements</a>
                        @if(auth()->user()?->isSuperAdmin())
                            <a href="{{ route('admin.reports') }}" class="glass-dock-pill {{ request()->routeIs('admin.reports*') ? 'is-active' : '' }}">Reports</a>
                            <a href="{{ route('admin.users.index') }}" class="glass-dock-pill {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">Users</a>
                            <a href="{{ route('admin.menu-items.index', ['create' => 1]) }}" data-open-dialog="createMenuItemDialog" class="glass-dock-add" aria-label="Add Menu Item" title="Add Menu Item">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                            </a>
                        @else
                            <a href="{{ route('admin.vendors.create') }}" class="glass-dock-add" aria-label="New Vendor" title="New Vendor">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                            </a>
                        @endif
                    </div>
                </nav>
            </div>
        </div>
    </div>

    @fluxScripts
    <script>
        // Sidebar controls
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

        // Theme
        function toggleThemeMenu(){ const el=document.getElementById('admin-theme-menu'); if(el) el.classList.toggle('hidden'); }
        function toggleProfileMenu(){ const el=document.getElementById('admin-profile-menu'); if(el) el.classList.toggle('hidden'); }
        function updateThemeUI(appearance){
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
        function setAdminTheme(appearance){
            if(window.Flux && window.Flux.applyAppearance){
                window.Flux.applyAppearance(appearance);
            } else {
                if(appearance==='dark'){
                    localStorage.setItem('flux.appearance','dark');
                    document.documentElement.classList.add('dark');
                } else if(appearance==='light'){
                    localStorage.setItem('flux.appearance','light');
                    document.documentElement.classList.remove('dark');
                } else {
                    localStorage.removeItem('flux.appearance');
                    if(window.matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');
                    else document.documentElement.classList.remove('dark');
                }
            }
            updateThemeUI(appearance);
        }

        // Search palette
        const adminPages = [
            @if(auth()->user()?->isSuperAdmin())
            {title:'Dashboard', desc:'Overview stats & revenue', url:"{{ route('admin.dashboard') }}", keywords:'dashboard home stats overview'},
            {title:'Categories', desc:'Browse all categories', url:"{{ route('admin.categories.index') }}", keywords:'categories category list'},
            {title:'Create Category', desc:'Add new category', url:"{{ route('admin.categories.index', ['create' => 1]) }}", keywords:'create category new add'},
            {title:'Menu Items', desc:'Manage menu items', url:"{{ route('admin.menu-items.index') }}", keywords:'menu items food dish list'},
            {title:'Create Menu Item', desc:'Add new menu item', url:"{{ route('admin.menu-items.index', ['create' => 1]) }}", keywords:'create menu new add'},
            {title:'Orders', desc:'All orders', url:"{{ route('admin.orders.index') }}", keywords:'orders order list'},
            {title:'Users', desc:'Manage users & wallets', url:"{{ route('admin.users.index') }}", keywords:'users user wallet'},
            {title:'Counters', desc:'Manage counters', url:"{{ route('admin.counters.index') }}", keywords:'counters counter shop'},
            {title:'Create Counter', desc:'Add new counter', url:"{{ route('admin.counters.index', ['create' => 1]) }}", keywords:'create counter new add'},
            @endif
            {title:'Vendors', desc:'Independent vendor operators', url:"{{ route('admin.vendors.index') }}", keywords:'vendors vendor concessionaire tenant'},
            {title:'Register Vendor', desc:'Add a new vendor', url:"{{ route('admin.vendors.create') }}", keywords:'create vendor new add'},
            {title:'Business Agreements', desc:'Vendor rent & commission agreements', url:"{{ route('admin.agreements.index') }}", keywords:'agreements contracts rent commission'},
            {title:'New Agreement', desc:'Draft vendor agreement', url:"{{ route('admin.agreements.create') }}", keywords:'create agreement contract draft'},
            {title:'View Site', desc:'Go to customer menu', url:"{{ route('menu.index') }}", keywords:'site menu customer view'},
            {title:'Profile', desc:'Edit profile', url:"{{ route('profile.edit') }}", keywords:'profile settings edit'},
        ];
        let selectedIdx = 0;
        const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        function openSearch(){ const m=document.getElementById('admin-search-modal'), inp=document.getElementById('admin-command-input'); if(!m||!inp) return; m.classList.remove('hidden'); inp.value=''; inp.focus(); renderResults(''); }
        function closeSearch(){ const m=document.getElementById('admin-search-modal'); if(m) m.classList.add('hidden'); }
        function renderResults(q){
            const c=document.getElementById('admin-command-results'); if(!c) return;
            const query=(q||'').toLowerCase().trim();
            const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
            let filtered = adminPages.filter(p=> !query || p.title.toLowerCase().includes(query) || p.desc.toLowerCase().includes(query) || p.keywords.includes(query));
            let html='';
            if(filtered.length){
                html = filtered.map((p,i)=>{
                    const itemPath = new URL(p.url, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                    const isHere = !query && itemPath === currentPath;
                    const badge = isHere ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background: rgba(79,70,229,0.12); color: var(--color-indigo);">Current</span>' : '';
                    return `
                    <a href="${p.url}${query ? (p.url.includes('?')?'&':'?')+'search='+encodeURIComponent(query) : ''}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl no-underline hover:bg-black/5 dark:hover:bg-white/5 transition-colors" style="text-decoration: none; ${i===selectedIdx ? 'background: var(--color-surface-sunken); border: 1px solid var(--color-border)' : 'border: 1px solid transparent'}">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--color-surface-sunken); color: var(--color-muted)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg></span>
                        <span class="flex-1 min-w-0"><span class="block text-sm font-medium truncate" style="color: var(--color-text)">${p.title}</span><span class="block text-xs truncate" style="color: var(--color-muted)">${p.desc}</span></span>
                        ${badge}
                        <span class="text-xs" style="color: var(--color-muted)">↵</span>
                    </a>
                `;
                }).join('');
            } else {
                html = `<div class="px-3 py-8 text-center"><p class="text-sm" style="color: var(--color-muted)">No page matches <span class="font-medium" data-q="${esc(query)}" style="color: var(--color-text)"></span></p><button type="button" data-action="filter-list" class="mt-3 px-3 py-1.5 rounded-full text-xs btn-cafe">Filter current list</button></div>`;
            }
            c.innerHTML = html;
            const quoteEl = c.querySelector('[data-q]');
            if(quoteEl) quoteEl.textContent = '"' + query + '"';
            const filterBtn = c.querySelector('[data-action="filter-list"]');
            if(filterBtn) filterBtn.addEventListener('click', ()=>submitCurrentSearch(query));
        }
        function scrollSelectedIntoView(){
            const results=document.getElementById('admin-command-results');
            if(!results) return;
            const items=results.querySelectorAll('a');
            if(items[selectedIdx]) items[selectedIdx].scrollIntoView({block:'nearest'});
        }
        function submitCurrentSearch(q){
            const q2=(q||'').trim();
            if(!q2) return;
            window.location.href = @json(route('admin.search')) + '?q=' + encodeURIComponent(q2);
        }
        /* ---------- Header: pinned to the top of the viewport ---------- */
        (function () {
            const header = document.querySelector('[data-header]');
            const scrim = document.querySelector('[data-scrim]');
            const main = document.getElementById('admin-main');

            if (!header || !scrim || !main) {
                return;
            }

            /*
             * The bar is position:fixed, which takes it out of flow, so the
             * content column has to be pushed down by its height or the first
             * row of every page sits underneath it. Measured rather than
             * hardcoded: the bar grows a second row on narrow screens where the
             * search field wraps, and a fixed number would clip that row.
             *
             * The scrim's height follows from the same measurement for the same
             * reason, plus the distance over which the content dissolves.
             */
            const FADE = 100;
            let ticking = false;

            const syncMetrics = function () {
                const height = header.offsetHeight;

                main.style.setProperty('--header-height', height + 'px');
                scrim.style.setProperty('--header-scrim-height', height + FADE + 'px');

                ticking = false;
            };

            /* Past the first few pixels the bar is over scrolling content rather
               than the top of the page, so its background strengthens. */
            const syncScrolled = function () {
                header.classList.toggle('is-scrolled', window.scrollY > 4);
            };

            window.addEventListener(
                'scroll',
                function () {
                    syncScrolled();
                },
                { passive: true }
            );

            /* A bar that changes height changes the content offset too, so a
               resize has to re-measure. Debounced to one frame per burst. */
            window.addEventListener(
                'resize',
                function () {
                    if (ticking) {
                        return;
                    }

                    ticking = true;
                    window.requestAnimationFrame(syncMetrics);
                },
                { passive: true }
            );

            /* Fonts and images can settle after first paint and change the bar's
               height, so re-measure once everything has loaded. */
            window.addEventListener('load', syncMetrics, { once: true });

            syncMetrics();
            syncScrolled();
        })();

        /* ---------- Sidebar hover-expand + pin ---------- */
        (function () {
            const sidebar = document.getElementById('admin-sidebar');
            const main = document.getElementById('admin-main');
            const pinBtn = document.getElementById('sidebar-pin');

            if (!sidebar) {
                return;
            }

            const STORAGE_KEY = 'sidebar_pinned';
            let isPinned = false;
            let hovering = false;
            let closeTimer = null;

            // Suppress the width and offset animations while the initial state is applied.
            sidebar.classList.add('no-transition');
            if (main) {
                main.classList.add('no-transition');
            }

            const clearCloseTimer = function () {
                if (closeTimer !== null) {
                    clearTimeout(closeTimer);
                    closeTimer = null;
                }
            };

            const render = function () {
                const isExpanded = isPinned || hovering;

                sidebar.classList.toggle('pinned', isPinned);
                sidebar.classList.toggle('expanded', isExpanded);

                // Keep the content column in step so the page reflows rather than
                // sitting underneath the wider rail.
                if (main) {
                    main.classList.toggle('sidebar-expanded', isExpanded);
                }

                if (pinBtn) {
                    pinBtn.classList.toggle('active', isPinned);
                    pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
                    const text = isPinned ? 'Unpin sidebar' : 'Pin sidebar';
                    pinBtn.setAttribute('aria-label', text);
                    pinBtn.setAttribute('title', text);
                }
            };

            try {
                isPinned = localStorage.getItem(STORAGE_KEY) === 'true';
            } catch (e) {
                isPinned = false;
            }
            render();

            // Let the browser paint the pinned/collapsed width without animating.
            setTimeout(function () {
                sidebar.classList.remove('no-transition');
                if (main) {
                    main.classList.remove('no-transition');
                }
            }, 50);

            const hoverCapable = window.matchMedia('(hover: hover) and (pointer: fine)');

            const scheduleClose = function (delay) {
                clearCloseTimer();
                closeTimer = setTimeout(function () {
                    closeTimer = null;
                    if (!sidebar.matches(':hover')) {
                        hovering = false;
                        render();
                    }
                }, delay);
            };

            const onEdgeTrack = function (ev) {
                if (!hovering || isPinned) {
                    document.removeEventListener('mousemove', onEdgeTrack);
                    return;
                }
                const rect = sidebar.getBoundingClientRect();
                const inLeftGutter = ev.clientX <= rect.left && ev.clientY >= 0 && ev.clientY <= window.innerHeight;
                const insideRail = ev.clientX >= rect.left && ev.clientX <= rect.right && ev.clientY >= rect.top && ev.clientY <= rect.bottom;
                if (insideRail || inLeftGutter) {
                    clearCloseTimer();
                    return;
                }
                document.removeEventListener('mousemove', onEdgeTrack);
                scheduleClose(140);
            };

            sidebar.addEventListener('mouseenter', function () {
                if (!hoverCapable.matches) {
                    return;
                }
                clearCloseTimer();
                document.removeEventListener('mousemove', onEdgeTrack);
                hovering = true;
                render();
            });

            sidebar.addEventListener('mouseleave', function (e) {
                document.removeEventListener('mousemove', onEdgeTrack);
                if (isPinned) {
                    hovering = false;
                    return;
                }
                const rect = sidebar.getBoundingClientRect();
                // If pointer slipped into the 16px left margin between viewport edge and floating rail, wait before closing.
                if (e.clientX <= rect.left && e.clientX >= 0 && e.clientY >= 0 && e.clientY <= window.innerHeight) {
                    document.addEventListener('mousemove', onEdgeTrack, { passive: true });
                    return;
                }
                scheduleClose(160);
            });

            if (pinBtn) {
                pinBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    clearCloseTimer();
                    isPinned = !isPinned;

                    try {
                        localStorage.setItem(STORAGE_KEY, isPinned ? 'true' : 'false');
                    } catch (err) {
                        /* private mode: state stays in-memory only */
                    }

                    render();
                });
            }
        })();

        document.addEventListener('DOMContentLoaded', ()=>{
            const themeBtn=document.getElementById('admin-theme-btn');
            const profileBtn=document.getElementById('admin-profile-btn');
            const themeMenu=document.getElementById('admin-theme-menu');
            const profileMenu=document.getElementById('admin-profile-menu');
            if(themeBtn) themeBtn.addEventListener('click', (e)=>{ e.stopPropagation(); if(profileMenu) profileMenu.classList.add('hidden'); window.dispatchEvent(new CustomEvent('close-notification-bell')); toggleThemeMenu(); });
            if(profileBtn) profileBtn.addEventListener('click', (e)=>{ e.stopPropagation(); if(themeMenu) themeMenu.classList.add('hidden'); window.dispatchEvent(new CustomEvent('close-notification-bell')); toggleProfileMenu(); });
            document.addEventListener('click', (e)=>{
                if(themeBtn && themeBtn.contains(e.target)) return;
                if(profileBtn && profileBtn.contains(e.target)) return;
                if(themeMenu && !themeMenu.contains(e.target)) themeMenu.classList.add('hidden');
                if(profileMenu && !profileMenu.contains(e.target)) profileMenu.classList.add('hidden');
            });
            const mql = window.matchMedia('(prefers-color-scheme: dark)');
            const onSchemeChange = ()=>{ if(!localStorage.getItem('flux.appearance')){
                if(mql.matches) document.documentElement.classList.add('dark'); else document.documentElement.classList.remove('dark');
                updateThemeUI('system');
            }};
            if(mql.addEventListener) mql.addEventListener('change', onSchemeChange);
            else if(mql.addListener) mql.addListener(onSchemeChange);
            updateThemeUI(localStorage.getItem('flux.appearance') || 'system');
            const kbd=document.getElementById('search-kbd');
            if(kbd) kbd.textContent = navigator.platform.toUpperCase().indexOf('MAC')>=0 ? '⌘ K' : 'Ctrl K';
            // search triggers
            const trigger=document.getElementById('admin-search-trigger');
            const triggerMobile=document.getElementById('admin-search-trigger-mobile');
            const modal=document.getElementById('admin-search-modal');
            const backdrop=document.getElementById('admin-search-backdrop');
            const input=document.getElementById('admin-command-input');
            const results=document.getElementById('admin-command-results');
            if(trigger) trigger.addEventListener('click', openSearch);
            if(triggerMobile) triggerMobile.addEventListener('click', openSearch);
            if(backdrop) backdrop.addEventListener('click', closeSearch);
            if(input){
                input.addEventListener('input', (e)=>{ selectedIdx=0; renderResults(e.target.value); });
                input.addEventListener('keydown', (e)=>{
                    const items = results ? results.querySelectorAll('a') : [];
                    if(e.key==='ArrowDown'){ e.preventDefault(); selectedIdx=Math.min(selectedIdx+1, Math.max(items.length-1,0)); renderResults(input.value); scrollSelectedIntoView(); }
                    else if(e.key==='ArrowUp'){ e.preventDefault(); selectedIdx=Math.max(selectedIdx-1,0); renderResults(input.value); scrollSelectedIntoView(); }
                    else if(e.key==='Enter'){
                        e.preventDefault();
                        if(items[selectedIdx]) window.location.href=items[selectedIdx].href;
                        else submitCurrentSearch(input.value);
                    } else if(e.key==='Escape'){ closeSearch(); }
                });
            }
            // Global ⌘K / Ctrl+K
            document.addEventListener('keydown', (e)=>{
                if((e.metaKey || e.ctrlKey) && e.key.toLowerCase()==='k'){
                    e.preventDefault();
                    if(modal && !modal.classList.contains('hidden')) closeSearch();
                    else openSearch();
                } else if(e.key==='Escape'){
                    if(modal && !modal.classList.contains('hidden')) closeSearch();
                    document.querySelectorAll('[data-admin-dialog]:not(.hidden)').forEach(d => closeAdminDialog(d.id));
                } else if(e.key==='/'){
                    if(modal && !modal.classList.contains('hidden')) return;
                    const active=document.activeElement;
                    if(active && (active.tagName==='INPUT' || active.tagName==='TEXTAREA' || active.isContentEditable)) return;
                    e.preventDefault(); openSearch();
                }
            });

            // Auto-lock body scroll if a validation-reopened or ?create=1 dialog starts open
            if (document.querySelector('[data-admin-dialog]:not(.hidden)')) {
                document.body.style.overflow = 'hidden';
            }

            // Intercept triggers with [data-open-dialog] or matching header quick-actions when dialog is present on page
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
                    const map = [
                        { match: '/admin/categories', id: 'createCategoryDialog' },
                        { match: '/admin/menu-items', id: 'createMenuItemDialog' },
                        { match: '/admin/counters', id: 'createCounterDialog' },
                    ];
                    const hit = map.find(item => href.includes(item.match) && document.getElementById(item.id));
                    if (hit) {
                        e.preventDefault();
                        openAdminDialog(hit.id);
                    }
                }
            });
        });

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
                if (wrap) {
                    trigger.style.paddingRight = '0.85rem';
                }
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
    <div id="admin-search-modal" data-admin-dialog class="hidden admin-dialog-backdrop backdrop-blur-lg" style="align-items: flex-start; padding-top: 14vh;" role="dialog" aria-modal="true" aria-label="Command palette" onclick="if (event.target === this) closeSearch()">
        <div class="admin-dialog-panel max-w-xl relative">
            <div class="admin-dialog-header" style="padding: 0.9rem 1.15rem; align-items: center;">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="admin-dialog-icon" style="width: 34px; height: 34px; border-radius: 10px;" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input id="admin-command-input" type="text" placeholder="Search pages or filter current list..." autocomplete="off" class="flex-1 bg-transparent outline-none text-sm" style="color: var(--color-text)">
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
    <x-toast-region theme="admin" />
</body>
</html>
