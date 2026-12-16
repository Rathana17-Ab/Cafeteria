@php
    /**
     * Server-rendered bar chart for the first drill-down level.
     *
     * Intentionally dependency-free and geometry-only: the interactive
     * renderer in resources/js/admin/drilldown.js takes over from here, so
     * this must stay a pure function of $series.
     */
    $width = 720;
    $height = 260;
    $padTop = 16;
    $padBottom = 28;
    $padLeft = 52;
    $padRight = 44;

    $bars = $series['months'];
    $plotW = $width - $padLeft - $padRight;
    $plotH = $height - $padTop - $padBottom;

    $maxRevenue = max(1, max(array_column($bars, 'revenue')));
    $maxOrders = max(1, max(array_column($bars, 'orders')));
    $slot = $plotW / max(1, count($bars));
    $barW = max(6.0, $slot * 0.52);

    // Orders ride a second axis so a low-volume month still reads as a trend.
    $points = [];
    foreach ($bars as $i => $bar) {
        $cx = $padLeft + ($slot * $i) + ($slot / 2);
        $barH = ($bar['revenue'] / $maxRevenue) * $plotH;
        $points[] = [
            'x' => $cx,
            'y' => $padTop + $plotH - ($bar['orders'] / $maxOrders) * $plotH,
            'barH' => $barH,
            'barY' => $padTop + $plotH - $barH,
            'label' => $bar['short'],
        ];
    }
    $linePath = 'M '.implode(' L ', array_map(
        static fn (array $p): string => round($p['x'], 1).' '.round($p['y'], 1),
        $points
    ));

    $gridSteps = 4;
@endphp

<svg viewBox="0 0 {{ $width }} {{ $height }}" class="w-full h-full" role="img"
     aria-label="{{ $series['title'] }} — {{ count($bars) }} periods"
     preserveAspectRatio="xMidYMid meet">
    <defs>
        <linearGradient id="barFill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#6366F1"/>
            <stop offset="100%" stop-color="rgba(99,102,241,0.3)"/>
        </linearGradient>
        <linearGradient id="barFillActive" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#06B6D4"/>
            <stop offset="100%" stop-color="rgba(6,182,212,0.3)"/>
        </linearGradient>
        <filter id="barGlow" x="-40%" y="-40%" width="180%" height="180%">
            <feGaussianBlur stdDeviation="4" result="blur"/>
            <feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>
        </filter>
    </defs>

    {{-- Horizontal gridlines with revenue labels --}}
    @for ($i = 0; $i <= $gridSteps; $i++)
        @php
            $y = $padTop + ($plotH / $gridSteps) * $i;
            $value = $maxRevenue * (1 - $i / $gridSteps);
        @endphp
        <line class="chart-grid-line" x1="{{ $padLeft }}" y1="{{ round($y, 1) }}" x2="{{ $width - $padRight }}" y2="{{ round($y, 1) }}"
              stroke-width="1"/>
        <text class="chart-axis-label" x="{{ $padLeft - 8 }}" y="{{ round($y + 3, 1) }}" text-anchor="end"
              font-size="11">
            {{ $formatMoney($value) }}
        </text>
    @endfor

    {{-- Bars --}}
    @foreach ($points as $i => $point)
        <g class="bar-group" data-analytics-bar="{{ $bars[$i]['key'] }}"
           tabindex="0" role="button"
           aria-label="{{ $bars[$i]['label'] }}: {{ $formatMoney($bars[$i]['revenue']) }}, {{ $bars[$i]['orders'] }} orders">
            <rect x="{{ round($point['x'] - ($barW / 2), 1) }}" y="{{ round($point['barY'], 1) }}"
                  width="{{ round($barW, 1) }}" height="{{ round(max(1.5, $point['barH']), 1) }}"
                  rx="6" fill="url(#barFill)"/>
            <rect class="bar-active" x="{{ round($point['x'] - ($barW / 2), 1) }}" y="{{ round($point['barY'], 1) }}"
                  width="{{ round($barW, 1) }}" height="{{ round(max(1.5, $point['barH']), 1) }}"
                  rx="6" fill="url(#barFillActive)" filter="url(#barGlow)" opacity="0"/>
            <text class="chart-axis-label" x="{{ round($point['x'], 1) }}" y="{{ $height - 10 }}" text-anchor="middle"
                  font-size="11">{{ $point['label'] }}</text>
        </g>
    @endforeach

    {{-- Orders overlay --}}
    <path class="chart-line" d="{{ $linePath }}"/>
    @foreach ($points as $point)
        <circle class="chart-line-point" cx="{{ round($point['x'], 1) }}" cy="{{ round($point['y'], 1) }}" r="3"
                fill="#F59E0B" stroke="none"/>
    @endforeach
</svg>
