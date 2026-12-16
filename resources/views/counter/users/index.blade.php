<x-counter.layouts.app :title="__('Staff Management')" :counter="$counter">
    @php
        $userSearch = request('search', '');
        $userRole = request('role', '');
        $userSort = request('sort', 'latest');
        $userView = request('view', 'table') === 'cards' ? 'cards' : 'table';
        $userQuery = request()->query();
        unset($userQuery['page']);

        $totalTeam = max(0, (int) ($staffStats['total'] ?? $users->total()));
        $adminsCount = (int) ($staffStats['admins'] ?? 0);
        $staffCount = (int) ($staffStats['staff'] ?? 0);
        $availCount = (int) ($staffStats['available_to_add'] ?? $availableUsers->count());

        $adminSharePct = $totalTeam > 0 ? round(($adminsCount / $totalTeam) * 100) : 0;
        $staffSharePct = $totalTeam > 0 ? max(0, 100 - $adminSharePct) : 0;
        $ringC = 2 * M_PI * 25;
        $adminRingOffset = round($ringC * (1 - ($adminSharePct / 100)), 2);

        $userChips = [];
        if (filled($userSearch)) {
            $userChips[] = [
                'label' => 'Search',
                'value' => '"' . $userSearch . '"',
                'remove_url' => route('counter.users.index', array_merge([$counter], array_diff_key($userQuery, ['search' => '']))),
            ];
        }
        if (filled($userRole)) {
            $userChips[] = [
                'label' => 'Role',
                'value' => $userRole === 'admin' ? 'Counter Admins' : 'Kitchen Staff',
                'remove_url' => route('counter.users.index', array_merge([$counter], array_diff_key($userQuery, ['role' => '']))),
            ];
        }
        if ($userSort !== '' && $userSort !== 'latest') {
            $userChips[] = [
                'label' => 'Sort',
                'value' => $userSort === 'name' ? 'Name (A-Z)' : $userSort,
                'remove_url' => route('counter.users.index', array_merge([$counter], array_diff_key($userQuery, ['sort' => '']))),
            ];
        }
    @endphp

    <!-- Page Header (Matching Admin Users) -->
    <x-admin.page-header
        eyebrow="STATION ACCESS REGISTRY"
        title="Staff Management"
        :description="'Assign counter managers, kitchen roles, and station permissions for ' . $counter->name . '.'"
        tone="cyan"
        :scope="number_format($totalTeam) . ' Team ' . \Illuminate\Support\Str::plural('Member', $totalTeam)"
    >
        <x-slot:actions>
            @if($availableUsers->isNotEmpty())
                <button type="button" onclick="openAdminDialog('addCounterStaffDialog')" class="btn-cafe rounded-full cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    <span>Add Staff Member</span>
                </button>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Staff KPI Strip -->
    <div class="kpi-grid mb-6">
        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Station Team</span>
                        <span class="kpi-caption">Authorized members at {{ $counter->name }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($totalTeam) }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">Active Roster</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    @if($totalTeam > 0)
                        <span class="kpi-meter-seg" style="width: {{ $adminSharePct }}%; background: var(--color-indigo);"></span>
                        <span class="kpi-meter-seg" style="width: {{ $staffSharePct }}%; background: var(--color-cyan);"></span>
                    @else
                        <span class="kpi-meter-seg" style="width: 100%; background: rgba(var(--color-fg-rgb), 0.1);"></span>
                    @endif
                </div>
                <div class="kpi-sub">
                    <span>{{ $adminsCount }} Admin(s) &middot; {{ $staffCount }} Staff</span>
                </div>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Counter Admins</span>
                        <span class="kpi-caption">Can edit settings &amp; staff</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value">{{ number_format($adminsCount) }}</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="counterAdminGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#06B6D4"/>
                                    <stop offset="100%" stop-color="#4F46E5"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#counterAdminGrad)" stroke-dasharray="{{ round($ringC, 2) }}" stroke-dashoffset="{{ $adminRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ $adminSharePct }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">Full Station Access</span>
                <span>{{ $totalTeam }} total</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Kitchen Staff</span>
                        <span class="kpi-caption">Queue &amp; order operators</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($staffCount) }}</div>
                    <span class="kpi-pill-chip kpi-chip-emerald">Prep Line</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>Queue, orders &amp; stock control</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Available to Assign</span>
                        <span class="kpi-caption">Unassigned campus accounts</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($availCount) }}</div>
                    <span class="kpi-pill-chip kpi-chip-amber">Ready to Add</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>Click Add Staff Member to invite</span>
            </div>
        </div>
    </div>

    <!-- Frosted SaaS Filter & Search Hub -->
    <div class="saas-filter-hub mb-6">
        <form method="GET" action="{{ route('counter.users.index', $counter) }}">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="saas-search-wrap">
                        <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ $userSearch }}"
                            placeholder="Search team member name or email..."
                            class="saas-search-input"
                        >
                        @if(filled($userSearch))
                            <a href="{{ route('counter.users.index', array_merge([$counter], array_diff_key($userQuery, ['search' => '']))) }}" class="saas-search-clear" title="Clear search" aria-label="Clear search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>

                    <div class="saas-select-wrap">
                        <select name="role" aria-label="Filter team by role" onchange="this.form.submit()" class="saas-select">
                            <option value="">All Roles ({{ $totalTeam }})</option>
                            <option value="admin" @selected($userRole === 'admin')>Counter Admins ({{ $adminsCount }})</option>
                            <option value="staff" @selected($userRole === 'staff')>Kitchen Staff ({{ $staffCount }})</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="sort" aria-label="Sort team" onchange="this.form.submit()" class="saas-select">
                            <option value="latest" @selected($userSort === 'latest' || $userSort === '')>Sort: Recently Added</option>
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
                        <a href="{{ route('counter.users.index', array_merge([$counter], $userQuery, ['view' => 'table'])) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $userView === 'table' ? 'bg-white dark:bg-white/15 shadow-xs text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <span>Table</span>
                        </a>
                        <a href="{{ route('counter.users.index', array_merge([$counter], $userQuery, ['view' => 'cards'])) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $userView === 'cards' ? 'bg-white dark:bg-white/15 shadow-xs text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Cards</span>
                        </a>
                    </div>

                    <a href="{{ route('counter.users.index', $counter) }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                </div>
            </div>

            <!-- Quick Role Presets -->
            <div class="saas-presets-row">
                @php
                    $userBase = array_filter([
                        'search' => $userSearch,
                        'sort' => $userSort !== 'latest' ? $userSort : null,
                        'view' => $userView === 'cards' ? 'cards' : null,
                    ]);
                @endphp
                <a href="{{ route('counter.users.index', array_merge([$counter], $userBase)) }}" class="saas-preset-pill {{ $userRole === '' ? 'is-active' : '' }}">
                    All Team ({{ $totalTeam }})
                </a>
                <a href="{{ route('counter.users.index', array_merge([$counter], $userBase, ['role' => 'admin'])) }}" class="saas-preset-pill {{ $userRole === 'admin' ? 'is-active' : '' }}">
                    Counter Admins ({{ $adminsCount }})
                </a>
                <a href="{{ route('counter.users.index', array_merge([$counter], $userBase, ['role' => 'staff'])) }}" class="saas-preset-pill {{ $userRole === 'staff' ? 'is-active' : '' }}">
                    Kitchen Staff ({{ $staffCount }})
                </a>
            </div>

            <x-admin.active-filter-chips
                :chips="$userChips"
                :reset-url="route('counter.users.index', $counter)"
                :total="$users->total()"
                noun="member"
            />
        </form>
    </div>

    <!-- Staff Roster Card -->
    <div class="cafe-card overflow-hidden">
        @if($users->isEmpty())
            <div class="p-12 text-center">
                <svg class="mx-auto h-12 w-12 text-slate-400 dark:text-zinc-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <p class="text-base font-semibold" style="color: var(--color-text)">No staff assigned</p>
                <p class="text-xs mt-1" style="color: var(--color-muted)">
                    {{ count($userChips) > 0 ? 'No team members match the active filters.' : 'No staff members have been assigned to this counter yet.' }}
                </p>
                @if(count($userChips) > 0)
                    <a href="{{ route('counter.users.index', $counter) }}" class="btn-ghost text-xs rounded-full inline-flex mt-4">Reset Active Filters</a>
                @elseif($availableUsers->isNotEmpty())
                    <button type="button" onclick="openAdminDialog('addCounterStaffDialog')" class="btn-cafe text-xs rounded-full inline-flex mt-4 cursor-pointer">Add First Staff Member</button>
                @endif
            </div>
        @elseif($userView === 'cards')
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($users as $user)
                    @php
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
                                    @if(method_exists($user, 'campusId'))
                                        <p class="text-[10px] font-mono mt-0.5" style="color: var(--color-muted)">ID: {{ $user->campusId() }}</p>
                                    @endif
                                </div>
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $user->pivot->role === 'admin' ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300' }}">
                                {{ ucfirst($user->pivot->role) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-black/5 dark:border-white/5">
                            <form method="POST" action="{{ route('counter.users.update-role', [$counter, $user]) }}" class="inline">
                                @csrf
                                @method('PUT')
                                <div class="saas-select-wrap">
                                    <select name="role" onchange="this.form.submit()" aria-label="Change role for {{ $user->name }}" class="saas-select text-xs py-1">
                                        <option value="admin" @selected($user->pivot->role === 'admin')>Counter Admin</option>
                                        <option value="staff" @selected($user->pivot->role === 'staff')>Kitchen Staff</option>
                                    </select>
                                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('counter.users.destroy', [$counter, $user]) }}" class="inline"
                                  data-confirm-title="Remove Counter Staff"
                                  data-confirm-eyebrow="Access Removal"
                                  data-confirm-tone="warning"
                                  data-confirm-item-label="Staff Member"
                                  data-confirm-item="{{ $user->name }} ({{ $user->email }})"
                                  data-confirm-message="This removes the staff member from {{ $counter->name }} so they can no longer manage its kitchen queue or menu."
                                  data-confirm-impact="Their CampusBite account remains active, and you can re-assign them anytime."
                                  data-confirm-action="Remove Staff">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Remove user from counter" aria-label="Remove {{ $user->name }}" class="cafe-icon-btn cafe-icon-btn--delete">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span class="sr-only">Remove</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="cafe-table-footer cafe-pagination-sticky">
                {{ $users->links() }}
            </div>
        @else
            <div class="px-5 py-3.5 border-b border-black/8 dark:border-white/10 flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl border bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">Assigned Counter Team</h3>
                        <p class="text-xs truncate" style="color: var(--color-muted)">Team members authorized to operate {{ $counter->name }}</p>
                    </div>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/8 tabular-nums" style="color: var(--color-muted)">
                    {{ $users->total() }} {{ \Illuminate\Support\Str::plural('member', $users->total()) }}
                </span>
            </div>

            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[11px]" style="background: rgba(var(--color-fg-rgb), 0.03); color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold">Member</th>
                            <th class="px-3.5 py-3 font-semibold">Contact &amp; Verification</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Counter Role</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Assigned Date</th>
                            <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5 dark:divide-white/5">
                        @foreach($users as $user)
                            @php
                                $avatarUrl = method_exists($user, 'avatarUrl') ? $user->avatarUrl() : null;
                                $colorPalette = ['bg-indigo-600', 'bg-blue-600', 'bg-emerald-600', 'bg-amber-600', 'bg-rose-600', 'bg-cyan-600'];
                                $avatarColor = $colorPalette[$user->id % count($colorPalette)];
                            @endphp
                            <tr class="hover:bg-black/[0.025] dark:hover:bg-white/[0.03] transition-colors">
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
                                            <strong class="font-bold text-xs block truncate max-w-[180px]" style="color: var(--color-text)">{{ $user->name }}</strong>
                                            @if(method_exists($user, 'campusId'))
                                                <span class="text-[11px] font-mono whitespace-nowrap" style="color: var(--color-muted)">{{ $user->campusId() }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3.5 py-3.5">
                                    <span class="text-xs font-medium block truncate max-w-[220px]" style="color: var(--color-text)">{{ $user->email }}</span>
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
                                    </div>
                                </td>

                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <form method="POST" action="{{ route('counter.users.update-role', [$counter, $user]) }}" class="inline">
                                        @csrf
                                        @method('PUT')
                                        <div class="saas-select-wrap">
                                            <select name="role" onchange="this.form.submit()" aria-label="Counter role for {{ $user->name }}" class="saas-select text-xs py-1">
                                                <option value="admin" @selected($user->pivot->role === 'admin')>Counter Admin</option>
                                                <option value="staff" @selected($user->pivot->role === 'staff')>Kitchen Staff</option>
                                            </select>
                                            <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </form>
                                </td>

                                <td class="px-3.5 py-3.5 text-[11px] whitespace-nowrap" style="color: var(--color-muted)">
                                    {{ $user->pivot->created_at?->format('M d, Y') ?? '-' }}
                                </td>

                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('counter.users.destroy', [$counter, $user]) }}" class="inline"
                                          data-confirm-title="Remove Counter Staff"
                                          data-confirm-eyebrow="Access Removal"
                                          data-confirm-tone="warning"
                                          data-confirm-item-label="Staff Member"
                                          data-confirm-item="{{ $user->name }} ({{ $user->email }})"
                                          data-confirm-message="This removes the staff member from {{ $counter->name }} so they can no longer manage its kitchen queue or menu."
                                          data-confirm-impact="Their CampusBite user account will remain active, and you can re-assign them anytime."
                                          data-confirm-action="Remove Staff">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Remove user from counter" aria-label="Remove {{ $user->name }}" class="cafe-icon-btn cafe-icon-btn--delete">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span class="sr-only">Remove</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="cafe-table-footer cafe-pagination-sticky">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Assign Counter Staff Dialog (Matching Admin Dialog) -->
    @if($availableUsers->isNotEmpty())
        <x-admin.dialog
            id="addCounterStaffDialog"
            eyebrow="Station Assignment"
            title="Add Staff Member"
            :subtitle="'Grant counter portal access for ' . $counter->name"
            max-width="max-w-lg"
            :open="$errors->hasAny(['user_id', 'role'])"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </x-slot:icon>

            <form method="POST" action="{{ route('counter.users.store', $counter) }}" class="space-y-4">
                @csrf

                <div>
                    <label for="counter_add_user_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Campus Account *
                    </label>
                    <select id="counter_add_user_id" name="user_id" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                        <option value="">Select a user account...</option>
                        @foreach($availableUsers as $candidate)
                            <option value="{{ $candidate->id }}" @selected((string) old('user_id') === (string) $candidate->id)>
                                {{ $candidate->name }} ({{ $candidate->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="counter_add_role" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Station Role *
                    </label>
                    <select id="counter_add_role" name="role" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                        <option value="staff" @selected(old('role', 'staff') === 'staff')>Kitchen Staff (Orders &amp; Menu Stock)</option>
                        <option value="admin" @selected(old('role') === 'admin')>Counter Admin (Full Station &amp; Team Access)</option>
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="admin-dialog-footer">
                    <button type="button" onclick="closeAdminDialog('addCounterStaffDialog')" class="btn-ghost text-xs rounded-full px-4 py-2">Cancel</button>
                    <button type="submit" class="btn-cafe text-xs rounded-full px-5 py-2">Assign to Station</button>
                </div>
            </form>
        </x-admin.dialog>
    @endif
</x-counter.layouts.app>
