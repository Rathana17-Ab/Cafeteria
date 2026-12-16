@use('App\Enums\OrderStatus')
<x-counter.layouts.app :title="__('Dashboard')" :counter="$counter">
    @php
        $menuTotal = max(0, (int) ($stats['total_menu_items'] ?? 0));
        $menuAvail = (int) ($stats['available_items'] ?? 0);
        $menuPct = $menuTotal > 0 ? (int) round(($menuAvail / $menuTotal) * 100) : 0;
        $inFlight = (int) ($stats['pending_orders'] ?? 0) + (int) ($stats['preparing_orders'] ?? 0) + (int) ($stats['ready_orders'] ?? 0);
        $pShare = $inFlight > 0 ? round((($stats['pending_orders'] ?? 0) / $inFlight) * 100) : 0;
        $cShare = $inFlight > 0 ? round((($stats['preparing_orders'] ?? 0) / $inFlight) * 100) : 0;
        $rShare = $inFlight > 0 ? max(0, 100 - $pShare - $cShare) : 0;
        $cRingC = 2 * M_PI * 25;
        $cRingOffset = round($cRingC * (1 - ($menuPct / 100)), 2);

        $dailyRevSeries = $dailyRevenue ?? collect();
        $weekRevCents = (int) ($dailyRevenueTotal ?? 0);
        $maxDayRev = max(1, (int) $dailyRevSeries->max('revenue'));
        $maxDayOrders = max(1, (int) $dailyRevSeries->max('orders'));
        $todayRevCents = (int) ($stats['today_revenue'] ?? 0);
        $canManageStall = auth()->user()?->isCounterAdmin($counter);
    @endphp

    <style>
        .ops-command-hub {
            position: sticky;
            top: calc(var(--header-height, 64px) + 18px);
            z-index: 25;
            background: var(--color-surface);
            backdrop-filter: blur(var(--glass-blur)) saturate(165%);
            -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(165%);
            border: 1px solid var(--color-border);
            border-radius: 20px;
            box-shadow: var(--glass-shadow);
            padding: 0.9rem 1.15rem;
            margin-bottom: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .cmd-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .cmd-tabs {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        .cmd-tab-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.44rem 0.9rem;
            border-radius: 12px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--color-muted);
            background: rgba(var(--color-fg-rgb), 0.055);
            border: 1px solid var(--color-border);
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            white-space: nowrap;
        }
        .cmd-tab-pill:hover {
            color: var(--color-text);
            background: rgba(var(--color-fg-rgb), 0.09);
        }
        .cmd-tab-pill.active {
            background: rgba(79, 70, 229, 0.12);
            border-color: rgba(79, 70, 229, 0.34);
            color: var(--color-indigo);
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.12);
        }
        .dark .cmd-tab-pill.active {
            background: rgba(56, 189, 248, 0.18);
            border-color: rgba(56, 189, 248, 0.48);
            color: #E0F2FE;
            box-shadow: 0 4px 16px rgba(14, 165, 233, 0.18);
        }
        .cmd-tab-badge {
            padding: 0.08rem 0.44rem;
            border-radius: 9999px;
            font-size: 0.68rem;
            font-weight: 700;
            background: rgba(79, 70, 229, 0.14);
            color: var(--color-indigo);
            font-variant-numeric: tabular-nums;
        }
        .dark .cmd-tab-badge {
            background: rgba(56, 189, 248, 0.22);
            color: #BAE6FD;
        }
        .cmd-tab-kiosk {
            background: rgba(16, 185, 129, 0.12);
            border-color: rgba(16, 185, 129, 0.3);
            color: #047857;
        }
        .dark .cmd-tab-kiosk {
            background: rgba(16, 185, 129, 0.18);
            border-color: rgba(16, 185, 129, 0.38);
            color: #6EE7B7;
        }
        .currency-switch {
            display: inline-flex;
            background: rgba(var(--color-fg-rgb), 0.055);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 3px;
            font-size: 0.74rem;
            font-weight: 600;
        }
        .currency-btn {
            background: transparent;
            border: none;
            color: var(--color-muted);
            padding: 0.32rem 0.68rem;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .currency-btn:hover { color: var(--color-text); }
        .currency-btn.active {
            background: var(--glass-active-pill-bg);
            color: var(--glass-active-pill-fg);
            box-shadow: var(--glass-active-pill-shadow);
        }
        .analytics-view {
            display: none;
            grid-template-columns: 1.6fr 1fr;
            gap: 1.25rem;
        }
        @media (max-width: 960px) {
            .analytics-view { grid-template-columns: 1fr; }
        }
        .kpi-sparkline {
            display: flex;
            align-items: flex-end;
            gap: 5px;
            height: 36px;
            min-width: 76px;
            padding-top: 4px;
        }
        .kpi-spark-bar {
            flex: 1;
            min-width: 6px;
            border-radius: 9999px;
            background: rgba(16, 185, 129, 0.22);
            transition: transform 0.2s ease, background 0.2s ease;
        }
        .dark .kpi-spark-bar {
            background: rgba(52, 211, 153, 0.22);
        }
        .kpi-spark-bar.is-peak {
            background: linear-gradient(180deg, #10B981 0%, #06B6D4 100%);
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.35);
        }
        .kpi-card:hover .kpi-spark-bar.is-peak {
            transform: scaleY(1.06);
            transform-origin: bottom;
        }
    </style>

    <!-- Page Header (Matching Admin Crystal Header Strip) -->
    <x-admin.page-header
        eyebrow="STATION OPERATIONS"
        :title="$counter->name"
        description="Monitor live kitchen queue telemetry, station stock, and daily sales overview."
        tone="cyan"
        :pulse="true"
        :scope="$counter->location ?: 'Station Hub'"
    >
        <x-slot:actions>
            <a href="{{ route('counter.cash-sessions.index', $counter) }}" class="btn-ghost rounded-full text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>{{ isset($openCashierSession) && $openCashierSession ? 'Drawer Open (' . $openCashierSession->formatted_expected_cash . ')' : 'Open Cash Shift' }}</span>
            </a>
            <a href="{{ route('counter.menu-items.create', $counter) }}" class="btn-cafe rounded-full text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Menu Item</span>
            </a>
            @if($canManageStall)
                <button type="button" onclick="openAdminDialog('stallSettingsDialog')" class="btn-ghost rounded-full text-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Stall Settings</span>
                </button>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Top KPI Showcase Row (Exact Clone of Admin Dashboard 4-Card KPI Strip) -->
    <div class="kpi-grid mb-6">
        <!-- 1. Today's Revenue with 7-day Sparkline -->
        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Today's Revenue</span>
                        <span class="kpi-caption">Lifetime: <span id="kpiTotalRevenue">{{ \App\Support\Money::format($stats['total_revenue']) }}</span></span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div>
                        <div class="kpi-value" id="kpiTodayRevenue" data-cents="{{ $todayRevCents }}">{{ \App\Support\Money::format($todayRevCents) }}</div>
                    </div>
                    <div class="kpi-sparkline" aria-hidden="true">
                        @foreach($dailyRevSeries as $dayRow)
                            @php
                                $dRev = (int) ($dayRow['revenue'] ?? 0);
                                $barPct = $dRev > 0 ? max(22, (int) round(($dRev / $maxDayRev) * 100)) : 16;
                                $isPeakDay = $loop->last || ($dRev > 0 && $dRev >= $maxDayRev);
                            @endphp
                            <span class="kpi-spark-bar {{ $isPeakDay ? 'is-peak' : '' }}" style="height: {{ $barPct }}%;"></span>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">7d {{ \App\Support\Money::format($weekRevCents) }}</span>
                <span class="tabular-nums" id="kpiTodayRevenueKhr">{{ \App\Support\Money::formatKhr($todayRevCents) }}</span>
            </div>
        </div>

        <!-- 2. Active Kitchen Queue -->
        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Active Kitchen Queue</span>
                        <span class="kpi-caption"><span id="kpiTotalOrders">{{ number_format($stats['total_orders']) }}</span> lifetime orders</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value" id="kpiInFlight">{{ $inFlight }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">Live Pipeline</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" id="kpiMeterTrack" aria-hidden="true">
                    @if($inFlight > 0)
                        <span class="kpi-meter-seg" style="width: {{ $pShare }}%; background: var(--color-amber);"></span>
                        <span class="kpi-meter-seg" style="width: {{ $cShare }}%; background: var(--color-indigo);"></span>
                        <span class="kpi-meter-seg" style="width: {{ $rShare }}%; background: var(--color-emerald);"></span>
                    @else
                        <span class="kpi-meter-seg" style="width: 100%; background: rgba(var(--color-fg-rgb), 0.1);"></span>
                    @endif
                </div>
                <div class="kpi-sub">
                    <span id="kpiPipelineBreakdown">{{ $stats['pending_orders'] }} Pending &middot; {{ $stats['preparing_orders'] }} Prep &middot; {{ $stats['ready_orders'] }} Ready</span>
                </div>
            </div>
        </div>

        <!-- 3. Menu Readiness Gauge -->
        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Menu Readiness</span>
                        <span class="kpi-caption">{{ $menuAvail }} of {{ $menuTotal }} dishes live</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value">{{ $menuPct }}%</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="counterMenuGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#06B6D4"/>
                                    <stop offset="100%" stop-color="#10B981"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#counterMenuGrad)" stroke-dasharray="{{ round($cRingC, 2) }}" stroke-dashoffset="{{ $cRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ $menuPct }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">Stock Live</span>
                <span>{{ $menuTotal - $menuAvail }} sold out</span>
            </div>
        </div>

        <!-- 4. Ready for Pickup -->
        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Ready for Pickup</span>
                        <span class="kpi-caption">{{ $fulfilmentRate ?? 0 }}% fulfillment rate</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value" id="kpiReadyOrders">{{ $stats['ready_orders'] }}</div>
                    <span class="kpi-pill-chip kpi-chip-amber" id="kpiCookingCount">{{ $stats['preparing_orders'] }} Cooking</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span id="kpiAwaitingCount">{{ $stats['pending_orders'] }} awaiting acceptance</span>
            </div>
        </div>
    </div>

    <!-- Frosted Glass Command & Station Mode Hub (Matching Admin Dashboard ops-command-hub) -->
    <section class="ops-command-hub" role="region" aria-label="Station command hub">
        <div class="cmd-top-row">
            <div class="cmd-tabs" role="tablist">
                <button type="button" role="tab" class="cmd-tab-pill active" id="tabLiveBtn" onclick="switchCounterView('live')">
                    <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/></svg>
                    <span>Live Queue</span>
                    <span class="cmd-tab-badge" id="liveCountBadge">{{ $inFlight }}</span>
                </button>

                <button type="button" role="tab" class="cmd-tab-pill" id="tabAnalyticsBtn" onclick="switchCounterView('analytics')">
                    <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Sales &amp; Reports</span>
                </button>

                <a href="{{ route('orders.pickup-board', ['counter' => $counter->id]) }}" target="_blank" rel="noopener" class="cmd-tab-pill cmd-tab-kiosk">
                    <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Pickup Board</span>
                </a>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--color-muted)">Station Mode</span>
                    @if($canManageStall)
                        <div class="inline-flex items-center p-0.5 rounded-full border border-black/10 dark:border-white/10 gap-0.5" style="background: var(--color-surface-sunken)" role="group" aria-label="Station operating status">
                            @foreach (['active' => ['Active', 'bg-emerald-600 text-white shadow-sm'], 'maintenance' => ['Paused', 'bg-amber-500 text-white shadow-sm'], 'inactive' => ['Closed', 'bg-rose-600 text-white shadow-sm']] as $stKey => [$stLabel, $stActiveClass])
                                <form method="POST" action="{{ route('counter.status.update', $counter) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $stKey }}">
                                    <button type="submit"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold transition-all cursor-pointer {{ $counter->status === $stKey ? $stActiveClass : 'hover:bg-black/5 dark:hover:bg-white/10' }}"
                                        @if($counter->status !== $stKey) style="color: var(--color-muted)" @endif>
                                        {{ $stLabel }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                            {{ $counter->status }}
                        </span>
                    @endif
                </div>

                <div class="currency-switch" aria-label="Display currency">
                    <button type="button" class="currency-btn active" id="currUSD" onclick="setCounterCurrency('USD')">$ USD</button>
                    <button type="button" class="currency-btn" id="currKHR" onclick="setCounterCurrency('KHR')">&#x17DB; Riel</button>
                </div>
            </div>
        </div>
    </section>

    <!-- VIEW 1: Live Queue & Station Operations -->
    <div id="liveView">
        <!-- Live Queue Card -->
        <div class="cafe-card overflow-hidden mb-6">
            <div class="px-5 py-3.5 border-b border-black/8 dark:border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl border bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">Live Kitchen Queue</h3>
                        <p class="text-xs truncate" style="color: var(--color-muted)">Auto-refreshing ticket pipeline for {{ $counter->name }}</p>
                    </div>
                </div>
                <a href="{{ route('counter.orders.index', $counter) }}" class="btn-ghost rounded-full py-1 px-3 text-xs shrink-0">Full Ledger &rarr;</a>
            </div>
            <div class="p-4">
                <livewire:counter.order-queue :counter="$counter" />
            </div>
        </div>

        <!-- 12-Column Operations Grid: Recent Orders (7 cols) + Quick Stock Control (5 cols) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
            <!-- Recent Orders -->
            <div class="lg:col-span-7 cafe-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-black/8 dark:border-white/10 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl border bg-cyan-500/12 border-cyan-500/20 text-cyan-600 dark:text-cyan-300 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">Recent Orders</h3>
                            <p class="text-xs truncate" style="color: var(--color-muted)">Latest completed and in-flight tickets</p>
                        </div>
                    </div>
                    <a href="{{ route('counter.orders.index', $counter) }}" class="btn-ghost rounded-full py-1 px-3 text-xs shrink-0">View All</a>
                </div>
                <div class="divide-y divide-black/6 dark:divide-white/8" id="counterRecentOrdersList">
                    @include('counter.partials.recent-orders', ['counter' => $counter, 'recentOrders' => $recentOrders])
                </div>
            </div>

            <!-- Quick Stock Control -->
            <div class="lg:col-span-5 cafe-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-black/8 dark:border-white/10 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl border bg-emerald-500/12 border-emerald-500/20 text-emerald-600 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">Quick Stock Control</h3>
                            <p class="text-xs truncate" style="color: var(--color-muted)">Toggle sold-out dishes immediately</p>
                        </div>
                    </div>
                    <a href="{{ route('counter.menu-items.index', $counter) }}" class="btn-ghost rounded-full py-1 px-3 text-xs shrink-0">All Menu</a>
                </div>
                <div class="divide-y divide-black/6 dark:divide-white/8">
                    @forelse($lowStockItems as $dish)
                        <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                            <div class="min-w-0">
                                <p class="text-xs font-bold truncate" style="color: var(--color-text)">{{ $dish->name }}</p>
                                <p class="text-[11px] truncate mt-0.5 tabular-nums" style="color: var(--color-muted)">
                                    {{ $dish->category?->name ?? 'Dish' }} &middot; {{ \App\Support\Money::format($dish->price) }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('counter.menu-items.toggle', [$counter, $dish]) }}" class="shrink-0">
                                @csrf
                                <div class="status-select-wrap">
                                    <select
                                        onchange="if (this.value !== '{{ $dish->is_available ? '1' : '0' }}') this.form.submit()"
                                        aria-label="Stock status for {{ $dish->name }}"
                                        class="status-select {{ $dish->is_available ? 'status-tone-emerald' : 'status-tone-rose' }}"
                                    >
                                        <option value="1" data-tone="emerald" @selected($dish->is_available)>In Stock</option>
                                        <option value="0" data-tone="rose" @selected(!$dish->is_available)>Sold Out</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No menu items yet</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- VIEW 2: Counter Sales & Reports Analytics (Matching Admin Dashboard Analytics View) -->
    <div id="analyticsView" class="analytics-view mb-6">
        <div class="cafe-card p-5">
            <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-black/8 dark:border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl border bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">7-Day Station Revenue &amp; Throughput</h3>
                        <p class="text-xs" style="color: var(--color-muted)">Completed orders and daily revenue trend at {{ $counter->name }}</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25 shrink-0">
                    7d {{ \App\Support\Money::format($weekRevCents) }}
                </span>
            </div>

            <div class="grid grid-cols-7 gap-3 items-end h-52 pt-4">
                @foreach($dailyRevSeries as $dayRow)
                    @php
                        $dRev = (int) ($dayRow['revenue'] ?? 0);
                        $barH = $dRev > 0 ? max(16, (int) round(($dRev / $maxDayRev) * 100)) : 8;
                        $isToday = $loop->last;
                    @endphp
                    <div class="flex flex-col items-center justify-end h-full gap-2">
                        <span class="text-[10px] font-bold tabular-nums" style="color: var(--color-text)">
                            {{ $dRev > 0 ? \App\Support\Money::format($dRev) : '$0' }}
                        </span>
                        <div class="w-full max-w-[38px] rounded-xl transition-all {{ $isToday ? 'ring-2 ring-indigo-500/35' : '' }}"
                             style="height: {{ $barH }}%; background: linear-gradient(180deg, #06b6d4 0%, #4f46e5 100%); opacity: {{ $dRev > 0 ? '0.92' : '0.25' }};"
                             title="{{ $dayRow['day_num'] }}: {{ \App\Support\Money::format($dRev) }} ({{ $dayRow['orders'] }} orders)">
                        </div>
                        <div class="text-center leading-tight">
                            <span class="block text-[11px] font-semibold" style="color: var(--color-text)">{{ $dayRow['label'] }}</span>
                            <span class="block text-[10px]" style="color: var(--color-muted)">{{ $dayRow['orders'] }} ord</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="cafe-card p-5">
            <div class="flex items-center justify-between gap-3 pb-4 mb-3 border-b border-black/8 dark:border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl border bg-amber-500/12 border-amber-500/20 text-amber-600 dark:text-amber-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">Top Selling Dishes</h3>
                        <p class="text-xs" style="color: var(--color-muted)">Most ordered items at {{ $counter->name }}</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 shrink-0" style="color: var(--color-muted)">Live Ranking</span>
            </div>

            @if(($topDishes ?? collect())->isEmpty())
                <div class="py-10 text-center text-xs" style="color: var(--color-muted)">No completed sales data recorded yet.</div>
            @else
                <div class="cafe-table-scroll cafe-scroll">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10px]" style="color: var(--color-muted)">
                                <th class="py-2 pr-2 font-semibold">Dish</th>
                                <th class="py-2 px-2 font-semibold">Qty</th>
                                <th class="py-2 pl-2 text-right font-semibold">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5 dark:divide-white/5">
                            @foreach($topDishes as $topRow)
                                <tr>
                                    <td class="py-2.5 pr-2">
                                        <strong class="block font-bold truncate max-w-[160px]" style="color: var(--color-text)">{{ $topRow->menuItem?->name ?? 'Archived Dish' }}</strong>
                                        <span class="text-[10px]" style="color: var(--color-muted)">{{ $topRow->menuItem?->category?->name ?? 'Menu Item' }}</span>
                                    </td>
                                    <td class="py-2.5 px-2 tabular-nums font-semibold" style="color: var(--color-text)">{{ (int) $topRow->total_qty }}x</td>
                                    <td class="py-2.5 pl-2 text-right tabular-nums">
                                        <strong class="block font-bold text-cyan-700 dark:text-sky-400">{{ \App\Support\Money::format((int) $topRow->total_revenue) }}</strong>
                                        <span class="text-[10px]" style="color: var(--color-muted)">{{ \App\Support\Money::formatKhr((int) $topRow->total_revenue) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Crystal Stall Settings Dialog -->
    @if($canManageStall)
        <x-admin.dialog
            id="stallSettingsDialog"
            eyebrow="Station Profile"
            title="Stall Settings"
            subtitle="Update station name, hall location, and description visible to students."
            max-width="max-w-lg"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </x-slot:icon>

            <form method="POST" action="{{ route('counter.settings.update', $counter) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="stall_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Station Name *</label>
                    <input id="stall_name" name="name" type="text" required value="{{ old('name', $counter->name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="stall_location" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Location</label>
                    <input id="stall_location" name="location" type="text" value="{{ old('location', $counter->location) }}" class="glass-input w-full px-3.5 py-2.5 text-sm" placeholder="e.g. Main Cafeteria Hall, Stall B2">
                </div>

                <div>
                    <label for="stall_description" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Description</label>
                    <textarea id="stall_description" name="description" rows="3" class="glass-input w-full px-3.5 py-2.5 text-sm">{{ old('description', $counter->description) }}</textarea>
                </div>

                <div class="admin-dialog-footer">
                    <button type="button" onclick="closeAdminDialog('stallSettingsDialog')" class="btn-ghost text-xs rounded-full px-4 py-2">Cancel</button>
                    <button type="submit" class="btn-cafe text-xs rounded-full px-5 py-2">Save Changes</button>
                </div>
            </form>
        </x-admin.dialog>
    @endif

    <script>
        let counterActiveCurrency = 'USD';

        function switchCounterView(viewName) {
            const liveView = document.getElementById('liveView');
            const analyticsView = document.getElementById('analyticsView');
            const tabLiveBtn = document.getElementById('tabLiveBtn');
            const tabAnalyticsBtn = document.getElementById('tabAnalyticsBtn');
            if (!liveView || !analyticsView) return;

            if (viewName === 'analytics') {
                liveView.style.display = 'none';
                analyticsView.style.display = 'grid';
                tabLiveBtn?.classList.remove('active');
                tabAnalyticsBtn?.classList.add('active');
            } else {
                liveView.style.display = 'block';
                analyticsView.style.display = 'none';
                tabLiveBtn?.classList.add('active');
                tabAnalyticsBtn?.classList.remove('active');
            }
        }

        function setCounterCurrency(curr) {
            counterActiveCurrency = curr;
            document.getElementById('currUSD')?.classList.toggle('active', curr === 'USD');
            document.getElementById('currKHR')?.classList.toggle('active', curr === 'KHR');

            const revEl = document.getElementById('kpiTodayRevenue');
            const khrEl = document.getElementById('kpiTodayRevenueKhr');
            if (revEl && khrEl) {
                const cents = parseInt(revEl.getAttribute('data-cents') || '0', 10);
                if (curr === 'KHR') {
                    const khr = Math.round((cents / 100) * 4100).toLocaleString();
                    revEl.textContent = khr + ' ៛';
                    khrEl.textContent = '$' + (cents / 100).toFixed(2);
                } else {
                    revEl.textContent = '$' + (cents / 100).toFixed(2);
                    khrEl.textContent = Math.round((cents / 100) * 4100).toLocaleString() + ' ៛';
                }
            }
        }

        (function () {
            const summaryUrl = @json(route('counter.dashboard', [$counter, 'summary' => 1]));
            let pendingRefresh = null;

            async function refreshDashboardSummary() {
                try {
                    const res = await fetch(summaryUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    const s = data.stats || {};
                    const f = data.formatted || {};

                    const setText = (id, val) => {
                        const el = document.getElementById(id);
                        if (el && val !== undefined) el.textContent = val;
                    };

                    const revEl = document.getElementById('kpiTodayRevenue');
                    if (revEl && s.today_revenue !== undefined) {
                        revEl.setAttribute('data-cents', String(s.today_revenue));
                    }
                    if (counterActiveCurrency === 'KHR') {
                        setCounterCurrency('KHR');
                    } else {
                        setText('kpiTodayRevenue', f.today_revenue);
                        setText('kpiTodayRevenueKhr', f.today_revenue_khr);
                    }
                    setText('kpiTotalRevenue', f.total_revenue);
                    setText('kpiTotalOrders', f.total_orders);
                    setText('kpiInFlight', String(data.in_flight ?? 0));
                    setText('liveCountBadge', String(data.in_flight ?? 0));
                    setText('kpiPipelineBreakdown', `${s.pending_orders ?? 0} Pending · ${s.preparing_orders ?? 0} Prep · ${s.ready_orders ?? 0} Ready`);
                    setText('kpiReadyOrders', String(s.ready_orders ?? 0));
                    setText('kpiCookingCount', `${s.preparing_orders ?? 0} Cooking`);
                    setText('kpiAwaitingCount', `${s.pending_orders ?? 0} awaiting acceptance`);

                    const track = document.getElementById('kpiMeterTrack');
                    if (track) {
                        if ((data.in_flight ?? 0) > 0) {
                            const sh = data.shares || {};
                            track.innerHTML =
                                `<span class="kpi-meter-seg" style="width: ${sh.pending ?? 0}%; background: var(--color-amber);"></span>` +
                                `<span class="kpi-meter-seg" style="width: ${sh.preparing ?? 0}%; background: var(--color-indigo);"></span>` +
                                `<span class="kpi-meter-seg" style="width: ${sh.ready ?? 0}%; background: var(--color-emerald);"></span>`;
                        } else {
                            track.innerHTML = '<span class="kpi-meter-seg" style="width: 100%; background: rgba(var(--color-fg-rgb), 0.1);"></span>';
                        }
                    }

                    const recentList = document.getElementById('counterRecentOrdersList');
                    if (recentList && typeof data.recent_orders_html === 'string') {
                        recentList.innerHTML = data.recent_orders_html;
                    }
                } catch (_) {
                    // ignore transient polling failure
                }
            }

            window.addEventListener('counter-queue-updated', function () {
                if (pendingRefresh) clearTimeout(pendingRefresh);
                pendingRefresh = setTimeout(refreshDashboardSummary, 60);
            });
        })();
    </script>
</x-counter.layouts.app>
