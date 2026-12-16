@use('App\Enums\OrderStatus')
@use('App\Support\Money')
<x-counter.layouts.app :title="__('Orders Processing & Ledger')" :counter="$counter">
    @php
        $orderSearch = request('search', '');
        $orderStatus = request('status', '');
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
            'ready' => 'Ready at Counter',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        if (filled($orderSearch)) {
            $orderChips[] = [
                'label' => 'Search',
                'value' => '"' . $orderSearch . '"',
                'remove_url' => route('counter.orders.index', array_merge([$counter], array_diff_key($orderQuery, ['search' => '']))),
            ];
        }
        if (filled($orderStatus)) {
            $orderChips[] = [
                'label' => 'Status',
                'value' => $statusLabelMap[$orderStatus] ?? ucfirst($orderStatus),
                'remove_url' => route('counter.orders.index', array_merge([$counter], array_diff_key($orderQuery, ['status' => '']))),
            ];
        }
        if (filled($orderSlot)) {
            $orderChips[] = [
                'label' => 'Slot',
                'value' => $pickupSlots[$orderSlot] ?? $orderSlot,
                'remove_url' => route('counter.orders.index', array_merge([$counter], array_diff_key($orderQuery, ['slot' => '']))),
            ];
        }
        if ($orderSort !== '' && $orderSort !== 'latest') {
            $sortLabelMap = ['oldest' => 'Oldest First', 'highest' => 'Highest Total', 'lowest' => 'Lowest Total'];
            $orderChips[] = [
                'label' => 'Sort',
                'value' => $sortLabelMap[$orderSort] ?? $orderSort,
                'remove_url' => route('counter.orders.index', array_merge([$counter], array_diff_key($orderQuery, ['sort' => '']))),
            ];
        }

        $ordersPendingShare = $activeQueueTotal > 0 ? round(($pendingTotal / $activeQueueTotal) * 100) : 0;
        $ordersPrepShare = $activeQueueTotal > 0 ? round(($preparingTotal / $activeQueueTotal) * 100) : 0;
        $ordersReadyShare = $activeQueueTotal > 0 ? max(0, 100 - $ordersPendingShare - $ordersPrepShare) : 0;
        $allRecorded = max(1, (int) ($statusCounts['all'] ?? 0));
        $completedAll = (int) ($statusCounts['completed'] ?? 0);
        $ordersFulfilPct = (int) round(($completedAll / $allRecorded) * 100);
        $ordersRingC = 2 * M_PI * 25;
        $ordersRingOffset = round($ordersRingC * (1 - ($ordersFulfilPct / 100)), 2);
    @endphp

    <!-- Header -->
    <x-admin.page-header
        eyebrow="QUEUE & LEDGER AUDIT"
        title="Orders Processing & Ledger"
        :description="'Track live tickets, pickup windows, kitchen notes, and cash verification for ' . $counter->name . '.'"
        tone="cyan"
        :pulse="$activeQueueTotal > 0"
        :scope="$counter->name"
    >
        <x-slot:actions>
            <a href="{{ route('orders.pickup-board', ['counter' => $counter->id]) }}" target="_blank" rel="noopener" class="btn-ghost rounded-full" title="Open TV Pickup Board">
                <svg class="w-4 h-4 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span>TV Board</span>
            </a>
            <a href="{{ route('counter.dashboard', $counter) }}" class="btn-cafe rounded-full text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Live Kitchen</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Orders Shift KPI Strip (Matching Admin Orders KPI Cards) -->
    <div class="kpi-grid mb-6">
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
                    <div class="kpi-value">{{ number_format($activeQueueTotal) }}</div>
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
                    <span>{{ $pendingTotal }} pending &middot; {{ $preparingTotal }} in prep &middot; {{ $readyTotal }} ready</span>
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
                    <div class="kpi-value">{{ number_format($readyTotal) }}</div>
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
                    <div class="kpi-value">{{ number_format($completedTodayTotal) }}</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="counterOrdersFulfilGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#F59E0B"/>
                                    <stop offset="100%" stop-color="#10B981"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#counterOrdersFulfilGrad)" stroke-dasharray="{{ round($ordersRingC, 2) }}" stroke-dashoffset="{{ $ordersRingOffset }}"/>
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
                        <span class="kpi-label">Today's Volume</span>
                        <span class="kpi-caption">Completed station sales</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ Money::format($revenueTodayCents) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">Station Sales</span>
                <span class="tabular-nums">{{ Money::formatKhr($revenueTodayCents) }}</span>
            </div>
        </div>
    </div>

    <!-- Frosted SaaS Filter & Search Hub (Matching Admin Orders) -->
    <div class="saas-filter-hub mb-6">
        <form method="GET" action="{{ route('counter.orders.index', $counter) }}">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="saas-search-wrap">
                        <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ $orderSearch }}"
                            placeholder="Search ref #, student name, email..."
                            class="saas-search-input"
                        >
                        @if(filled($orderSearch))
                            <a href="{{ route('counter.orders.index', array_merge([$counter], array_diff_key($orderQuery, ['search' => '']))) }}" class="saas-search-clear" title="Clear search" aria-label="Clear search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>

                    <div class="saas-select-wrap">
                        <select name="status" onchange="this.form.submit()" aria-label="Filter by status" class="saas-select">
                            <option value="">All Statuses ({{ $statusCounts['all'] ?? 0 }})</option>
                            <option value="pending" @selected($orderStatus === 'pending')>Pending ({{ $statusCounts['pending'] ?? 0 }})</option>
                            <option value="preparing" @selected($orderStatus === 'preparing')>In Prep ({{ $statusCounts['preparing'] ?? 0 }})</option>
                            <option value="ready" @selected($orderStatus === 'ready')>Ready ({{ $statusCounts['ready'] ?? 0 }})</option>
                            <option value="completed" @selected($orderStatus === 'completed')>Completed ({{ $statusCounts['completed'] ?? 0 }})</option>
                            <option value="cancelled" @selected($orderStatus === 'cancelled')>Cancelled ({{ $statusCounts['cancelled'] ?? 0 }})</option>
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

                    <button type="submit" class="btn-ghost h-[38px] px-3.5 rounded-xl text-xs cursor-pointer">
                        <span>Search</span>
                    </button>
                </div>

                <div class="flex items-center justify-between xl:justify-end gap-3 shrink-0">
                    <span class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">
                        Showing <strong style="color: var(--color-text)">{{ $orders->total() }}</strong> {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}
                    </span>

                    <div class="inline-flex items-center p-0.5 rounded-full border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)" role="group" aria-label="Orders view mode">
                        <button type="button" data-order-view="table" onclick="setCounterOrdersView('table')" class="order-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <span>Table</span>
                        </button>
                        <button type="button" data-order-view="grid" onclick="setCounterOrdersView('grid')" class="order-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Tickets</span>
                        </button>
                    </div>

                    <a href="{{ route('counter.orders.index', $counter) }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                </div>
            </div>

            <!-- Quick Status Presets -->
            <div class="saas-presets-row">
                @php
                    $orderBase = array_filter([
                        'search' => $orderSearch,
                        'slot' => $orderSlot,
                        'sort' => $orderSort !== 'latest' ? $orderSort : null,
                    ]);
                @endphp
                <a href="{{ route('counter.orders.index', array_merge([$counter], $orderBase)) }}" class="saas-preset-pill {{ $orderStatus === '' ? 'is-active' : '' }}">
                    All ({{ $statusCounts['all'] ?? $orders->total() }})
                </a>
                <a href="{{ route('counter.orders.index', array_merge([$counter], $orderBase, ['status' => 'pending'])) }}" class="saas-preset-pill {{ $orderStatus === 'pending' ? 'is-active' : '' }}">
                    Pending ({{ $statusCounts['pending'] ?? 0 }})
                </a>
                <a href="{{ route('counter.orders.index', array_merge([$counter], $orderBase, ['status' => 'preparing'])) }}" class="saas-preset-pill {{ $orderStatus === 'preparing' ? 'is-active' : '' }}">
                    In Prep ({{ $statusCounts['preparing'] ?? 0 }})
                </a>
                <a href="{{ route('counter.orders.index', array_merge([$counter], $orderBase, ['status' => 'ready'])) }}" class="saas-preset-pill {{ $orderStatus === 'ready' ? 'is-active' : '' }}">
                    Ready ({{ $statusCounts['ready'] ?? 0 }})
                </a>
                <a href="{{ route('counter.orders.index', array_merge([$counter], $orderBase, ['status' => 'completed'])) }}" class="saas-preset-pill {{ $orderStatus === 'completed' ? 'is-active' : '' }}">
                    Completed ({{ $statusCounts['completed'] ?? 0 }})
                </a>
                <a href="{{ route('counter.orders.index', array_merge([$counter], $orderBase, ['status' => 'cancelled'])) }}" class="saas-preset-pill {{ $orderStatus === 'cancelled' ? 'is-active' : '' }}">
                    Cancelled ({{ $statusCounts['cancelled'] ?? 0 }})
                </a>
            </div>

            <x-admin.active-filter-chips
                :chips="$orderChips"
                :reset-url="route('counter.orders.index', $counter)"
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
                {{ count($orderChips) > 0 ? 'No station orders match the current filter combination.' : 'No orders have been placed at this station yet.' }}
            </p>
            @if(count($orderChips) > 0)
                <a href="{{ route('counter.orders.index', $counter) }}" class="btn-ghost text-xs rounded-full inline-flex mt-4">Reset Active Filters</a>
            @endif
        </div>
    @else
        <!-- Crystal Ledger Table View -->
        <x-table-card
            id="orders-table-view"
            title="Station Orders Ledger"
            :subtitle="'Showing ' . $orders->count() . ' of ' . $orders->total() . ' student orders at ' . $counter->name"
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
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Pickup Window</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Payment</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Total</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5 dark:divide-white/5">
                        @foreach($orders as $order)
                            @php
                                $statusVal = $order->status->value;
                                $priceKhr = Money::formatKhr($order->total_amount);
                                $studentId = 'USEA-' . str_pad((string) ($order->user_id ?? 1), 4, '0', STR_PAD_LEFT);
                                $slotText = $order->pickupSlotLabel();
                            @endphp
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition {{ $order->status->isSettled() ? 'opacity-65' : '' }}">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('counter.orders.show', [$counter, $order]) }}" class="font-mono font-bold text-xs text-cyan-700 dark:text-cyan-400 hover:underline block">
                                        #{{ $order->reference_no ?? ('ORD-' . $order->id) }}
                                    </a>
                                    <span class="text-[10px] tabular-nums" style="color: var(--color-muted)">#{{ $order->id }}</span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <strong class="font-bold text-xs block truncate max-w-[145px]" style="color: var(--color-text)">{{ $order->user?->name ?? 'Guest Customer' }}</strong>
                                    <p class="text-[11px] whitespace-nowrap font-mono" style="color: var(--color-muted)">{{ $studentId }}</p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="text-xs font-semibold mb-1 whitespace-nowrap" style="color: var(--color-text)">
                                        {{ $order->items->sum('quantity') }} item(s)
                                    </div>
                                    <div class="flex flex-wrap gap-1 max-w-[200px]">
                                        @foreach($order->items->take(2) as $item)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] bg-black/5 dark:bg-white/8" style="color: var(--color-text)">
                                                {{ $item->quantity }}x {{ $item->menuItem?->name ?? 'Removed item' }}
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

                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-black/5 dark:bg-white/8 border border-black/10 dark:border-white/10" style="color: var(--color-text)">
                                        {{ $slotText }}
                                    </span>
                                    <span class="block text-[10px] mt-1 tabular-nums" style="color: var(--color-muted)">
                                        {{ $order->created_at ? $order->created_at->format('M d, h:i A') : '-' }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="status-badge {{ $order->isPaid() ? 'status-tone-indigo' : 'status-tone-amber' }}">
                                        {{ $order->paymentMethodLabel() }}
                                    </span>
                                    @if($order->isCashDue())
                                        <span class="block text-[10px] mt-1 font-semibold text-amber-700 dark:text-amber-300">Cash Due</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <strong class="font-bold text-xs tabular-nums" style="color: var(--color-text)">{{ $order->formatted_total }}</strong>
                                    <span class="text-[11px] block whitespace-nowrap tabular-nums" style="color: var(--color-muted)">{{ $priceKhr }}</span>
                                </td>

                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($order->status->isSettled())
                                        <span class="{{ $order->status->badgeClass() }}">
                                            {{ $order->status === OrderStatus::Completed ? 'Completed' : 'Cancelled' }}
                                        </span>
                                    @else
                                        @php
                                            $counterOrderOptions = array_merge([$order->status], $order->status->allowedTransitions());
                                            $counterOrderLabels = [
                                                'pending' => 'Pending',
                                                'preparing' => 'In Prep',
                                                'ready' => 'Ready at Counter',
                                                'completed' => 'Completed',
                                                'cancelled' => 'Cancelled',
                                            ];
                                        @endphp
                                        <form method="POST" action="{{ route('counter.orders.update-status', [$counter, $order]) }}" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <div class="status-select-wrap">
                                                <select
                                                    name="status"
                                                    onchange="this.form.submit()"
                                                    aria-label="Update status for order {{ $order->reference_no }}"
                                                    class="status-select status-tone-{{ $order->status->tone() }} status-badge--live"
                                                >
                                                    @foreach($counterOrderOptions as $optStatus)
                                                        <option
                                                            value="{{ $optStatus->value }}"
                                                            data-tone="{{ $optStatus->tone() }}"
                                                            data-live="{{ $optStatus->isInFlight() ? '1' : '0' }}"
                                                            @selected($order->status === $optStatus)
                                                        >
                                                            {{ $counterOrderLabels[$optStatus->value] ?? $optStatus->label() }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </form>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($order->isCashDue() && $order->status !== OrderStatus::Cancelled)
                                            <form method="POST" action="{{ route('counter.orders.confirm-cash', [$counter, $order]) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="btn-ghost rounded-full py-1 px-2.5 text-xs text-emerald-700 dark:text-emerald-300 border-emerald-500/30 bg-emerald-500/12 hover:bg-emerald-500/20 cursor-pointer">
                                                    Confirm Cash
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('counter.orders.show', [$counter, $order]) }}" class="btn-ghost rounded-full py-1 px-2.5 text-xs" title="View full order details">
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
                    $priceKhr = Money::formatKhr($order->total_amount);
                    $studentId = 'USEA-' . str_pad((string) ($order->user_id ?? 1), 4, '0', STR_PAD_LEFT);
                    $slotText = $order->pickupSlotLabel();
                @endphp
                <article class="cafe-card p-5 flex flex-col justify-between gap-4 {{ $order->status->isSettled() ? 'opacity-70' : '' }}">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('counter.orders.show', [$counter, $order]) }}" class="font-mono font-bold text-sm text-cyan-700 dark:text-cyan-400 hover:underline">
                                    #{{ $order->reference_no ?? ('ORD-' . $order->id) }}
                                </a>
                                <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">{{ $order->user?->name ?? 'Guest Customer' }}</p>
                                <p class="text-[11px]" style="color: var(--color-muted)">{{ $studentId }} &middot; {{ $order->paymentMethodLabel() }}</p>
                            </div>
                            @if($order->status->isSettled())
                                <span class="shrink-0 {{ $order->status->badgeClass() }}">
                                    {{ $order->status->label() }}
                                </span>
                            @else
                                @php
                                    $cardOrderOptions = array_merge([$order->status], $order->status->allowedTransitions());
                                    $cardOrderLabels = [
                                        'pending' => 'Pending',
                                        'preparing' => 'In Prep',
                                        'ready' => 'Ready at Counter',
                                        'completed' => 'Completed',
                                        'cancelled' => 'Cancelled',
                                    ];
                                @endphp
                                <form method="POST" action="{{ route('counter.orders.update-status', [$counter, $order]) }}" class="shrink-0">
                                    @csrf
                                    @method('PUT')
                                    <div class="status-select-wrap">
                                        <select
                                            name="status"
                                            onchange="this.form.submit()"
                                            aria-label="Update status for order {{ $order->reference_no }}"
                                            class="status-select status-tone-{{ $order->status->tone() }} status-badge--live"
                                        >
                                            @foreach($cardOrderOptions as $optStatus)
                                                <option
                                                    value="{{ $optStatus->value }}"
                                                    data-tone="{{ $optStatus->tone() }}"
                                                    data-live="{{ $optStatus->isInFlight() ? '1' : '0' }}"
                                                    @selected($order->status === $optStatus)
                                                >
                                                    {{ $cardOrderLabels[$optStatus->value] ?? $optStatus->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </form>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-1.5 mt-3.5">
                            @foreach($order->items as $item)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-black/5 dark:bg-white/8" style="color: var(--color-text)">
                                    {{ $item->quantity }}x {{ $item->menuItem?->name ?? 'Item' }}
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
                            @if($order->isCashDue() && $order->status !== OrderStatus::Cancelled)
                                <form method="POST" action="{{ route('counter.orders.confirm-cash', [$counter, $order]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-ghost rounded-full py-1 px-2.5 text-xs text-emerald-700 dark:text-emerald-300 border-emerald-500/30 bg-emerald-500/12 cursor-pointer">Confirm Cash</button>
                                </form>
                            @endif
                            <a href="{{ route('counter.orders.show', [$counter, $order]) }}" class="btn-ghost rounded-full py-1 px-2.5 text-xs">View</a>
                        </div>
                    </div>
                </article>
            @endforeach

            <div class="sm:col-span-2 lg:col-span-3 pt-2 cafe-pagination-sticky">
                {{ $orders->links() }}
            </div>
        </div>
    @endif

    <script>
        (function () {
            const VIEW_KEY = 'counter_orders_view';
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

            window.setCounterOrdersView = function (mode) {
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
    </script>
</x-counter.layouts.app>
