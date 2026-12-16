<x-admin.layouts.app :title="__('Users & Campus Wallet Registry')">
    @php
        $userSearch = request('search', '');
        $userRole = request('role', '');
        $userWallet = request('wallet', '');
        $userSort = request('sort', 'latest');
        $userView = request('view', 'table') === 'cards' ? 'cards' : 'table';
        $userQuery = request()->query();
        unset($userQuery['page']);

        $totalAccounts = max(0, (int) ($userStats['all'] ?? $users->total()));
        $verifiedAccounts = (int) ($userStats['verified'] ?? 0);
        $verifiedPct = $totalAccounts > 0 ? (int) round(($verifiedAccounts / $totalAccounts) * 100) : 0;
        $fundedAccounts = (int) ($userStats['funded'] ?? 0);
        $fundedPct = $totalAccounts > 0 ? (int) round(($fundedAccounts / $totalAccounts) * 100) : 0;
        $totalFloatCents = (int) ($userStats['total_wallet_balance'] ?? 0);

        $userChips = [];
        if (filled($userSearch)) {
            $userChips[] = [
                'label' => 'Search',
                'value' => '"' . $userSearch . '"',
                'remove_url' => route('admin.users.index', array_diff_key($userQuery, ['search' => ''])),
            ];
        }
        if (filled($userRole)) {
            $userChips[] = [
                'label' => 'Role',
                'value' => $userRole === 'admin' ? 'Admins Only' : 'Students / Users',
                'remove_url' => route('admin.users.index', array_diff_key($userQuery, ['role' => ''])),
            ];
        }
        if (filled($userWallet)) {
            $userChips[] = [
                'label' => 'Wallet',
                'value' => $userWallet === 'funded' ? 'With Balance' : 'Zero Balance',
                'remove_url' => route('admin.users.index', array_diff_key($userQuery, ['wallet' => ''])),
            ];
        }
        if ($userSort !== '' && $userSort !== 'latest') {
            $sortMap = ['orders_desc' => 'Most Orders', 'name' => 'Name (A-Z)'];
            $userChips[] = [
                'label' => 'Sort',
                'value' => $sortMap[$userSort] ?? $userSort,
                'remove_url' => route('admin.users.index', array_diff_key($userQuery, ['sort' => ''])),
            ];
        }
    @endphp

    <!-- Page Header -->
    <x-admin.page-header
        eyebrow="CAMPUS ACCOUNTS & WALLETS"
        title="Users & Campus Wallet Registry"
        description="Manage campus accounts, prepaid wallet balances, and administrative role permissions."
        tone="cyan"
        :scope="number_format($totalAccounts) . ' ' . \Illuminate\Support\Str::plural('Account', $totalAccounts)"
    >
        <x-slot:actions>
            <button type="button" onclick="openWalletModal()" class="btn-cafe">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
                <span>Adjust / Top-Up Wallet</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Executive KPI Strip -->
    @php
        $studentPct = $totalAccounts > 0 ? round((($userStats['pure_student'] ?? 0) / $totalAccounts) * 100) : 0;
        $staffPct = $totalAccounts > 0 ? round((($userStats['staff'] ?? 0) / $totalAccounts) * 100) : 0;
        $adminPct = max(0, 100 - $studentPct - $staffPct);
        $ringC = 2 * M_PI * 25;
        $verifiedRingOffset = round($ringC * (1 - ($verifiedPct / 100)), 2);
    @endphp
    <div class="kpi-grid">
        {{-- 1. Total Campus Float --}}
        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Wallet Float</span>
                        <span class="kpi-caption">Avg {{ \App\Support\Money::format($userStats['avg_funded_balance'] ?? 0) }} / funded</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ \App\Support\Money::format($totalFloatCents) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">7d +{{ \App\Support\Money::format($userStats['credits_7d'] ?? 0) }}</span>
                <span class="tabular-nums">{{ \App\Support\Money::formatKhr($totalFloatCents) }}</span>
            </div>
        </div>

        {{-- 2. Total Accounts & Role Split --}}
        <a href="{{ route('admin.users.index') }}" class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Accounts</span>
                        <span class="kpi-caption">{{ number_format($userStats['total_points'] ?? 0) }} campus Bite pts</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($totalAccounts) }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">+{{ $userStats['new_7d'] ?? 0 }} this week</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    <span class="kpi-meter-seg" style="width: {{ $studentPct }}%; background: var(--color-indigo);"></span>
                    @if($staffPct > 0)
                        <span class="kpi-meter-seg" style="width: {{ $staffPct }}%; background: var(--color-cyan);"></span>
                    @endif
                    <span class="kpi-meter-seg" style="width: {{ $adminPct }}%; background: var(--color-emerald);"></span>
                </div>
                <div class="kpi-sub">
                    <div class="kpi-sub-left">
                        <span class="trend-neutral">{{ number_format($userStats['pure_student'] ?? 0) }} Students</span>
                        <span>&middot;</span>
                        <span class="trend-pos">{{ number_format($userStats['admin'] ?? 0) }} Admins</span>
                    </div>
                </div>
            </div>
        </a>

        {{-- 3. Verified & Security Ring --}}
        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Verified Accounts</span>
                        <span class="kpi-caption">{{ number_format($userStats['unverified'] ?? 0) }} unverified pending</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value">{{ $verifiedPct }}%</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="usersVerifiedGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#06B6D4"/>
                                    <stop offset="100%" stop-color="#4F46E5"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#usersVerifiedGrad)" stroke-dasharray="{{ round($ringC, 2) }}" stroke-dashoffset="{{ $verifiedRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ $verifiedPct }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">{{ number_format($userStats['two_factor'] ?? 0) }} with 2FA</span>
                <span>{{ number_format($verifiedAccounts) }} / {{ number_format($totalAccounts) }} verified</span>
            </div>
        </div>

        {{-- 4. Funded Wallets & Adoption --}}
        <a href="{{ route('admin.users.index', ['wallet' => 'funded']) }}" class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Funded Wallets</span>
                        <span class="kpi-caption">{{ number_format($userStats['empty'] ?? 0) }} accounts at $0.00</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($fundedAccounts) }} / {{ number_format($totalAccounts) }}</div>
                    <span class="kpi-pill-chip kpi-chip-amber">{{ $fundedPct }}% Active</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    <span class="kpi-meter-seg" style="width: {{ $fundedPct }}%; background: linear-gradient(90deg, #F59E0B, #10B981);"></span>
                </div>
                <div class="kpi-sub">
                    <span><strong>{{ number_format($fundedAccounts) }}</strong> wallets ready for instant checkout</span>
                </div>
            </div>
        </a>
    </div>

    <!-- Separated SaaS Filter Hub -->
    <div class="saas-filter-hub">
        <form method="GET" action="{{ route('admin.users.index') }}" class="space-y-3">
            @if($userView === 'cards')
                <input type="hidden" name="view" value="cards">
            @endif
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="saas-filter-row flex-1">
                    <div class="saas-search-wrap sm:max-w-xs">
                        <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input
                            type="search"
                            name="search"
                            id="search"
                            value="{{ $userSearch }}"
                            aria-label="Search users by name or email"
                            placeholder="Search by student name or email..."
                            class="saas-search-input"
                        >
                        @if(filled($userSearch))
                            <a href="{{ route('admin.users.index', array_diff_key($userQuery, ['search' => ''])) }}" class="saas-search-clear" title="Clear search" aria-label="Clear search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>

                    <div class="saas-select-wrap">
                        <select name="role" aria-label="Filter users by role" onchange="this.form.submit()" class="saas-select">
                            <option value="">All Roles</option>
                            <option value="admin" @selected($userRole === 'admin')>Admins Only ({{ $userStats['admin'] ?? 0 }})</option>
                            <option value="student" @selected($userRole === 'student')>Students / Users ({{ $userStats['student'] ?? 0 }})</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="wallet" aria-label="Filter by wallet status" onchange="this.form.submit()" class="saas-select">
                            <option value="">All Wallets</option>
                            <option value="funded" @selected($userWallet === 'funded')>Funded Balance ({{ $userStats['funded'] ?? 0 }})</option>
                            <option value="empty" @selected($userWallet === 'empty')>Zero Balance</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="sort" aria-label="Sort users" onchange="this.form.submit()" class="saas-select">
                            <option value="latest" @selected($userSort === 'latest' || $userSort === '')>Sort: Newest</option>
                            <option value="orders_desc" @selected($userSort === 'orders_desc')>Most Orders</option>
                            <option value="name" @selected($userSort === 'name')>Sort: Name (A-Z)</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <button type="submit" class="btn-ghost h-[38px] px-3.5 rounded-xl text-xs cursor-pointer">
                        <span>Search</span>
                    </button>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">
                        Showing <strong style="color: var(--color-text)">{{ $users->total() }}</strong> {{ \Illuminate\Support\Str::plural('member', $users->total()) }}
                    </div>

                    <div class="inline-flex items-center rounded-xl p-0.5 border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)">
                        <a href="{{ route('admin.users.index', array_merge($userQuery, ['view' => 'table'])) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $userView === 'table' ? 'bg-white dark:bg-white/15 shadow-xs text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <span>Table</span>
                        </a>
                        <a href="{{ route('admin.users.index', array_merge($userQuery, ['view' => 'cards'])) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $userView === 'cards' ? 'bg-white dark:bg-white/15 shadow-xs text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Cards</span>
                        </a>
                    </div>

                    <a href="{{ route('admin.users.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                </div>
            </div>

            <!-- Quick Role & Wallet Presets -->
            <div class="saas-presets-row">
                @php
                    $userBase = array_filter([
                        'search' => $userSearch,
                        'sort' => $userSort !== 'latest' ? $userSort : null,
                        'view' => $userView === 'cards' ? 'cards' : null,
                    ]);
                @endphp
                <a href="{{ route('admin.users.index', $userBase) }}" class="saas-preset-pill {{ $userRole === '' && $userWallet === '' ? 'is-active' : '' }}">
                    All Accounts ({{ $userStats['all'] ?? $users->total() }})
                </a>
                <a href="{{ route('admin.users.index', array_merge($userBase, ['role' => 'student', 'wallet' => $userWallet ?: null])) }}" class="saas-preset-pill {{ $userRole === 'student' ? 'is-active' : '' }}">
                    Students ({{ $userStats['student'] ?? 0 }})
                </a>
                <a href="{{ route('admin.users.index', array_merge($userBase, ['role' => 'admin', 'wallet' => $userWallet ?: null])) }}" class="saas-preset-pill {{ $userRole === 'admin' ? 'is-active' : '' }}">
                    Admins ({{ $userStats['admin'] ?? 0 }})
                </a>
                <a href="{{ route('admin.users.index', array_merge($userBase, ['wallet' => 'funded', 'role' => $userRole ?: null])) }}" class="saas-preset-pill {{ $userWallet === 'funded' ? 'is-active' : '' }}">
                    Funded Wallets ({{ $userStats['funded'] ?? 0 }})
                </a>
                <a href="{{ route('admin.users.index', array_merge($userBase, ['wallet' => 'empty', 'role' => $userRole ?: null])) }}" class="saas-preset-pill {{ $userWallet === 'empty' ? 'is-active' : '' }}">
                    Zero Balance
                </a>
            </div>

            <x-admin.active-filter-chips
                :chips="$userChips"
                :reset-url="route('admin.users.index')"
                :total="$users->total()"
                noun="account"
            />
        </form>
    </div>

    <!-- Users Directory -->
    <div class="cafe-card overflow-x-clip">
        <div class="px-4 py-3 border-b border-black/8 dark:border-white/10 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl border bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </span>
                <div class="min-w-0">
                    <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">Registered Accounts</h3>
                    <p class="text-xs truncate" style="color: var(--color-muted)">Click Ledger to audit full wallet history, or Top-Up for immediate deposits</p>
                </div>
            </div>
            <div class="text-xs shrink-0" style="color: var(--color-muted)">
                Exchange Reference: <span class="font-semibold text-emerald-600 dark:text-emerald-400">1 USD = 4,100 KHR</span>
            </div>
        </div>

        @if($users->isEmpty())
            <div class="p-12 text-center" style="color: var(--color-muted)">
                <svg class="mx-auto h-12 w-12 text-slate-400 dark:text-zinc-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <p class="text-base font-semibold" style="color: var(--color-text)">No users found</p>
                <p class="text-xs mt-1">
                    {{ count($userChips) > 0 ? 'No accounts match the active filters.' : 'No accounts are registered yet.' }}
                </p>
                @if(count($userChips) > 0)
                    <a href="{{ route('admin.users.index') }}" class="btn-ghost text-xs rounded-full inline-flex mt-4">Reset Active Filters</a>
                @endif
            </div>
        @elseif($userView === 'cards')
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($users as $user)
                    @php
                        $balanceCents = (int) ($user->wallet?->balance ?? 0);
                        $balanceDollars = \App\Support\Money::format($balanceCents);
                        $balanceKhr = \App\Support\Money::formatKhr($balanceCents);
                        $avatarUrl = method_exists($user, 'avatarUrl') ? $user->avatarUrl() : null;
                        $colorPalette = ['bg-indigo-600', 'bg-blue-600', 'bg-emerald-600', 'bg-amber-600', 'bg-rose-600', 'bg-cyan-600'];
                        $avatarColor = $colorPalette[$user->id % count($colorPalette)];
                    @endphp
                    <div class="rounded-2xl border border-black/8 dark:border-white/10 p-4 flex flex-col justify-between gap-4 transition-all hover:border-indigo-500/35" style="background: var(--color-surface-sunken)">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-white/60 dark:ring-white/15 shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-full {{ $avatarColor }} text-white flex items-center justify-center font-bold text-xs shadow-sm shrink-0">
                                        {{ $user->initials() }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-sm font-bold truncate" style="color: var(--color-text)">{{ $user->name }}</p>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">{{ $user->email }}</p>
                                    <p class="text-[10px] font-mono mt-0.5" style="color: var(--color-muted)">ID: {{ $user->campusId() }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $user->is_admin ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'bg-black/6 dark:bg-white/10 text-slate-700 dark:text-slate-300' }}">
                                {{ $user->is_admin ? 'Admin' : ($user->counters->isNotEmpty() ? 'Counter Staff' : 'Student') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 rounded-xl p-3 border border-black/6 dark:border-white/8" style="background: var(--color-surface)">
                            <div>
                                <span class="block text-[10px] uppercase tracking-wider font-semibold" style="color: var(--color-muted)">Wallet Balance</span>
                                <span class="text-sm font-extrabold tabular-nums {{ $balanceCents > 0 ? 'text-emerald-600 dark:text-emerald-400' : '' }}" @if($balanceCents <= 0) style="color: var(--color-text)" @endif>{{ $balanceDollars }}</span>
                                <span class="block text-[10px] tabular-nums" style="color: var(--color-muted)">{{ $balanceKhr }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase tracking-wider font-semibold" style="color: var(--color-muted)">Activity</span>
                                <span class="text-sm font-bold tabular-nums" style="color: var(--color-text)">{{ $user->orders_count ?? 0 }} orders</span>
                                <span class="block text-[10px] tabular-nums" style="color: var(--color-muted)">{{ number_format((int) ($user->bite_points ?? 0)) }} Bite pts</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <span class="text-[11px]" style="color: var(--color-muted)">Joined {{ $user->created_at->format('M d, Y') }}</span>
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                    onclick="presetWalletModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', {{ $balanceCents }})"
                                    class="btn-ghost rounded-full text-xs py-1 px-3 text-emerald-700 dark:text-emerald-400 cursor-pointer">
                                    <span>Top-Up</span>
                                </button>
                                <a href="{{ route('admin.users.show', $user) }}" class="btn-ghost rounded-full text-xs py-1 px-3">
                                    <span>Ledger</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="cafe-table-footer cafe-pagination-sticky">
                {{ $users->links() }}
            </div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[11px]" style="background: rgba(var(--color-fg-rgb), 0.03); color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold">Member</th>
                            <th class="px-3.5 py-3 font-semibold">Contact &amp; Verification</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Role &amp; Access</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Campus Wallet</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Orders &amp; Points</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Joined</th>
                            <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5 dark:divide-white/5">
                        @foreach($users as $user)
                            @php
                                $balanceCents = (int) ($user->wallet?->balance ?? 0);
                                $balanceDollars = \App\Support\Money::format($balanceCents);
                                $balanceKhr = \App\Support\Money::formatKhr($balanceCents);
                                $avatarUrl = method_exists($user, 'avatarUrl') ? $user->avatarUrl() : null;
                                $colorPalette = ['bg-indigo-600', 'bg-blue-600', 'bg-emerald-600', 'bg-amber-600', 'bg-rose-600', 'bg-cyan-600'];
                                $avatarColor = $colorPalette[$user->id % count($colorPalette)];
                            @endphp
                            <tr class="hover:bg-black/[0.025] dark:hover:bg-white/[0.03] transition-colors">
                                <!-- Member -->
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if($avatarUrl)
                                            <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-white/70 dark:ring-white/15 shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-full {{ $avatarColor }} text-white flex items-center justify-center font-bold text-xs shadow-sm flex-shrink-0">
                                                {{ $user->initials() }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.users.show', $user) }}" class="font-bold text-xs block truncate max-w-[160px] hover:underline" style="color: var(--color-text)">
                                                {{ $user->name }}
                                            </a>
                                            <span class="text-[11px] font-mono whitespace-nowrap" style="color: var(--color-muted)">
                                                {{ $user->campusId() }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Contact & Verification -->
                                <td class="px-3.5 py-3.5">
                                    <span class="text-xs font-medium block truncate max-w-[205px]" style="color: var(--color-text)">{{ $user->email }}</span>
                                    <div class="mt-0.5 flex items-center gap-2 text-[11px]">
                                        @if($user->email_verified_at)
                                            <span class="status-badge status-tone-emerald">
                                                Verified
                                            </span>
                                        @else
                                            <span class="status-badge status-tone-amber">
                                                Unverified
                                            </span>
                                        @endif
                                        @if($user->phone)
                                            <span style="color: var(--color-muted)">&middot; {{ $user->phone }}</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Role & Permissions -->
                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if($user->is_admin)
                                            <span class="status-badge status-tone-indigo">
                                                Admin
                                            </span>
                                        @elseif($user->counters->isNotEmpty())
                                            <span class="status-badge status-tone-cyan">
                                                Counter Staff
                                            </span>
                                        @else
                                            <span class="status-badge status-tone-neutral">
                                                Student
                                            </span>
                                        @endif

                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('admin.users.toggle-admin', $user) }}" method="POST" class="inline"
                                                  @if($user->is_admin)
                                                      data-confirm-title="Revoke Administrator Access"
                                                      data-confirm-eyebrow="Permission Change"
                                                      data-confirm-tone="warning"
                                                      data-confirm-item-label="Account"
                                                      data-confirm-item="{{ $user->name }} ({{ $user->email }})"
                                                      data-confirm-message="This user will lose access to the Admin dashboard, financial reports, and system management tools."
                                                      data-confirm-impact="They will be downgraded to a standard student account immediately."
                                                      data-confirm-action="Revoke Admin"
                                                  @endif>
                                                @csrf
                                                <button type="submit"
                                                    class="px-2 py-0.5 rounded-md text-[10px] font-semibold border border-black/10 dark:border-white/12 hover:border-indigo-500/40 transition-colors cursor-pointer"
                                                    style="color: var(--color-muted)"
                                                    title="Change admin rights">
                                                    {{ $user->is_admin ? 'Demote' : 'Promote' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>

                                <!-- Wallet Balance -->
                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <strong class="text-xs font-extrabold tabular-nums block {{ $balanceCents > 0 ? 'text-emerald-600 dark:text-emerald-400' : '' }}" @if($balanceCents <= 0) style="color: var(--color-muted)" @endif>
                                        {{ $balanceDollars }}
                                    </strong>
                                    <span class="text-[11px] tabular-nums block" style="color: var(--color-muted)">
                                        {{ $balanceKhr }}
                                    </span>
                                </td>

                                <!-- Orders & Points -->
                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <span class="font-semibold tabular-nums block" style="color: var(--color-text)">
                                        {{ $user->orders_count ?? 0 }} {{ \Illuminate\Support\Str::plural('order', $user->orders_count ?? 0) }}
                                    </span>
                                    <span class="text-[11px] tabular-nums block" style="color: var(--color-muted)">
                                        {{ number_format((int) ($user->bite_points ?? 0)) }} Bite pts
                                    </span>
                                </td>

                                <!-- Joined Date -->
                                <td class="px-3.5 py-3.5 text-[11px] whitespace-nowrap" style="color: var(--color-muted)">
                                    {{ $user->created_at->format('M d, Y') }}
                                </td>

                                <!-- Actions -->
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                            onclick="presetWalletModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', {{ $balanceCents }})"
                                            class="btn-ghost rounded-full text-xs py-1 px-3 text-emerald-700 dark:text-emerald-400 cursor-pointer"
                                            title="Credit or debit student wallet">
                                            <span>Top-Up</span>
                                        </button>
                                        <a href="{{ route('admin.users.show', $user) }}" class="btn-ghost rounded-full text-xs py-1 px-3" title="View user details and transactions">
                                            <span>Ledger</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Sticky Docked Pagination -->
            <div class="cafe-table-footer cafe-pagination-sticky">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Wallet Adjustment Dialog -->
    <x-admin.dialog
        id="walletModal"
        eyebrow="Campus Wallet"
        title="Manual Wallet Adjustment"
        subtitle="Credit deposit or debit deduction for student campus card."
        max-width="max-w-lg"
        close-fn="closeWalletModal"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
        </x-slot:icon>

        <form id="walletAdjustForm" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="modalUserSelect" class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">
                    Target User Account
                </label>
                <div id="modalUserSelectorWrap">
                    <select id="modalUserSelect" onchange="updateFormAction(this.value)" class="glass-select w-full px-3.5 py-2.5 text-sm">
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div id="modalUserFixedDisplay" class="hidden admin-dialog-preview text-sm font-semibold" style="color: var(--color-text)">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="walletAdjustType" class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">
                        Adjustment Type
                    </label>
                    <select id="walletAdjustType" name="type" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                        <option value="credit">Credit (+) Deposit / Top-up</option>
                        <option value="debit">Debit (-) Deduction / Penalty</option>
                    </select>
                </div>

                <div>
                    <label for="walletAdjustAmount" class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">
                        Amount (in cents) <span class="text-rose-500">*</span>
                    </label>
                    <input id="walletAdjustAmount" type="number" name="amount" required min="1" step="1" placeholder="e.g. 500 for $5.00"
                        oninput="updateWalletPreview()"
                        class="glass-input w-full px-3.5 py-2.5 text-sm tabular-nums">
                    <span id="walletAmountPreview" class="text-[11px] mt-1 block font-medium text-emerald-600 dark:text-emerald-400">
                        Example: 2500 = $25.00 USD
                    </span>
                </div>
            </div>

            <!-- Quick Preset Amounts -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-semibold mr-1" style="color: var(--color-muted)">Quick Presets:</span>
                @foreach ([200 => '$2.00', 500 => '$5.00', 1000 => '$10.00', 2500 => '$25.00', 5000 => '$50.00'] as $cents => $label)
                    <button type="button" onclick="setWalletPreset({{ $cents }})"
                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold border border-black/10 dark:border-white/12 hover:border-emerald-500/50 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors cursor-pointer"
                        style="color: var(--color-text)">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div>
                <label for="walletAdjustDescription" class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">
                    Source / Description <span class="text-rose-500">*</span>
                </label>
                <input id="walletAdjustDescription" type="text" name="description" required placeholder="e.g. Cash Top-up at Canteen, Bakong QR Deposit"
                    class="glass-input w-full px-3.5 py-2.5 text-sm">
            </div>

            <div class="admin-dialog-footer">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px]" style="color: var(--color-muted)">
                    <kbd class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/10 font-mono text-[10px]">Esc</kbd>
                    <span>to close</span>
                </span>
                <div class="flex items-center gap-2.5 ml-auto">
                    <button type="button" onclick="closeWalletModal()" class="btn-ghost text-xs rounded-full px-4 py-2 cursor-pointer">
                        <span>Cancel</span>
                    </button>
                    <button type="submit" class="btn-cafe text-xs rounded-full px-5 py-2 cursor-pointer">
                        <span>Process Adjustment</span>
                    </button>
                </div>
            </div>
        </form>
    </x-admin.dialog>

    <script>
        function updateFormAction(userId) {
            const form = document.getElementById('walletAdjustForm');
            form.action = `{{ url('admin/users') }}/${userId}/adjust-wallet`;
        }

        function updateWalletPreview() {
            const input = document.getElementById('walletAdjustAmount');
            const preview = document.getElementById('walletAmountPreview');
            if (!input || !preview) return;
            const cents = parseInt(input.value, 10);
            if (!Number.isFinite(cents) || cents <= 0) {
                preview.textContent = 'Example: 2500 = $25.00 USD';
                return;
            }
            const usd = (cents / 100).toFixed(2);
            const khr = Math.round((cents / 100) * 4100).toLocaleString();
            preview.textContent = `Preview: $${usd} USD (${khr} KHR)`;
        }

        function setWalletPreset(cents) {
            const input = document.getElementById('walletAdjustAmount');
            if (!input) return;
            input.value = String(cents);
            updateWalletPreview();
            input.focus();
        }

        function openWalletModal() {
            document.getElementById('modalUserSelectorWrap').classList.remove('hidden');
            document.getElementById('modalUserFixedDisplay').classList.add('hidden');
            const select = document.getElementById('modalUserSelect');
            if (select && select.value) {
                updateFormAction(select.value);
            }
            updateWalletPreview();
            openAdminDialog('walletModal');
        }

        function presetWalletModal(userId, name, email, balanceCents = 0) {
            document.getElementById('modalUserSelectorWrap').classList.add('hidden');
            const fixedDisplay = document.getElementById('modalUserFixedDisplay');
            const currentUsd = (Number(balanceCents || 0) / 100).toFixed(2);
            fixedDisplay.textContent = `${name} (${email}) — Current: $${currentUsd}`;
            fixedDisplay.classList.remove('hidden');
            updateFormAction(userId);
            updateWalletPreview();
            openAdminDialog('walletModal');
        }

        function closeWalletModal() {
            closeAdminDialog('walletModal');
        }
    </script>
</x-admin.layouts.app>
