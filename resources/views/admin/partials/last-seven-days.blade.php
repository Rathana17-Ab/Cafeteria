@php
    /**
     * Trailing 7-day revenue. Sits in the short-cards row beside Quick
     * Actions and Categories.
     */
    $maxRevenue = (float) $dailyRevenue->max('revenue');
    $scale = $maxRevenue > 0 ? $maxRevenue : 1;
@endphp

<div class="cafe-card p-5 flex flex-col justify-between h-full">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="section-heading">Last 7 Days</h3>
            <p class="section-subtitle mt-0.5">Completed orders</p>
        </div>
        <div class="text-right">
            <p class="font-display text-base font-bold leading-none" style="color: var(--color-text)">{{\App\Support\Money::format($dailyRevenueTotal)}}</p>
            <p class="text-[10px] mt-0.5" style="color: var(--color-muted)">7-day total</p>
        </div>
    </div>

    <div class="flex-1 flex flex-col justify-between">
        <div class="flex items-end gap-2 h-[148px] my-auto">
            @for ($i = 6; $i >= 0; $i--)
                @php
                    $date = now()->subDays($i);
                    $day = $dailyRevenue->get($date->format('Y-m-d'));
                    $revenue = (float) ($day['revenue'] ?? 0);
                    $orderCount = (int) ($day['orders'] ?? 0);
                    $height = $revenue > 0 ? max(6.0, round(($revenue / $scale) * 100, 1)) : 6.0;
                    $isToday = $i === 0;
                @endphp
                <div class="flex-1 h-full flex flex-col justify-end items-center gap-1.5 group relative">
                    {{-- Tooltip on hover --}}
                    <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block z-20 pointer-events-none">
                        <div class="px-2.5 py-1.5 rounded-lg text-[11px] font-medium whitespace-nowrap shadow-xl"
                             style="background: var(--color-header-bg); backdrop-filter: blur(16px); border: 1px solid var(--color-border); color: var(--color-text)">
                            <span class="font-bold">{{\App\Support\Money::format($revenue)}}</span> · {{ $orderCount }} {{ \Illuminate\Support\Str::plural('order', $orderCount) }}
                        </div>
                    </div>

                    {{-- Chart Bar --}}
                    <div class="w-full relative flex items-end justify-center" style="height: {{ $height }}%">
                        <div class="chart-bar w-full h-full {{ $isToday ? 'is-today' : '' }}"></div>
                    </div>

                    {{-- Day Label --}}
                    <span class="text-[10px] font-semibold {{ $isToday ? 'text-cyan-400 font-bold' : '' }}" style="{{ !$isToday ? 'color: var(--color-muted)' : '' }}">
                        {{ $isToday ? 'Today' : $date->format('D') }}
                    </span>
                </div>
            @endfor
        </div>

        {{-- Footer summary metric row --}}
        <div class="pt-2 border-t border-[color:var(--color-border-subtle)] flex items-center justify-between text-[11px]" style="color: var(--color-muted)">
            <span>Avg: <strong style="color: var(--color-text)">{{\App\Support\Money::format($dailyRevenueTotal / 7)}}</strong>/day</span>
            <span>Peak: <strong style="color: var(--color-text)">{{\App\Support\Money::format($maxRevenue)}}</strong></span>
        </div>
    </div>
</div>
