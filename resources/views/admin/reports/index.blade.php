@php
    use App\Support\Money;

    $totalOrders = (int) ($summary['orders'] ?? 0);
    $totalRevenue = (float) ($summary['revenue'] ?? 0);
    $avgOrder = (float) ($summary['average_order_value'] ?? 0);
    $totalCancelled = (int) ($summary['cancelled'] ?? 0);
    $allOrdersCount = $totalOrders + $totalCancelled;
    $completionRate = $allOrdersCount > 0 ? round(($totalOrders / $allOrdersCount) * 100, 1) : 100;

    $repRingC = 2 * M_PI * 25;
    $repRingOffset = round($repRingC * (1 - ($completionRate / 100)), 2);

    $walletCredits = (float) ($wallet['credits'] ?? 0);
    $walletDebits = (float) ($wallet['debited'] ?? $wallet['debits'] ?? 0);
    $walletHeld = (float) ($wallet['held'] ?? 0);
    $walletNet = (float) ($wallet['net'] ?? ($walletCredits - $walletDebits));

    $fromVal = (string) request('from', '');
    $toVal = (string) request('to', '');
    $counterIdVal = (string) ($filters['counter_id'] ?? request('counter_id', ''));
    $vendorIdVal = (string) ($filters['vendor_id'] ?? request('vendor_id', ''));
    $ownershipVal = (string) ($filters['ownership_type'] ?? request('ownership_type', ''));
    $paymentVal = (string) ($filters['payment_method'] ?? request('payment_method', ''));
    $serviceModeVal = (string) ($filters['service_mode'] ?? request('service_mode', ''));
    $statusVal = (string) ($filters['status'] ?? request('status', ''));
    $hasCustomDates = $fromVal !== '' || $toVal !== '';
    $hasDimensionalFilters = $counterIdVal !== '' || $vendorIdVal !== '' || $ownershipVal !== '' || $paymentVal !== '' || $serviceModeVal !== '' || $statusVal !== '';
    $hasAnyActiveFilter = $hasCustomDates || $hasDimensionalFilters;
    $preservedQuery = array_filter([
        'counter_id' => $counterIdVal !== '' ? $counterIdVal : null,
        'vendor_id' => $vendorIdVal !== '' ? $vendorIdVal : null,
        'ownership_type' => $ownershipVal !== '' ? $ownershipVal : null,
        'payment_method' => $paymentVal !== '' ? $paymentVal : null,
        'service_mode' => $serviceModeVal !== '' ? $serviceModeVal : null,
        'status' => $statusVal !== '' ? $statusVal : null,
    ], fn ($v) => $v !== null);

    $hourBlocks = [
        7 => ['label' => '7 AM', 'tag' => 'Breakfast'],
        8 => ['label' => '8 AM', 'tag' => ''],
        9 => ['label' => '9 AM', 'tag' => ''],
        10 => ['label' => '10 AM', 'tag' => 'Morning Break'],
        11 => ['label' => '11 AM', 'tag' => ''],
        12 => ['label' => '12 PM', 'tag' => 'Lunch Rush'],
        13 => ['label' => '1 PM', 'tag' => ''],
        14 => ['label' => '2 PM', 'tag' => ''],
        15 => ['label' => '3 PM', 'tag' => 'Afternoon Break'],
        16 => ['label' => '4 PM', 'tag' => ''],
        17 => ['label' => '5 PM', 'tag' => 'Evening'],
        18 => ['label' => '6 PM', 'tag' => ''],
    ];

    $byHourCol = collect($byHour);
    $maxHourRev = max(1.0, (float) ($byHourCol->max('revenue') ?: 1.0));
    $peakHourRow = $byHourCol->sortByDesc('revenue')->first();
    $peakHourLabel = $peakHourRow && ($peakHourRow['revenue'] ?? 0) > 0
        ? \Carbon\Carbon::createFromTime((int) $peakHourRow['hour'])->format('g A')
        : '12 PM';

    $dailyCol = collect($daily)->values();
    $dailyTail = $dailyCol->slice(-14)->values();
    $maxDailyRev = max(1.0, (float) ($dailyTail->max('revenue') ?: 1.0));

    $stationDots = ['#06b6d4', '#6366f1', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6', '#f97316'];
@endphp

<x-admin.layouts.app :title="__('Reports & Financial Analytics')">
    <x-admin.page-header
        eyebrow="EXECUTIVE ANALYTICS & RECONCILIATION"
        title="Reports & Financial Analytics"
        description="Audit verified revenue, fulfillment velocity, payment channels, and hybrid P&L exports."
        tone="cyan"
        :scope="'Period · ' . $label"
    >
        <x-slot:actions>
            <a class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold" href="{{ route('admin.reports', array_merge(request()->query(), ['format' => 'pdf'])) }}">
                <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export PDF</span>
            </a>
            <a class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold" href="{{ route('admin.reports', array_merge(request()->query(), ['format' => 'csv'])) }}">
                <svg class="w-3.5 h-3.5 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                <span>Export CSV</span>
            </a>
            <a class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold" href="{{ route('admin.reports', array_merge(request()->query(), ['format' => 'xlsx'])) }}">
                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Excel</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Top Executive Context Strip -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 mb-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold border border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Showing {{ $label }}</span>
            </span>
            <span class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">
                {{ number_format($allOrdersCount) }} total {{ \Illuminate\Support\Str::plural('order', $allOrdersCount) }} &middot; {{ number_format((int) ($newCustomers ?? 0)) }} new {{ \Illuminate\Support\Str::plural('student', (int) ($newCustomers ?? 0)) }}
            </span>
        </div>
    </div>

    <!-- Executive Showcase KPI Cards -->
    <div class="kpi-grid !mb-4">
        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Net Revenue</span>
                        <span class="kpi-caption">Period: {{ $label }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ Money::format($totalRevenue) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">Verified Ledger</span>
                <span class="tabular-nums">{{ Money::formatKhr($totalRevenue) }}</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Fulfilled Orders</span>
                        <span class="kpi-caption">{{ number_format($totalCancelled) }} cancelled in period</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value">{{ number_format($totalOrders) }}</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="reportFulfilGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#06B6D4"/>
                                    <stop offset="100%" stop-color="#4F46E5"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#reportFulfilGrad)" stroke-dasharray="{{ round($repRingC, 2) }}" stroke-dashoffset="{{ $repRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ (int) round($completionRate) }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">{{ $completionRate }}% Rate</span>
                <span>{{ number_format($allOrdersCount) }} total</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Average Ticket Size</span>
                        <span class="kpi-caption">Mean spend per student meal</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ Money::format($avgOrder) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-indigo">Per Order</span>
                <span class="tabular-nums">{{ Money::formatKhr($avgOrder) }}</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Wallet Credits</span>
                        <span class="kpi-caption">Digital deposits in {{ $label }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ Money::format($walletCredits) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-amber">Wallet &amp; KHQR</span>
                <span>Debited {{ Money::format($walletDebits) }}</span>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-2.5 text-xs font-medium text-rose-700 dark:text-rose-300" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Rich Sticky Filter Dock + Dimensional Filters -->
    <div class="saas-filter-hub mb-4" data-server-clear="1" data-no-more-drawer="1">
        <form method="GET" action="{{ route('admin.reports') }}" class="space-y-2.5">
            <div class="saas-filter-row reports-filter-grid">
                <div class="saas-select-wrap">
                    <select id="range" name="range" data-default-value="month" onchange="if (this.value) { const f = this.form; const fromEl = f.querySelector('[name=from]'); const toEl = f.querySelector('[name=to]'); if (fromEl) fromEl.value = ''; if (toEl) toEl.value = ''; } this.form.submit()" aria-label="Reporting Range" class="saas-select">
                        @if($hasCustomDates)
                            <option value="" selected>Custom Range</option>
                        @endif
                        @foreach (['today' => 'Today', 'week' => 'Last 7 days', 'month' => 'Last 30 days',
                                    'quarter' => 'Last 90 days', 'year' => 'Last 12 months'] as $value => $text)
                            <option value="{{ $value }}" @selected($range === $value && !$hasCustomDates)>{{ $text }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select id="ownership_type" name="ownership_type" onchange="this.form.submit()" aria-label="Ownership Model" class="saas-select">
                        <option value="">All Ownership Models</option>
                        @foreach ($ownershipTypes ?? [] as $ownershipCase)
                            <option value="{{ $ownershipCase->value }}" @selected($ownershipVal === $ownershipCase->value)>{{ $ownershipCase->label() }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select id="vendor_id" name="vendor_id" onchange="this.form.submit()" aria-label="Vendor" class="saas-select">
                        <option value="">All Vendors</option>
                        @foreach ($vendors ?? [] as $vendorOption)
                            <option value="{{ $vendorOption->id }}" @selected((string) $vendorOption->id === $vendorIdVal)>{{ $vendorOption->name }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select id="counter_id" name="counter_id" onchange="this.form.submit()" aria-label="Counter Station" class="saas-select">
                        <option value="">All Counters</option>
                        @foreach ($counters ?? [] as $counterOption)
                            <option value="{{ $counterOption->id }}" @selected((string) $counterOption->id === $counterIdVal)>{{ $counterOption->name }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select id="payment_method" name="payment_method" onchange="this.form.submit()" aria-label="Payment Method" class="saas-select">
                        <option value="">All Payments</option>
                        @foreach (\App\Models\Order::paymentMethodOptions() as $pmKey => $pmLabel)
                            <option value="{{ $pmKey }}" @selected($paymentVal === $pmKey)>{{ $pmLabel }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select id="status" name="status" onchange="this.form.submit()" aria-label="Order Status" class="saas-select">
                        <option value="">All Statuses (Completed Revenue)</option>
                        @foreach ($orderStatuses ?? [] as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected($statusVal === $statusCase->value)>{{ $statusCase->label() }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select id="service_mode" name="service_mode" onchange="this.form.submit()" aria-label="Service Mode" class="saas-select">
                        <option value="">All Service Modes</option>
                        @foreach (\App\Models\Order::serviceModeOptions() as $smKey => $smLabel)
                            <option value="{{ $smKey }}" @selected($serviceModeVal === $smKey)>{{ $smLabel }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="cafe-dr-wrap" data-date-range-picker data-auto-submit="1" data-placeholder="Date range">
                    <input type="hidden" id="from" name="from" value="{{ $fromVal }}">
                    <input type="hidden" id="to" name="to" value="{{ $toVal }}">
                    <button type="button" class="cafe-dt-trigger cafe-dr-trigger {{ $hasCustomDates ? 'is-active' : '' }}" aria-haspopup="dialog" aria-expanded="false" aria-label="Select date range">
                        <svg class="cafe-dt-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="cafe-dt-value {{ $hasCustomDates ? '' : 'is-placeholder' }}" data-dr-label>
                            @if($hasCustomDates)
                                {{ $fromVal !== '' ? \Carbon\Carbon::parse($fromVal)->format('M j, Y') : 'Start' }} – {{ $toVal !== '' ? \Carbon\Carbon::parse($toVal)->format('M j, Y') : 'End' }}
                            @else
                                Date range
                            @endif
                        </span>
                        <span class="cafe-dt-clear {{ $hasCustomDates ? 'is-visible' : '' }}" data-dr-clear role="button" tabindex="-1" aria-label="Clear date range" title="Clear date range">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </span>
                        <svg class="cafe-dt-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="saas-presets-row">
                @foreach (['today' => 'Today', 'week' => 'Last 7 days', 'month' => 'Last 30 days', 'quarter' => 'Last 90 days', 'year' => 'Last 12 months'] as $presetKey => $presetLabel)
                    <a href="{{ route('admin.reports', array_merge(['range' => $presetKey], $preservedQuery)) }}"
                       class="saas-preset-pill {{ !$hasCustomDates && $range === $presetKey ? 'is-active' : '' }}">
                        {{ $presetLabel }}
                    </a>
                @endforeach

                @if($hasAnyActiveFilter)
                    <span class="saas-inline-clear-group">
                        <span class="saas-applied-label">Applied filters</span>
                        <a href="{{ route('admin.reports', ['range' => $range]) }}" class="saas-preset-pill saas-clear-chip">Clear all</a>
                    </span>
                @endif
            </div>
        </form>
    </div>

    @if(isset($hybrid))
        <!-- Hybrid Accounting, Payment Channels, Settlements & Operations Matrix -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 mb-4 text-xs items-stretch">
            <div class="cafe-card p-4 xl:col-span-6 flex flex-col justify-between gap-3">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold" style="color: var(--color-text)">Sales Reconciliation &amp; Payment Channels</h2>
                            <p class="text-[11px]" style="color: var(--color-muted)">Net Sales = Gross Sales − Discounts − Refunds. Sandbox KHQR is isolated from real Bakong settlements.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="rounded-xl p-2.5 border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                            <span class="block text-[10.5px] font-semibold" style="color: var(--color-muted)">Gross Sales</span>
                            <strong class="text-sm tabular-nums" style="color: var(--color-text)">{{ Money::format($hybrid['gross_sales_cents']) }}</strong>
                        </div>
                        <div class="rounded-xl p-2.5 border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                            <span class="block text-[10.5px] font-semibold" style="color: var(--color-muted)">Discounts</span>
                            <strong class="text-sm tabular-nums text-amber-600 dark:text-amber-400">−{{ Money::format($hybrid['discounts_cents']) }}</strong>
                        </div>
                        <div class="rounded-xl p-2.5 border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                            <span class="block text-[10.5px] font-semibold" style="color: var(--color-muted)">Refunds</span>
                            <strong class="text-sm tabular-nums text-rose-600 dark:text-rose-400">−{{ Money::format($hybrid['refunds_cents']) }}</strong>
                        </div>
                        <div class="rounded-xl p-2.5 border border-emerald-500/25 bg-emerald-500/8">
                            <span class="block text-[10.5px] font-semibold text-emerald-700 dark:text-emerald-300">Net Sales</span>
                            <strong class="text-sm tabular-nums text-emerald-700 dark:text-emerald-300">{{ Money::format($hybrid['net_sales_cents']) }}</strong>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3 border-t border-black/8 dark:border-white/10">
                    <div>
                        <span class="block text-[10.5px]" style="color: var(--color-muted)">Wallet Collected</span>
                        <strong class="tabular-nums">{{ Money::format($hybrid['wallet_collected_cents']) }}</strong>
                    </div>
                    <div>
                        <span class="block text-[10.5px] text-emerald-700 dark:text-emerald-300">Real KHQR</span>
                        <strong class="tabular-nums text-emerald-700 dark:text-emerald-300">{{ Money::format($hybrid['khqr_real_collected_cents']) }}</strong>
                    </div>
                    <div>
                        <span class="block text-[10.5px] text-amber-700 dark:text-amber-300">Sandbox KHQR</span>
                        <strong class="tabular-nums text-amber-700 dark:text-amber-300">{{ Money::format($hybrid['khqr_sandbox_collected_cents']) }}</strong>
                    </div>
                    <div>
                        <span class="block text-[10.5px]" style="color: var(--color-muted)">Cash Collected</span>
                        <strong class="tabular-nums">{{ Money::format($hybrid['cash_collected_cents']) }}</strong>
                    </div>
                </div>
            </div>

            <div class="cafe-card p-4 xl:col-span-6 flex flex-col justify-between gap-3">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold" style="color: var(--color-text)">Hybrid Model P&amp;L, Settlements &amp; Controls</h2>
                            <p class="text-[11px]" style="color: var(--color-muted)">University counter profit plus rent/commission is separated from independent vendor sales.</p>
                        </div>
                        <a href="{{ route('admin.finance.settlements.index') }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold shrink-0">Settlements</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="rounded-xl p-2.5 border border-emerald-500/25 bg-emerald-500/8">
                            <span class="block text-[10.5px] font-semibold text-emerald-700 dark:text-emerald-300">Uni Operating Profit</span>
                            <strong class="text-sm tabular-nums text-emerald-700 dark:text-emerald-300">{{ Money::format($hybrid['university_total_operating_profit_cents']) }}</strong>
                            <span class="block text-[10px]" style="color: var(--color-muted)">Counter {{ Money::format($hybrid['university_counter_profit_cents']) }}</span>
                        </div>
                        <div class="rounded-xl p-2.5 border border-indigo-500/25 bg-indigo-500/8">
                            <span class="block text-[10.5px] font-semibold text-indigo-700 dark:text-indigo-300">Uni Rent &amp; Comm</span>
                            <strong class="text-sm tabular-nums">{{ Money::format($hybrid['university_rental_income_cents'] + $hybrid['university_commission_income_cents']) }}</strong>
                            <span class="block text-[10px]" style="color: var(--color-muted)">Rent {{ Money::format($hybrid['university_rental_income_cents']) }} &middot; Comm {{ Money::format($hybrid['university_commission_income_cents']) }}</span>
                        </div>
                        <div class="rounded-xl p-2.5 border border-cyan-500/25 bg-cyan-500/8">
                            <span class="block text-[10.5px] font-semibold text-cyan-700 dark:text-cyan-300">Vendor Sales (Sep.)</span>
                            <strong class="text-sm tabular-nums">{{ Money::format($hybrid['vendor_net_sales_cents']) }}</strong>
                            <span class="block text-[10px]" style="color: var(--color-muted)">Vendor Net {{ Money::format($hybrid['vendor_remaining_income_cents']) }}</span>
                        </div>
                        <div class="rounded-xl p-2.5 border border-amber-500/25 bg-amber-500/8">
                            <span class="block text-[10.5px] font-semibold text-amber-700 dark:text-amber-300">Open Settlements</span>
                            <strong class="text-sm tabular-nums">{{ Money::format($hybrid['outstanding_payable_cents']) }}</strong>
                            <span class="block text-[10px]" style="color: var(--color-muted)">Receivable {{ Money::format($hybrid['outstanding_receivable_cents']) }}</span>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3 border-t border-black/8 dark:border-white/10">
                    <div>
                        <span class="block text-[10.5px]" style="color: var(--color-muted)">Operating Expenses</span>
                        <strong class="tabular-nums">{{ Money::format($hybrid['total_operating_expenses_cents']) }}</strong>
                    </div>
                    <div>
                        <span class="block text-[10.5px]" style="color: var(--color-muted)">Inventory COGS / Loss</span>
                        <strong class="tabular-nums">{{ Money::format($hybrid['total_cogs_cents']) }}</strong>
                        <span class="block text-[10px]" style="color: var(--color-muted)">Waste {{ Money::format($hybrid['total_inventory_loss_cents']) }}</span>
                    </div>
                    <div>
                        <span class="block text-[10.5px]" style="color: var(--color-muted)">Low-Stock Alerts</span>
                        <a href="{{ route('admin.inventory.index') }}" class="font-bold tabular-nums hover:underline {{ $hybrid['stock_alerts_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : '' }}">{{ number_format($hybrid['stock_alerts_count']) }} items</a>
                    </div>
                    <div>
                        <span class="block text-[10.5px]" style="color: var(--color-muted)">Cash Discrepancies</span>
                        <strong class="tabular-nums {{ $hybrid['cash_discrepancy_count'] > 0 ? 'text-amber-600 dark:text-amber-400' : '' }}">{{ number_format($hybrid['cash_discrepancy_count']) }} shifts ({{ $hybrid['cash_discrepancy_net_cents'] >= 0 ? '+' : '−' }}{{ Money::format(abs($hybrid['cash_discrepancy_net_cents'])) }})</strong>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Row 3: Interactive SVG Hourly Campus Break Rush (8 cols) + Daily Revenue Pulse Area Chart (4 cols) -->
    @php
        // Build Hourly SVG coordinates (viewBox 720 x 210)
        $hSvgW = 720;
        $hPadL = 56;
        $hPadR = 16;
        $hPadT = 18;
        $hPadB = 28;
        $hPlotW = $hSvgW - $hPadL - $hPadR;
        $hPlotH = 210 - $hPadT - $hPadB;
        $hCount = count($hourBlocks);
        $hStep = $hPlotW / max(1, $hCount);
        $maxHourOrders = max(1, (int) ($byHourCol->max('orders') ?: 1));

        $hourlySeries = [];
        $revPoints = [];
        $ordPoints = [];
        $idx = 0;
        foreach ($hourBlocks as $h => $meta) {
            $hourData = $byHourCol->firstWhere('hour', $h);
            $hRev = (float) ($hourData['revenue'] ?? 0);
            $hOrders = (int) ($hourData['orders'] ?? 0);
            $cx = round($hPadL + ($idx + 0.5) * $hStep, 1);
            $revRatio = $maxHourRev > 0 ? ($hRev / $maxHourRev) : 0;
            $ordRatio = $maxHourOrders > 0 ? ($hOrders / $maxHourOrders) : 0;
            $revY = round($hPadT + $hPlotH - ($revRatio * $hPlotH), 1);
            $ordY = round($hPadT + $hPlotH - ($ordRatio * $hPlotH), 1);

            $revPoints[] = [$cx, $revY];
            $ordPoints[] = [$cx, $ordY];
            $hourlySeries[] = [
                'hour' => $h,
                'label' => $meta['label'],
                'tag' => $meta['tag'],
                'rev' => $hRev,
                'revFormatted' => Money::format($hRev),
                'orders' => $hOrders,
                'cx' => $cx,
                'revY' => $revY,
                'ordY' => $ordY,
                'barX' => round($cx - 14, 1),
                'revBarH' => max(4, round($revRatio * $hPlotH, 1)),
                'ordBarH' => max(4, round($ordRatio * $hPlotH, 1)),
                'isPeak' => $h === 12 || ($hRev > 0 && $hRev >= $maxHourRev),
            ];
            $idx++;
        }

        $smoothPath = function (array $pts): string {
            if (count($pts) < 2) return '';
            $d = "M {$pts[0][0]} {$pts[0][1]}";
            for ($i = 0; $i < count($pts) - 1; $i++) {
                $p0 = $pts[$i];
                $p1 = $pts[$i + 1];
                $mx = round(($p0[0] + $p1[0]) / 2, 1);
                $d .= " C {$mx} {$p0[1]}, {$mx} {$p1[1]}, {$p1[0]} {$p1[1]}";
            }
            return $d;
        };

        $revLineD = $smoothPath($revPoints);
        $ordLineD = $smoothPath($ordPoints);
        $baseY = $hPadT + $hPlotH;
        $revAreaD = $revLineD !== '' ? "{$revLineD} L {$revPoints[count($revPoints)-1][0]} {$baseY} L {$revPoints[0][0]} {$baseY} Z" : '';
        $ordAreaD = $ordLineD !== '' ? "{$ordLineD} L {$ordPoints[count($ordPoints)-1][0]} {$baseY} L {$ordPoints[0][0]} {$baseY} Z" : '';

        // Build Daily Revenue Pulse SVG coordinates (viewBox 360 x 128)
        $dPts = [];
        $dMeta = [];
        $dCount = max(1, $dailyTail->count());
        $dPadX = 10;
        $dPadT = 14;
        $dPadB = 18;
        $dPlotW = 360 - ($dPadX * 2);
        $dPlotH = 128 - $dPadT - $dPadB;
        foreach ($dailyTail as $dIdx => $dayRow) {
            $dRev = (float) ($dayRow['revenue'] ?? 0);
            $dOrders = (int) ($dayRow['orders'] ?? 0);
            $dx = $dCount > 1 ? round($dPadX + ($dIdx / ($dCount - 1)) * $dPlotW, 1) : 180;
            $dy = round($dPadT + $dPlotH - (($maxDailyRev > 0 ? ($dRev / $maxDailyRev) : 0) * $dPlotH), 1);
            $dPts[] = [$dx, $dy];
            $dMeta[] = [
                'x' => $dx,
                'y' => $dy,
                'label' => \Carbon\Carbon::parse($dayRow['day'] ?? now())->format('M j'),
                'rev' => Money::format($dRev),
                'orders' => $dOrders,
            ];
        }
        $dailyLineD = $smoothPath($dPts);
        $dailyBaseY = $dPadT + $dPlotH;
        $dailyAreaD = $dailyLineD !== '' ? "{$dailyLineD} L {$dPts[count($dPts)-1][0]} {$dailyBaseY} L {$dPts[0][0]} {$dailyBaseY} Z" : '';
    @endphp

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 mb-4">
        <!-- Hourly Break Rush SVG Visualization -->
        <div class="cafe-card p-4 xl:col-span-8 flex flex-col justify-between relative">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 mb-3">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-xl bg-cyan-500/12 border border-cyan-500/20 text-cyan-600 dark:text-cyan-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-bold" style="color: var(--color-text)">Campus Break Rush &amp; Hourly Demand</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-cyan-500/12 text-cyan-700 dark:text-cyan-300 border border-cyan-500/25">
                                Peak: {{ $peakHourLabel }}
                            </span>
                        </div>
                        <p class="text-xs mt-0.5" style="color: var(--color-muted)">Hover any hour to inspect revenue &amp; order volume across university breaks</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
                    <div id="hourlyReadout" class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 tabular-nums">
                        <span>Peak {{ $peakHourLabel }}</span>
                        <span>&middot;</span>
                        <span>{{ Money::format($peakHourRow['revenue'] ?? 0) }}</span>
                    </div>
                    <div class="inline-flex items-center p-0.5 rounded-full border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)" role="group" aria-label="Hourly chart metric">
                        <button type="button" data-hour-metric="revenue" onclick="setHourlyMetric('revenue')" class="hour-metric-btn px-2.5 py-1 rounded-full text-[11px] font-semibold transition-all cursor-pointer bg-white dark:bg-white/15 text-slate-900 dark:text-white shadow-xs">Revenue</button>
                        <button type="button" data-hour-metric="orders" onclick="setHourlyMetric('orders')" class="hour-metric-btn px-2.5 py-1 rounded-full text-[11px] font-semibold transition-all cursor-pointer text-slate-500 dark:text-slate-400">Orders</button>
                    </div>
                </div>
            </div>

            <div class="relative w-full">
                <svg id="hourlyRushSvg" viewBox="0 0 720 210" class="w-full h-56 overflow-visible" role="img" aria-label="Hourly revenue and order distribution chart">
                    <defs>
                        <linearGradient id="rushBarGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#6366F1" stop-opacity="0.88"/>
                            <stop offset="100%" stop-color="#4F46E5" stop-opacity="0.28"/>
                        </linearGradient>
                        <linearGradient id="rushPeakBarGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#06B6D4"/>
                            <stop offset="100%" stop-color="#4F46E5" stop-opacity="0.72"/>
                        </linearGradient>
                        <linearGradient id="rushAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#06B6D4" stop-opacity="0.26"/>
                            <stop offset="100%" stop-color="#4F46E5" stop-opacity="0.0"/>
                        </linearGradient>
                    </defs>

                    <!-- Y-Axis Gridlines & Labels -->
                    @foreach ([0, 0.5, 1] as $tickRatio)
                        @php
                            $tickY = round($hPadT + $hPlotH - ($tickRatio * $hPlotH), 1);
                            $tickRevLabel = $tickRatio === 0 ? '$0' : Money::format($maxHourRev * $tickRatio);
                            $tickOrdLabel = $tickRatio === 0 ? '0' : (string) round($maxHourOrders * $tickRatio);
                        @endphp
                        <line x1="{{ $hPadL }}" y1="{{ $tickY }}" x2="{{ $hSvgW - $hPadR }}" y2="{{ $tickY }}"
                              stroke="currentColor" stroke-opacity="{{ $tickRatio === 0 ? '0.16' : '0.09' }}"
                              @if($tickRatio > 0) stroke-dasharray="4 4" @endif />
                        <text x="{{ $hPadL - 8 }}" y="{{ $tickY + 3.5 }}" text-anchor="end" fill="currentColor" fill-opacity="0.55" font-size="10" font-weight="600"
                              class="tabular-nums hourly-y-tick" data-rev-label="{{ $tickRevLabel }}" data-ord-label="{{ $tickOrdLabel }}">
                            {{ $tickRevLabel }}
                        </text>
                    @endforeach

                    <!-- Smooth Trend Area + Curve -->
                    @if($revAreaD !== '')
                        <path id="hourlyAreaPath" d="{{ $revAreaD }}" data-rev-d="{{ $revAreaD }}" data-ord-d="{{ $ordAreaD }}" fill="url(#rushAreaGrad)" />
                        <path id="hourlyLinePath" d="{{ $revLineD }}" data-rev-d="{{ $revLineD }}" data-ord-d="{{ $ordLineD }}" fill="none" stroke="#22D3EE" stroke-width="2.2" stroke-linecap="round" />
                    @endif

                    <!-- Hourly Columns, Dots & X-Axis Labels -->
                    @foreach ($hourlySeries as $col)
                        <g class="hourly-col-group cursor-pointer"
                           data-label="{{ $col['label'] }}"
                           data-tag="{{ $col['tag'] }}"
                           data-rev="{{ $col['revFormatted'] }}"
                           data-orders="{{ $col['orders'] }}">
                            <rect x="{{ $col['barX'] }}"
                                  y="{{ $col['revY'] }}"
                                  width="28"
                                  height="{{ $col['revBarH'] }}"
                                  rx="7"
                                  class="hourly-bar transition-all duration-200"
                                  data-rev-y="{{ $col['revY'] }}"
                                  data-rev-h="{{ $col['revBarH'] }}"
                                  data-ord-y="{{ $col['ordY'] }}"
                                  data-ord-h="{{ $col['ordBarH'] }}"
                                  fill="{{ $col['isPeak'] ? 'url(#rushPeakBarGrad)' : 'url(#rushBarGrad)' }}" />

                            <circle cx="{{ $col['cx'] }}" cy="{{ $col['revY'] }}" r="{{ $col['isPeak'] ? 4.5 : 3.2 }}"
                                    class="hourly-dot transition-all duration-200"
                                    data-rev-y="{{ $col['revY'] }}"
                                    data-ord-y="{{ $col['ordY'] }}"
                                    fill="{{ $col['isPeak'] ? '#22D3EE' : '#818CF8' }}"
                                    stroke="#0F172A" stroke-width="1.5" />

                            <text x="{{ $col['cx'] }}" y="{{ $baseY + 18 }}" text-anchor="middle"
                                  fill="{{ $col['isPeak'] ? '#06B6D4' : 'currentColor' }}"
                                  fill-opacity="{{ $col['isPeak'] ? '1' : '0.58' }}"
                                  font-size="10" font-weight="{{ $col['isPeak'] ? '700' : '500' }}">
                                {{ $col['label'] }}
                            </text>

                            <!-- Generous Invisible Hover Hitbox -->
                            <rect x="{{ $col['cx'] - ($hStep / 2) }}" y="{{ $hPadT }}" width="{{ $hStep }}" height="{{ $hPlotH + 22 }}" fill="transparent" />
                        </g>
                    @endforeach
                </svg>
            </div>
        </div>

        <!-- Daily Revenue Pulse SVG Area Chart -->
        <div class="cafe-card p-4 xl:col-span-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/12 border border-emerald-500/20 text-emerald-600 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </span>
                        <h3 class="text-base font-bold truncate" style="color: var(--color-text)">Daily Revenue Pulse</h3>
                    </div>
                    <span id="dailyPulseReadout" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 tabular-nums shrink-0">
                        {{ $dailyTail->count() }}d trend
                    </span>
                </div>
                <p class="text-xs mb-2.5" style="color: var(--color-muted)">Revenue per day &middot; hover points to inspect settlement momentum</p>

                @if(count($dPts) >= 2)
                    <svg viewBox="0 0 360 128" class="w-full h-32 overflow-visible" role="img" aria-label="Daily revenue area chart">
                        <defs>
                            <linearGradient id="dailyPulseGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10B981" stop-opacity="0.38"/>
                                <stop offset="100%" stop-color="#10B981" stop-opacity="0.0"/>
                            </linearGradient>
                        </defs>
                        <line x1="{{ $dPadX }}" y1="{{ $dailyBaseY }}" x2="{{ 360 - $dPadX }}" y2="{{ $dailyBaseY }}" stroke="currentColor" stroke-opacity="0.12" />
                        <line x1="{{ $dPadX }}" y1="{{ round($dPadT + ($dPlotH / 2), 1) }}" x2="{{ 360 - $dPadX }}" y2="{{ round($dPadT + ($dPlotH / 2), 1) }}" stroke="currentColor" stroke-opacity="0.08" stroke-dasharray="3 3" />

                        <path d="{{ $dailyAreaD }}" fill="url(#dailyPulseGrad)" />
                        <path d="{{ $dailyLineD }}" fill="none" stroke="#10B981" stroke-width="2.5" stroke-linecap="round" />

                        @foreach($dMeta as $pt)
                            <g class="daily-pulse-pt cursor-pointer" data-label="{{ $pt['label'] }}" data-rev="{{ $pt['rev'] }}" data-orders="{{ $pt['orders'] }}">
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="3.5" fill="#10B981" stroke="#0F172A" stroke-width="1.4" class="transition-transform duration-150" />
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="12" fill="transparent" />
                            </g>
                        @endforeach

                        <text x="{{ $dPadX }}" y="124" font-size="9.5" fill="currentColor" fill-opacity="0.55">{{ $dMeta[0]['label'] ?? '' }}</text>
                        <text x="180" y="124" text-anchor="middle" font-size="9.5" fill="currentColor" fill-opacity="0.55">{{ $dMeta[(int) floor(count($dMeta) / 2)]['label'] ?? '' }}</text>
                        <text x="{{ 360 - $dPadX }}" y="124" text-anchor="end" font-size="9.5" fill="currentColor" fill-opacity="0.55">{{ $dMeta[count($dMeta) - 1]['label'] ?? '' }}</text>
                    </svg>
                @else
                    <p class="text-xs py-8 text-center" style="color: var(--color-muted)">No daily trading records yet.</p>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3 pt-4 mt-3 border-t border-black/8 dark:border-white/10">
                <div class="p-3 rounded-xl border border-black/6 dark:border-white/8" style="background: var(--color-surface-sunken)">
                    <span class="text-[10px] font-bold uppercase tracking-wider block" style="color: var(--color-muted)">New Students</span>
                    <span class="text-lg font-extrabold mt-0.5 block tabular-nums" style="color: var(--color-text)">{{ number_format((int) ($newCustomers ?? 0)) }}</span>
                </div>
                <div class="p-3 rounded-xl border border-black/6 dark:border-white/8" style="background: var(--color-surface-sunken)">
                    <span class="text-[10px] font-bold uppercase tracking-wider block" style="color: var(--color-muted)">Net Wallet Flow</span>
                    <span class="text-lg font-extrabold mt-0.5 block tabular-nums {{ $walletNet >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        {{ $walletNet >= 0 ? '+' : '' }}{{ Money::format($walletNet) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            window.setHourlyMetric = function (metric) {
                const isOrd = metric === 'orders';
                document.querySelectorAll('.hour-metric-btn').forEach((btn) => {
                    const active = btn.dataset.hourMetric === metric;
                    btn.className = 'hour-metric-btn px-2.5 py-1 rounded-full text-[11px] font-semibold transition-all cursor-pointer ' +
                        (active
                            ? 'bg-white dark:bg-white/15 text-slate-900 dark:text-white shadow-xs'
                            : 'text-slate-500 dark:text-slate-400');
                });

                document.querySelectorAll('.hourly-y-tick').forEach((el) => {
                    el.textContent = isOrd ? el.dataset.ordLabel : el.dataset.revLabel;
                });

                const area = document.getElementById('hourlyAreaPath');
                const line = document.getElementById('hourlyLinePath');
                if (area) area.setAttribute('d', isOrd ? area.dataset.ordD : area.dataset.revD);
                if (line) line.setAttribute('d', isOrd ? line.dataset.ordD : line.dataset.revD);

                document.querySelectorAll('.hourly-bar').forEach((bar) => {
                    bar.setAttribute('y', isOrd ? bar.dataset.ordY : bar.dataset.revY);
                    bar.setAttribute('height', isOrd ? bar.dataset.ordH : bar.dataset.revH);
                });

                document.querySelectorAll('.hourly-dot').forEach((dot) => {
                    dot.setAttribute('cy', isOrd ? dot.dataset.ordY : dot.dataset.revY);
                });
            };

            const readout = document.getElementById('hourlyReadout');
            document.querySelectorAll('.hourly-col-group').forEach((grp) => {
                grp.addEventListener('mouseenter', () => {
                    if (!readout) return;
                    const tag = grp.dataset.tag ? ' · ' + grp.dataset.tag : '';
                    readout.textContent = `${grp.dataset.label}${tag} · ${grp.dataset.rev} · ${grp.dataset.orders} orders`;
                });
            });

            const pulseReadout = document.getElementById('dailyPulseReadout');
            document.querySelectorAll('.daily-pulse-pt').forEach((pt) => {
                pt.addEventListener('mouseenter', () => {
                    if (!pulseReadout) return;
                    pulseReadout.textContent = `${pt.dataset.label}: ${pt.dataset.rev} (${pt.dataset.orders})`;
                });
            });
        })();
    </script>

    <!-- Row 4: Sales by Counter (6 cols) + Top Selling Dishes (6 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4">
        <!-- Sales by Counter -->
        <div class="cafe-card p-4 lg:col-span-6 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-indigo-500/12 border border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M4 10V7a1 1 0 011-1h14a1 1 0 011 1v3M5 10v9a1 1 0 001 1h12a1 1 0 001-1v-9M9 20v-5a1 1 0 011-1h4a1 1 0 011 1v5"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold truncate" style="color: var(--color-text)">Sales by counter</h3>
                        <p class="text-xs truncate" style="color: var(--color-muted)">Revenue contribution and order share per station</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 tabular-nums shrink-0" style="color: var(--color-muted)">
                    {{ count($byCounter) }} {{ \Illuminate\Support\Str::plural('station', count($byCounter)) }}
                </span>
            </div>

            @if(empty($byCounter))
                <div class="py-8 text-center rounded-2xl border border-dashed border-black/10 dark:border-white/10 my-auto">
                    <p class="text-xs font-semibold" style="color: var(--color-muted)">No counter sales recorded in this period.</p>
                </div>
            @else
                <div class="cafe-table-scroll cafe-scroll rounded-xl border border-black/8 dark:border-white/10 overflow-hidden">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-black/8 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                <th class="px-3.5 py-2.5 font-bold">Counter Station</th>
                                <th class="px-3 py-2.5 font-bold text-right">Orders</th>
                                <th class="px-3 py-2.5 font-bold text-right">Share</th>
                                <th class="px-3.5 py-2.5 font-bold text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($byCounter as $cIdx => $row)
                                @php
                                    $sharePct = min(100, max(0, (float) ($row['share'] ?? 0)));
                                    $dotColor = $stationDots[$cIdx % count($stationDots)];
                                @endphp
                                <tr class="hover:bg-black/[0.025] dark:hover:bg-white/[0.03] transition-colors">
                                    <td class="px-3.5 py-2.5 font-bold" style="color: var(--color-text)">
                                        <span class="inline-flex items-center gap-2.5">
                                            <span class="w-6 h-6 rounded-lg inline-flex items-center justify-center shrink-0" style="background: {{ $dotColor }}1A; color: {{ $dotColor }}; border: 1px solid {{ $dotColor }}33;">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                            </span>
                                            <span class="truncate">{{ $row['name'] }}</span>
                                        </span>
                                        @if(($row['ownership_type'] ?? 'university_owned') === 'vendor_operated')
                                            <span class="block text-[10px] font-medium pl-8 text-indigo-600 dark:text-indigo-400">Vendor: {{ $row['vendor_name'] ?? 'Independent' }}</span>
                                        @else
                                            <span class="block text-[10px] font-medium pl-8" style="color: var(--color-muted)">University Owned</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-bold text-indigo-600 dark:text-indigo-300 tabular-nums">{{ number_format($row['orders']) }}</td>
                                    <td class="px-3 py-2.5 text-right">
                                        <div class="inline-flex items-center justify-end gap-2 w-full max-w-[110px]">
                                            <div class="flex-1 h-1.5 rounded-full bg-black/8 dark:bg-white/10 overflow-hidden">
                                                <div class="h-full rounded-full bg-gradient-to-r from-cyan-500 to-indigo-500" style="width: {{ $sharePct }}%;"></div>
                                            </div>
                                            <span class="font-semibold tabular-nums w-10 text-right" style="color: var(--color-text)">{{ number_format($sharePct, 1) }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <span class="font-bold text-cyan-700 dark:text-cyan-400">{{ Money::format($row['revenue']) }}</span>
                                        <span class="text-[10px] block" style="color: var(--color-muted)">{{ Money::formatKhr($row['revenue']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Top Selling Dishes -->
        <div class="cafe-card p-4 lg:col-span-6 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-amber-500/12 border border-amber-500/20 text-amber-600 dark:text-amber-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold truncate" style="color: var(--color-text)">Top Selling Dishes</h3>
                        <p class="text-xs truncate" style="color: var(--color-muted)">Best performing menu items ranked by revenue &amp; volume</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 tabular-nums shrink-0" style="color: var(--color-muted)">
                    Top {{ count($topItems) }}
                </span>
            </div>

            @if(empty($topItems))
                <div class="py-8 text-center rounded-2xl border border-dashed border-black/10 dark:border-white/10 my-auto">
                    <p class="text-xs font-semibold" style="color: var(--color-muted)">No dishes sold in this period.</p>
                </div>
            @else
                <div class="cafe-table-scroll cafe-scroll rounded-xl border border-black/8 dark:border-white/10 overflow-hidden">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-black/8 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                <th class="px-3.5 py-2.5 font-bold">Dish</th>
                                <th class="px-3 py-2.5 font-bold text-right">Qty Sold</th>
                                <th class="px-3.5 py-2.5 font-bold text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($topItems as $idx => $item)
                                <tr class="hover:bg-black/[0.025] dark:hover:bg-white/[0.03] transition-colors">
                                    <td class="px-3.5 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-6 h-6 rounded-lg inline-flex items-center justify-center text-[10px] font-extrabold shrink-0 {{ $idx === 0 ? 'bg-amber-500/18 text-amber-700 dark:text-amber-300 border border-amber-500/30' : ($idx < 3 ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25' : 'bg-black/5 dark:bg-white/8') }}" style="{{ $idx < 3 ? '' : 'color: var(--color-muted);' }}">
                                                #{{ $idx + 1 }}
                                            </span>
                                            <span class="font-bold truncate" style="color: var(--color-text)">{{ $item['name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 tabular-nums">
                                            {{ number_format($item['quantity']) }}
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ Money::format($item['revenue']) }}</span>
                                        <span class="text-[10px] block" style="color: var(--color-muted)">{{ Money::formatKhr($item['revenue']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Row 5: Sales by Category (8 cols) + Cancellations & Held in Wallets Stack (4 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <!-- Sales by Category -->
        <div class="cafe-card p-4 xl:col-span-8 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-emerald-500/12 border border-emerald-500/20 text-emerald-600 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold truncate" style="color: var(--color-text)">Sales by category</h3>
                        <p class="text-xs truncate" style="color: var(--color-muted)">Menu taxonomy performance across completed orders</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 tabular-nums shrink-0" style="color: var(--color-muted)">
                    {{ count($byCategory) }} {{ \Illuminate\Support\Str::plural('category', count($byCategory)) }}
                </span>
            </div>

            @if(empty($byCategory))
                <div class="py-8 text-center rounded-2xl border border-dashed border-black/10 dark:border-white/10 my-auto">
                    <p class="text-xs font-semibold" style="color: var(--color-muted)">No category sales recorded in this period.</p>
                </div>
            @else
                <div class="cafe-table-scroll cafe-scroll rounded-xl border border-black/8 dark:border-white/10 overflow-hidden">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-black/8 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                <th class="px-3.5 py-2.5 font-bold">Category</th>
                                <th class="px-3 py-2.5 font-bold text-right">Qty</th>
                                <th class="px-3 py-2.5 font-bold text-right">Share</th>
                                <th class="px-3.5 py-2.5 font-bold text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($byCategory as $row)
                                @php $catShare = min(100, max(0, (float) ($row['share'] ?? 0))); @endphp
                                <tr class="hover:bg-black/[0.025] dark:hover:bg-white/[0.03] transition-colors">
                                    <td class="px-3.5 py-2.5 font-bold" style="color: var(--color-text)">
                                        <span class="inline-flex items-center gap-2.5">
                                            <span class="w-6 h-6 rounded-lg bg-emerald-500/12 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                            </span>
                                            <span>{{ $row['name'] }}</span>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 tabular-nums">
                                            {{ number_format($row['quantity']) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right min-w-[140px]">
                                        <div class="inline-flex items-center justify-end gap-2.5 w-full max-w-[165px]">
                                            <div class="flex-1 h-1.5 rounded-full bg-black/8 dark:bg-white/10 overflow-hidden">
                                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-cyan-500" style="width: {{ $catShare }}%;"></div>
                                            </div>
                                            <span class="font-semibold tabular-nums w-11 text-right" style="color: var(--color-text)">{{ number_format($catShare, 1) }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <span class="font-bold text-cyan-700 dark:text-cyan-400">{{ Money::format($row['revenue']) }}</span>
                                        <span class="text-[10px] block" style="color: var(--color-muted)">{{ Money::formatKhr($row['revenue']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Risk & Wallet Audit Stack -->
        <div class="xl:col-span-4 flex flex-col gap-4">
            <!-- Cancellations -->
            @php $cancelPct = min(100, max(0, (float) ($summary['cancel_rate'] ?? 0))); @endphp
            <div class="cafe-card p-4 flex-1 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-rose-500/12 border border-rose-500/20 text-rose-600 dark:text-rose-300 inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <h3 class="text-base font-bold" style="color: var(--color-text)">Cancellations</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $cancelPct <= 5 ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' : 'bg-rose-500/12 text-rose-700 dark:text-rose-300' }}">
                            {{ $cancelPct <= 5 ? 'Healthy' : 'Elevated' }}
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2.5 mb-2.5">
                        <span class="text-3xl font-black text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($cancelPct, 1) }}%</span>
                        <span class="text-xs font-medium" style="color: var(--color-muted)">
                            {{ number_format($summary['cancelled']) }} of {{ number_format($summary['total']) }} orders cancelled
                        </span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-black/8 dark:bg-white/10 overflow-hidden mb-2.5">
                        <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-rose-500" style="width: {{ $cancelPct }}%;"></div>
                    </div>
                </div>
                <p class="text-xs m-0" style="color: var(--color-muted)">Reflects dropped orders and automatically refunded Campus Wallet balances.</p>
            </div>

            <!-- Held in wallets -->
            <div class="cafe-card p-4 flex-1 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-indigo-500/12 border border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            </span>
                            <h3 class="text-base font-bold" style="color: var(--color-text)">Held in wallets</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300">
                            Live Float
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2.5 mb-2.5">
                        <span class="text-3xl font-black text-indigo-600 dark:text-indigo-300 tabular-nums">{{ Money::format($walletHeld) }}</span>
                        <span class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">{{ Money::formatKhr($walletHeld) }}</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 pt-2.5 border-t border-black/8 dark:border-white/10 text-xs">
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-wider" style="color: var(--color-muted)">Period Credits</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">+{{ Money::format($walletCredits) }}</span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-wider" style="color: var(--color-muted)">Period Debits</span>
                        <span class="font-bold text-rose-600 dark:text-rose-400 tabular-nums">-{{ Money::format($walletDebits) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin.layouts.app>
