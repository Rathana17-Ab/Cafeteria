@php
    /**
     * Money arrives from the analytics layer in minor units (cents) so the
     * service stays free of presentation concerns. Format at the edge.
     */
    $formatMoney = static fn (float $cents): string => \App\Support\Money::format($cents);
@endphp

<div
    class="analytics"
    data-analytics-root
    data-analytics-url="{{ route('admin.analytics') }}"
    data-analytics-series="{{ json_encode($series, JSON_THROW_ON_ERROR) }}"
>
    <div class="flex flex-wrap items-start justify-between gap-3 mb-1">
        <div class="min-w-0">
            <h3 class="section-heading">Revenue Drill-down</h3>
            <p class="text-xs mt-0.5" data-analytics-subtitle style="color: var(--color-muted)">
                {{ $series['subtitle'] }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="level-pill" data-analytics-level>{{ ucfirst($series['level']) }} view</span>
            <span class="text-xs flex items-center gap-1.5" style="color: var(--color-muted)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5M12 7.5v.01"/>
                </svg>
                Click to drill down
            </span>
        </div>
    </div>

    {{-- Breadcrumb: year -> month -> week --}}
    <nav class="flex items-center gap-1.5 mt-3 mb-1 text-xs" data-analytics-crumb aria-label="Drill-down path">
        <button type="button" data-analytics-crumb-root class="crumb is-active">{{ $series['year'] }}</button>
    </nav>

    {{-- Period totals, refreshed on every drill-down --}}
    <dl class="grid grid-cols-3 gap-3 my-3">
        @foreach ([
            ['label' => 'Revenue', 'key' => 'revenue', 'money' => true],
            ['label' => 'Orders', 'key' => 'orders', 'money' => false],
            ['label' => 'Avg order', 'key' => 'average_order_value', 'money' => true],
        ] as $tile)
            <div class="period-tile">
                <dt class="text-[0.6875rem]" style="color: var(--color-muted)">{{ $tile['label'] }}</dt>
                <dd class="period-value" data-analytics-total="{{ $tile['key'] }}">
                    {{ $tile['money'] ? $formatMoney($series[$tile['key']]) : number_format($series[$tile['key']]) }}
                </dd>
            </div>
        @endforeach
    </dl>

    <div class="chart-frame" data-analytics-chart style="height: 260px">
        {{-- Server-rendered first level: the chart is meaningful before any JS runs. --}}
        @include('admin.partials.analytics-bars', ['series' => $series, 'formatMoney' => $formatMoney])
    </div>

    <div class="flex items-center gap-4 mt-3 pt-3 flex-wrap" style="border-top: 1px solid var(--color-border-subtle)">
        <span class="legend-item">
            <span class="legend-swatch" style="background: var(--color-indigo)"></span> Revenue
        </span>
        <span class="legend-item">
            <span class="legend-line" style="background: var(--color-amber)"></span> Orders
        </span>
        <span class="ml-auto text-xs" style="color: var(--color-muted)">
            Avg <strong data-analytics-average style="color: var(--color-text)">{{ $formatMoney($series['average_order_value']) }}</strong>/order
        </span>
    </div>

    {{-- Screen-reader equivalent, and the no-JS fallback. --}}
    <table class="sr-only" data-analytics-table>
        <caption data-analytics-caption>{{ $series['title'] }}</caption>
        <thead><tr><th scope="col">Period</th><th scope="col">Revenue</th><th scope="col">Orders</th></tr></thead>
        <tbody data-analytics-table-body>
            @foreach ($series['months'] as $month)
                <tr>
                    <th scope="row">{{ $month['label'] }}</th>
                    <td>{{ $formatMoney($month['revenue']) }}</td>
                    <td>{{ number_format($month['orders']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
