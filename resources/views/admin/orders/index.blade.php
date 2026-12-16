@use('App\Enums\OrderStatus')
<x-admin.layouts.app :title="__('Orders Processing & Audit')">
    @php
        $orderSearch = request('search', '');
        $orderStatus = request('status', '');
        $orderCounter = request('counter', '');
        $orderSlot = request('slot', '');
        $orderSort = request('sort', 'latest');
        $orderQuery = request()->query();
        unset($orderQuery['page']);

        $activeQueueTotal = (int) ($orderStats['active_queue'] ?? 0);
        $pendingTotal = (int) ($orderStats['pending'] ?? 0);
        $preparingTotal = (int) ($orderStats['preparing'] ?? 0);
        $readyTotal = (int) ($orderStats['ready'] ?? 0);
        $completedTodayTotal = (int) ($orderStats['completed_today'] ?? 0);
        $revenueTodayCents = (int) ($orderStats['revenue_today'] ?? 0);

        $orderChips = [];
        $statusLabelMap = [
            'pending' => 'Pending',
            'preparing' => 'In Prep',
            'ready' => 'Ready for Pickup',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        if (filled($orderSearch)) {
            $orderChips[] = [
                'label' => 'Search',
                'value' => '"' . $orderSearch . '"',
                'remove_url' => route('admin.orders.index', array_diff_key($orderQuery, ['search' => ''])),
            ];
        }
        if (filled($orderStatus)) {
            $orderChips[] = [
                'label' => 'Status',
                'value' => $statusLabelMap[$orderStatus] ?? ucfirst($orderStatus),
                'remove_url' => route('admin.orders.index', array_diff_key($orderQuery, ['status' => ''])),
            ];
        }
        if (filled($orderCounter)) {
            $counterName = $counters->firstWhere('id', (int) $orderCounter)?->name ?? ('#' . $orderCounter);
            $orderChips[] = [
                'label' => 'Station',
                'value' => $counterName,
                'remove_url' => route('admin.orders.index', array_diff_key($orderQuery, ['counter' => ''])),
            ];
        }
        if (filled($orderSlot)) {
            $orderChips[] = [
                'label' => 'Slot',
                'value' => $pickupSlots[$orderSlot] ?? $orderSlot,
                'remove_url' => route('admin.orders.index', array_diff_key($orderQuery, ['slot' => ''])),
            ];
        }
        if ($orderSort !== '' && $orderSort !== 'latest') {
            $sortLabelMap = ['oldest' => 'Oldest First', 'highest' => 'Highest Total', 'lowest' => 'Lowest Total'];
            $orderChips[] = [
                'label' => 'Sort',
                'value' => $sortLabelMap[$orderSort] ?? $orderSort,
                'remove_url' => route('admin.orders.index', array_diff_key($orderQuery, ['sort' => ''])),
            ];
        }
    @endphp

    <!-- Header -->
    <x-admin.page-header
        eyebrow="QUEUE & LEDGER AUDIT"
        title="Orders Processing & Audit"
        description="Track live order transitions, pickup break slots, kitchen notes, and payment status."
        tone="cyan"
        :pulse="$activeQueueTotal > 0"
        scope="All Counters Queue"
    >
        <x-slot:actions>
            <a href="{{ route('orders.pickup-board') }}" target="_blank" class="btn-ghost rounded-full" title="Open TV Pickup Board">
                <svg class="w-4 h-4 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span>TV Board</span>
            </a>
            <a href="{{ route('admin.reports', ['format' => 'csv']) }}" class="btn-ghost rounded-full" title="Export CSV">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Export CSV</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Orders Shift KPI Strip -->
    @php
        $ordersPendingShare = $activeQueueTotal > 0 ? round(($pendingTotal / $activeQueueTotal) * 100) : 0;
        $ordersPrepShare = $activeQueueTotal > 0 ? round(($preparingTotal / $activeQueueTotal) * 100) : 0;
        $ordersReadyShare = $activeQueueTotal > 0 ? max(0, 100 - $ordersPendingShare - $ordersPrepShare) : 0;
        $allRecorded = max(1, (int) ($statusCounts['all'] ?? 0));
        $completedAll = (int) ($statusCounts['completed'] ?? 0);
        $ordersFulfilPct = (int) round(($completedAll / $allRecorded) * 100);
        $ordersRingC = 2 * M_PI * 25;
        $ordersRingOffset = round($ordersRingC * (1 - ($ordersFulfilPct / 100)), 2);
    @endphp
    <div class="kpi-grid">
        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Active Queue</span>
                        <span class="kpi-caption">{{ number_format($statusCounts['all'] ?? 0) }} lifetime tickets</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value" id="orders-kpi-active">{{ number_format($activeQueueTotal) }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">Live Pipeline</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    @if($activeQueueTotal > 0)
                        <span class="kpi-meter-seg" style="width: {{ $ordersPendingShare }}%; background: var(--color-amber);"></span>
                        <span class="kpi-meter-seg" style="width: {{ $ordersPrepShare }}%; background: var(--color-indigo);"></span>
                        <span class="kpi-meter-seg" style="width: {{ $ordersReadyShare }}%; background: var(--color-emerald);"></span>
                    @else
                        <span class="kpi-meter-seg" style="width: 100%; background: rgba(var(--color-fg-rgb), 0.1);"></span>
                    @endif
                </div>
                <div class="kpi-sub">
                    <span id="orders-kpi-active-sub">{{ $pendingTotal }} pending &middot; {{ $preparingTotal }} in prep &middot; {{ $readyTotal }} ready</span>
                </div>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Ready at Counter</span>
                        <span class="kpi-caption">{{ $readyTotal > 0 ? 'Waiting for student pickup' : 'No tickets waiting' }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value" id="orders-kpi-ready">{{ number_format($readyTotal) }}</div>
                    <span class="kpi-pill-chip kpi-chip-cyan">{{ $readyTotal > 0 ? 'Call Pickup' : 'Clear' }}</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span><strong>{{ $ordersFulfilPct }}%</strong> overall fulfilment</span>
                <span>{{ number_format($completedAll) }} fulfilled</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Completed Today</span>
                        <span class="kpi-caption">{{ number_format($statusCounts['cancelled'] ?? 0) }} cancelled lifetime</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value" id="orders-kpi-completed">{{ number_format($completedTodayTotal) }}</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="ordersFulfilGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#F59E0B"/>
                                    <stop offset="100%" stop-color="#10B981"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#ordersFulfilGrad)" stroke-dasharray="{{ round($ordersRingC, 2) }}" stroke-dashoffset="{{ $ordersRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ $ordersFulfilPct }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-amber">Shift Handovers</span>
                <span>{{ number_format($statusCounts['all'] ?? 0) }} recorded</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Today's Revenue</span>
                        <span class="kpi-caption">Completed orders settled today</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ \App\Support\Money::format($revenueTodayCents) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">Settled Today</span>
                <span class="tabular-nums">{{ \App\Support\Money::formatKhr($revenueTodayCents) }}</span>
            </div>
        </div>
    </div>

    <!-- Separated Eleken SaaS Filter Hub -->
    <div class="saas-filter-hub">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="space-y-3">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="saas-filter-row flex-1">
                    <div class="saas-search-wrap sm:max-w-xs">
                        <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input
                            type="search"
                            name="search"
                            value="{{ $orderSearch }}"
                            placeholder="Order #, student name, email..."
                            class="saas-search-input"
                        >
                        @if(filled($orderSearch))
                            <a href="{{ route('admin.orders.index', array_diff_key($orderQuery, ['search' => ''])) }}" class="saas-search-clear" title="Clear search" aria-label="Clear search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>

                    <div class="saas-select-wrap">
                        <select name="status" onchange="this.form.submit()" aria-label="Filter by order status" class="saas-select">
                            <option value="">All Statuses</option>
                            <option value="pending" @selected($orderStatus === 'pending')>Pending ({{ $statusCounts['pending'] ?? 0 }})</option>
                            <option value="preparing" @selected($orderStatus === 'preparing')>In Prep ({{ $statusCounts['preparing'] ?? 0 }})</option>
                            <option value="ready" @selected($orderStatus === 'ready')>Ready ({{ $statusCounts['ready'] ?? 0 }})</option>
                            <option value="completed" @selected($orderStatus === 'completed')>Completed ({{ $statusCounts['completed'] ?? 0 }})</option>
                            <option value="cancelled" @selected($orderStatus === 'cancelled')>Cancelled ({{ $statusCounts['cancelled'] ?? 0 }})</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="counter" onchange="this.form.submit()" aria-label="Filter by pickup station" class="saas-select">
                            <option value="">All Stations</option>
                            @foreach($counters as $counter)
                                <option value="{{ $counter->id }}" @selected((string) $orderCounter === (string) $counter->id)>{{ $counter->name }}</option>
                            @endforeach
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="slot" onchange="this.form.submit()" aria-label="Filter by pickup window" class="saas-select">
                            <option value="">All Pickup Slots</option>
                            @foreach($pickupSlots as $slotKey => $slotLabel)
                                <option value="{{ $slotKey }}" @selected($orderSlot === $slotKey)>{{ $slotKey === 'asap' ? 'ASAP Slot' : $slotKey }}</option>
                            @endforeach
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="sort" onchange="this.form.submit()" aria-label="Sort orders" class="saas-select">
                            <option value="latest" @selected($orderSort === 'latest' || $orderSort === '')>Sort: Newest</option>
                            <option value="oldest" @selected($orderSort === 'oldest')>Sort: Oldest</option>
                            <option value="highest" @selected($orderSort === 'highest')>Highest Total</option>
                            <option value="lowest" @selected($orderSort === 'lowest')>Lowest Total</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <button type="submit" class="btn-ghost h-[38px] px-3.5 rounded-xl text-xs">
                        <span>Search</span>
                    </button>
                </div>

                <!-- View Mode + Count -->
                <div class="flex items-center justify-between xl:justify-end gap-3 shrink-0">
                    <span class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">
                        Showing <strong style="color: var(--color-text)">{{ $orders->total() }}</strong> {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}
                    </span>

                    <div class="inline-flex items-center p-0.5 rounded-full border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)" role="group" aria-label="Orders view mode">
                        <button type="button" data-order-view="table" onclick="setOrdersView('table')" class="order-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <span>Table</span>
                        </button>
                        <button type="button" data-order-view="grid" onclick="setOrdersView('grid')" class="order-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Tickets</span>
                        </button>
                    </div>

                    <a href="{{ route('admin.orders.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                </div>
            </div>

            <!-- Quick Status Presets -->
            <div class="saas-presets-row">
                @php
                    $orderBase = array_filter([
                        'search' => $orderSearch,
                        'counter' => $orderCounter,
                        'slot' => $orderSlot,
                        'sort' => $orderSort !== 'latest' ? $orderSort : null,
                    ]);
                @endphp
                <a href="{{ route('admin.orders.index', $orderBase) }}" class="saas-preset-pill {{ $orderStatus === '' ? 'is-active' : '' }}">
                    All ({{ $statusCounts['all'] ?? $orders->total() }})
                </a>
                <a href="{{ route('admin.orders.index', array_merge($orderBase, ['status' => 'pending'])) }}" class="saas-preset-pill {{ $orderStatus === 'pending' ? 'is-active' : '' }}">
                    Pending ({{ $statusCounts['pending'] ?? 0 }})
                </a>
                <a href="{{ route('admin.orders.index', array_merge($orderBase, ['status' => 'preparing'])) }}" class="saas-preset-pill {{ $orderStatus === 'preparing' ? 'is-active' : '' }}">
                    In Prep ({{ $statusCounts['preparing'] ?? 0 }})
                </a>
                <a href="{{ route('admin.orders.index', array_merge($orderBase, ['status' => 'ready'])) }}" class="saas-preset-pill {{ $orderStatus === 'ready' ? 'is-active' : '' }}">
                    Ready ({{ $statusCounts['ready'] ?? 0 }})
                </a>
                <a href="{{ route('admin.orders.index', array_merge($orderBase, ['status' => 'completed'])) }}" class="saas-preset-pill {{ $orderStatus === 'completed' ? 'is-active' : '' }}">
                    Completed ({{ $statusCounts['completed'] ?? 0 }})
                </a>
                <a href="{{ route('admin.orders.index', array_merge($orderBase, ['status' => 'cancelled'])) }}" class="saas-preset-pill {{ $orderStatus === 'cancelled' ? 'is-active' : '' }}">
                    Cancelled ({{ $statusCounts['cancelled'] ?? 0 }})
                </a>
            </div>

            <x-admin.active-filter-chips
                :chips="$orderChips"
                :reset-url="route('admin.orders.index')"
                :total="$orders->total()"
                noun="order"
            />
        </form>
    </div>

    @if($orders->isEmpty())
        <div class="cafe-card p-12 text-center">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-cyan-500/12 border border-cyan-500/25 flex items-center justify-center text-cyan-700 dark:text-cyan-300 mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <p class="font-bold text-base" style="color: var(--color-text)">No orders found</p>
            <p class="text-xs mt-1 max-w-md mx-auto" style="color: var(--color-muted)">
                {{ count($orderChips) > 0 ? 'No orders match the current filter combination.' : 'No orders have been placed yet.' }}
            </p>
            @if(count($orderChips) > 0)
                <a href="{{ route('admin.orders.index') }}" class="btn-ghost text-xs rounded-full inline-flex mt-4">Reset Active Filters</a>
            @endif
        </div>
    @else
        <!-- Main Master Ledger Table View -->
        <x-table-card
            id="orders-table-view"
            title="Orders Ledger"
            :subtitle="'Showing ' . $orders->count() . ' of ' . $orders->total() . ' student orders'"
            :badge="$orders->total() . ' ' . \Illuminate\Support\Str::plural('order', $orders->total())"
            accent="cyan"
        >
            <x-slot:icon>
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </x-slot:icon>
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] uppercase tracking-wider text-[11px]" style="color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Order Ref</th>
                            <th class="px-4 py-3 font-semibold">Student</th>
                            <th class="px-4 py-3 font-semibold">Items &amp; Notes</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Station</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Pickup Window</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Payment</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Total</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5 dark:divide-white/5" id="ordersTableBody">
                        @foreach($orders as $order)
                            @php
                                $statusVal = $order->status->value;
                                $priceKhr = \App\Support\Money::formatKhr($order->total_amount);
                                $studentId = 'USEA-' . str_pad($order->user_id ?? 1, 4, '0', STR_PAD_LEFT);
                                $isWallet = $order->user?->wallet && $order->user->wallet->balance >= 0;
                                $slotText = method_exists($order, 'pickupSlotLabel') ? $order->pickupSlotLabel() : ($order->pickup_slot ?: 'ASAP');
                            @endphp
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition {{ $statusVal === 'completed' || $statusVal === 'cancelled' ? 'opacity-65' : '' }}" id="order-row-{{ $order->id }}" data-status="{{ $statusVal }}">
                                <!-- Order Ref -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-xs text-cyan-700 dark:text-cyan-400 hover:underline whitespace-nowrap block">
                                        #{{ $order->reference_no ?? ('ORD-' . $order->id) }}
                                    </a>
                                    <span class="text-[10px] tabular-nums" style="color: var(--color-muted)">
                                        #{{ $order->id }}
                                    </span>
                                </td>

                                <!-- Customer -->
                                <td class="px-4 py-3.5">
                                    <strong class="font-bold text-xs block truncate max-w-[140px]" style="color: var(--color-text)">{{ $order->user->name ?? 'Guest Customer' }}</strong>
                                    <p class="text-[11px] whitespace-nowrap font-mono" style="color: var(--color-muted)">{{ $studentId }}</p>
                                </td>

                                <!-- Items Ordered + Kitchen Notes -->
                                <td class="px-4 py-3.5">
                                    <div class="text-xs font-semibold mb-1 whitespace-nowrap" style="color: var(--color-text)">
                                        {{ $order->items->sum('quantity') }} item(s)
                                    </div>
                                    <div class="flex flex-wrap gap-1 max-w-[190px]">
                                        @foreach($order->items->take(2) as $item)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] bg-black/5 dark:bg-white/8" style="color: var(--color-text)">
                                                {{ $item->quantity }}x {{ $item->menuItem->name ?? 'Item' }}
                                            </span>
                                        @endforeach
                                        @if($order->items->count() > 2)
                                            <span class="text-[10px] self-center" style="color: var(--color-muted)">+{{ $order->items->count() - 2 }} more</span>
                                        @endif
                                    </div>
                                    @if(filled($order->notes))
                                        <p class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-amber-500/12 text-amber-800 dark:text-amber-300 border border-amber-500/25 max-w-[190px] truncate" title="{{ $order->notes }}">
                                            <span>Note: {{ $order->notes }}</span>
                                        </p>
                                    @endif
                                </td>

                                <!-- Counter -->
                                <td class="px-4 py-3.5 font-medium whitespace-nowrap" style="color: var(--color-text)">
                                    {{ $order->counter?->name ?? 'Main Counter' }}
                                </td>

                                <!-- Pickup Window & Time -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-black/5 dark:bg-white/8 border border-black/10 dark:border-white/10" style="color: var(--color-text)">
                                        {{ $slotText }}
                                    </span>
                                    <span class="block text-[10px] mt-1 tabular-nums" style="color: var(--color-muted)">
                                        {{ $order->created_at ? $order->created_at->format('M d, h:i A') : '-' }}
                                    </span>
                                </td>

                                <!-- Payment Badge -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($isWallet)
                                        <span class="status-badge status-tone-indigo whitespace-nowrap">
                                            Campus Wallet
                                        </span>
                                    @else
                                        <span class="status-badge status-tone-cyan whitespace-nowrap">
                                            Bakong KHQR
                                        </span>
                                    @endif
                                </td>

                                <!-- Total Price (Dual Currency) -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <strong class="font-bold text-xs tabular-nums" style="color: var(--color-text)">{{ $order->formatted_total }}</strong>
                                    <span class="text-[11px] block whitespace-nowrap tabular-nums" style="color: var(--color-muted)">{{ $priceKhr }}</span>
                                </td>

                                <!-- Status Dropdown / Badge -->
                                <td class="px-4 py-3.5 whitespace-nowrap" id="status-cell-{{ $order->id }}">
                                    @if($order->status->isSettled())
                                        <span class="{{ $order->status->badgeClass() }}">
                                            {{ $order->status === \App\Enums\OrderStatus::Completed ? 'Completed' : 'Cancelled' }}
                                        </span>
                                    @else
                                        @php
                                            $statusOptions = array_merge([$order->status], $order->status->allowedTransitions());
                                            $statusLabels = [
                                                'pending' => 'Pending',
                                                'preparing' => 'In Prep',
                                                'ready' => 'Ready at Counter',
                                                'completed' => 'Completed',
                                                'cancelled' => 'Cancelled',
                                            ];
                                        @endphp
                                        <div class="status-select-wrap">
                                            <select
                                                id="order-status-select-{{ $order->id }}"
                                                onchange="changeOrderStatus({{ $order->id }}, this)"
                                                aria-label="Update status for order {{ $order->reference_no ?? $order->id }}"
                                                class="status-select status-tone-{{ $order->status->tone() }} status-badge--live"
                                            >
                                                @foreach($statusOptions as $optStatus)
                                                    <option
                                                        value="{{ $optStatus->value }}"
                                                        data-tone="{{ $optStatus->tone() }}"
                                                        data-live="{{ $optStatus->isInFlight() ? '1' : '0' }}"
                                                        @selected($order->status === $optStatus)
                                                    >
                                                        {{ $statusLabels[$optStatus->value] ?? $optStatus->label() }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </td>

                                <!-- View Details -->
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn-ghost rounded-full py-1 px-2.5 text-xs" title="View full order details">
                                            View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-slot:footer>
                <div class="cafe-table-footer cafe-pagination-sticky">
                    {{ $orders->links() }}
                </div>
            </x-slot:footer>
        </x-table-card>

        <!-- Scannable Ticket Cards View -->
        <div id="orders-grid-view" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($orders as $order)
                @php
                    $statusVal = $order->status->value;
                    $priceKhr = \App\Support\Money::formatKhr($order->total_amount);
                    $studentId = 'USEA-' . str_pad($order->user_id ?? 1, 4, '0', STR_PAD_LEFT);
                    $slotText = method_exists($order, 'pickupSlotLabel') ? $order->pickupSlotLabel() : ($order->pickup_slot ?: 'ASAP');
                @endphp
                <article id="order-card-{{ $order->id }}" class="cafe-card p-5 flex flex-col justify-between gap-4 {{ $statusVal === 'completed' || $statusVal === 'cancelled' ? 'opacity-70' : '' }}">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-sm text-cyan-700 dark:text-cyan-400 hover:underline">
                                    #{{ $order->reference_no ?? ('ORD-' . $order->id) }}
                                </a>
                                <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">{{ $order->user->name ?? 'Guest Customer' }}</p>
                                <p class="text-[11px]" style="color: var(--color-muted)">{{ $studentId }} &middot; {{ $order->counter?->name ?? 'Main Counter' }}</p>
                            </div>

                            <div id="card-status-cell-{{ $order->id }}" class="shrink-0">
                                @if($order->status->isSettled())
                                    <span class="{{ $order->status->badgeClass() }}">
                                        {{ $order->status === \App\Enums\OrderStatus::Completed ? 'Completed' : 'Cancelled' }}
                                    </span>
                                @else
                                    @php
                                        $cardStatusOptions = array_merge([$order->status], $order->status->allowedTransitions());
                                        $cardStatusLabels = [
                                            'pending' => 'Pending',
                                            'preparing' => 'In Prep',
                                            'ready' => 'Ready at Counter',
                                            'completed' => 'Completed',
                                            'cancelled' => 'Cancelled',
                                        ];
                                    @endphp
                                    <div class="status-select-wrap">
                                        <select
                                            id="card-order-status-select-{{ $order->id }}"
                                            onchange="changeOrderStatus({{ $order->id }}, this)"
                                            aria-label="Update status for order {{ $order->reference_no ?? $order->id }}"
                                            class="status-select status-tone-{{ $order->status->tone() }} status-badge--live"
                                        >
                                            @foreach($cardStatusOptions as $optStatus)
                                                <option
                                                    value="{{ $optStatus->value }}"
                                                    data-tone="{{ $optStatus->tone() }}"
                                                    data-live="{{ $optStatus->isInFlight() ? '1' : '0' }}"
                                                    @selected($order->status === $optStatus)
                                                >
                                                    {{ $cardStatusLabels[$optStatus->value] ?? $optStatus->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5 mt-3.5">
                            @foreach($order->items as $item)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-black/5 dark:bg-white/8" style="color: var(--color-text)">
                                    {{ $item->quantity }}x {{ $item->menuItem->name ?? 'Item' }}
                                </span>
                            @endforeach
                        </div>

                        @if(filled($order->notes))
                            <p class="mt-2.5 px-2.5 py-1.5 rounded-xl text-[11px] font-medium bg-amber-500/12 text-amber-800 dark:text-amber-300 border border-amber-500/25">
                                Note: {{ $order->notes }}
                            </p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-black/5 dark:border-white/5 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-extrabold text-sm tabular-nums block" style="color: var(--color-text)">{{ $order->formatted_total }}</span>
                            <span class="text-[11px]" style="color: var(--color-muted)">{{ $slotText }} &middot; {{ $priceKhr }}</span>
                        </div>

                        <div class="inline-flex items-center gap-1.5">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn-ghost rounded-full py-1 px-2.5 text-xs">View</a>
                        </div>
                    </div>
                </article>
            @endforeach

            <div class="sm:col-span-2 lg:col-span-3 pt-2 cafe-pagination-sticky">
                {{ $orders->links() }}
            </div>
        </div>
    @endif

    <!-- Interactive Lifecycle Transition & View Toggle JS -->
    <script>
        (function () {
            const VIEW_KEY = 'admin_orders_view';
            const tableEl = document.getElementById('orders-table-view');
            const gridEl = document.getElementById('orders-grid-view');
            const viewBtns = document.querySelectorAll('.order-view-btn');

            function applyOrdersView(mode) {
                const resolved = mode === 'grid' ? 'grid' : 'table';
                if (tableEl) tableEl.classList.toggle('hidden', resolved !== 'table');
                if (gridEl) gridEl.classList.toggle('hidden', resolved !== 'grid');

                viewBtns.forEach(function (btn) {
                    const active = btn.getAttribute('data-order-view') === resolved;
                    btn.classList.toggle('bg-white', active);
                    btn.classList.toggle('dark:bg-white/15', active);
                    btn.classList.toggle('shadow-sm', active);
                    btn.style.color = active ? 'var(--color-text)' : 'var(--color-muted)';
                });
            }

            window.setOrdersView = function (mode) {
                try {
                    localStorage.setItem(VIEW_KEY, mode);
                } catch (e) {}
                applyOrdersView(mode);
            };

            let saved = 'table';
            try {
                saved = localStorage.getItem(VIEW_KEY) || 'table';
            } catch (e) {}
            applyOrdersView(saved);
        })();

        function showOrderToast(message, isOk) {
            if (window.CafeteriaToast) {
                window.CafeteriaToast.show(message, {
                    variant: isOk ? 'success' : 'error',
                    title: isOk ? 'Order Updated' : 'Update Failed',
                });
            }
        }

        const ORDER_TRANSITIONS = {
            pending: ['pending', 'preparing', 'ready', 'completed', 'cancelled'],
            preparing: ['preparing', 'ready', 'completed', 'cancelled'],
            ready: ['ready', 'completed', 'cancelled'],
            completed: ['completed'],
            cancelled: ['cancelled'],
        };

        const ORDER_META = {
            pending: { label: 'Pending', tone: 'amber', live: true },
            preparing: { label: 'In Prep', tone: 'indigo', live: true },
            ready: { label: 'Ready at Counter', tone: 'cyan', live: true },
            completed: { label: 'Completed', tone: 'emerald', live: false },
            cancelled: { label: 'Cancelled', tone: 'rose', live: false },
        };

        function statusCellMarkup(orderId, status, selectId) {
            const meta = ORDER_META[status] || ORDER_META.pending;
            if (status === 'completed' || status === 'cancelled') {
                return `<span class="status-badge status-tone-${meta.tone}">${meta.label}</span>`;
            }
            const opts = (ORDER_TRANSITIONS[status] || ['pending']).map((val) => {
                const m = ORDER_META[val];
                const sel = val === status ? 'selected' : '';
                return `<option value="${val}" data-tone="${m.tone}" data-live="${m.live ? '1' : '0'}" ${sel}>${m.label}</option>`;
            }).join('');
            return `
                <div class="status-select-wrap">
                    <select id="${selectId}" onchange="changeOrderStatus(${orderId}, this)" aria-label="Update order #${orderId} status" class="status-select status-tone-${meta.tone} status-badge--live">
                        ${opts}
                    </select>
                </div>
            `;
        }

        function adjustOrdersKpis(prevStatus, nextStatus) {
            const activeEl = document.getElementById('orders-kpi-active');
            const readyEl = document.getElementById('orders-kpi-ready');
            const compEl = document.getElementById('orders-kpi-completed');

            const isActive = s => s === 'pending' || s === 'preparing' || s === 'ready';
            if (activeEl) {
                let val = parseInt(activeEl.textContent.replace(/,/g, ''), 10) || 0;
                if (isActive(prevStatus) && !isActive(nextStatus)) val = Math.max(0, val - 1);
                if (!isActive(prevStatus) && isActive(nextStatus)) val += 1;
                activeEl.textContent = val.toLocaleString();
            }
            if (readyEl) {
                let val = parseInt(readyEl.textContent.replace(/,/g, ''), 10) || 0;
                if (prevStatus !== 'ready' && nextStatus === 'ready') val += 1;
                if (prevStatus === 'ready' && nextStatus !== 'ready') val = Math.max(0, val - 1);
                readyEl.textContent = val.toLocaleString();
            }
            if (compEl) {
                let val = parseInt(compEl.textContent.replace(/,/g, ''), 10) || 0;
                if (prevStatus !== 'completed' && nextStatus === 'completed') val += 1;
                if (prevStatus === 'completed' && nextStatus !== 'completed') val = Math.max(0, val - 1);
                compEl.textContent = val.toLocaleString();
            }
        }

        function applyOrderVisualState(orderId, state) {
            const row = document.getElementById(`order-row-${orderId}`);
            const card = document.getElementById(`order-card-${orderId}`);
            const statusCell = document.getElementById(`status-cell-${orderId}`);
            const cardStatusCell = document.getElementById(`card-status-cell-${orderId}`);

            if (statusCell) {
                statusCell.innerHTML = statusCellMarkup(orderId, state, `order-status-select-${orderId}`);
                if (window.enhanceCrystalSelects) window.enhanceCrystalSelects(statusCell);
            }
            if (cardStatusCell) {
                cardStatusCell.innerHTML = statusCellMarkup(orderId, state, `card-order-status-select-${orderId}`);
                if (window.enhanceCrystalSelects) window.enhanceCrystalSelects(cardStatusCell);
            }

            if (row) {
                row.setAttribute('data-status', state);
                row.classList.toggle('opacity-65', state === 'completed' || state === 'cancelled');
            }
            if (card) {
                card.classList.toggle('opacity-70', state === 'completed' || state === 'cancelled');
            }
        }

        function changeOrderStatus(orderId, selectEl) {
            const nextState = selectEl?.value;
            const row = document.getElementById(`order-row-${orderId}`);
            const prevState = row ? (row.getAttribute('data-status') || 'pending') : 'pending';
            if (!nextState || nextState === prevState) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            applyOrderVisualState(orderId, nextState);
            adjustOrdersKpis(prevState, nextState);

            fetch(`/admin/orders/${orderId}/status`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: nextState })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'Status update rejected');
                }
                const labelMap = {
                    preparing: `Order #${orderId} moved to In Prep`,
                    ready: `Order #${orderId} is Ready at Counter`,
                    completed: `Order #${orderId} handed over & completed`,
                    cancelled: `Order #${orderId} cancelled`,
                };
                showOrderToast(labelMap[nextState] || `Order #${orderId} updated`, true);
            })
            .catch(err => {
                applyOrderVisualState(orderId, prevState);
                adjustOrdersKpis(nextState, prevState);
                showOrderToast(err.message || 'Could not update order status', false);
            });
        }
    </script>
</x-admin.layouts.app>
