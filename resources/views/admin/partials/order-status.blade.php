@php
    /**
     * Order-status split. Sits beside the drill-down chart as its own card
     * rather than being folded into it, so each visual answers one question.
     */
    $statusMeta = [
        'completed' => ['label' => 'Completed', 'color' => '#10B981'],
        'pending' => ['label' => 'Pending', 'color' => '#F59E0B'],
        'preparing' => ['label' => 'Preparing', 'color' => '#6366F1'],
        'ready' => ['label' => 'Ready', 'color' => '#06B6D4'],
        'cancelled' => ['label' => 'Cancelled', 'color' => '#EF4444'],
    ];

    $statusTotal = max(1, (int) $orderStatuses->sum());
    $radius = 34;
    $circumference = 2 * M_PI * $radius;
    $offset = 0.0;
@endphp

<div class="cafe-card p-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="section-heading">Order Status</h3>
        <a href="{{ route('admin.orders.index') }}" class="link-sm">All orders</a>
    </div>

    {{-- One row per status. A two-column grid was tried here and the labels
         collided with their counts at every card width the dashboard produces,
         so the legend is a single stacked column beside the ring. --}}
    <div class="flex items-center gap-5">
        <div class="relative shrink-0" style="width: 108px; height: 108px;">
            <svg viewBox="0 0 88 88" class="-rotate-90" style="width: 108px; height: 108px;" role="img"
                 aria-label="Order status split across {{ $orderStatuses->sum() }} orders">
                <circle class="ring-track" cx="44" cy="44" r="{{ $radius }}" stroke-width="13"></circle>
                @foreach ($statusMeta as $key => $meta)
                    @php
                        $count = (int) $orderStatuses->get($key, 0);
                        if ($count === 0) {
                            continue;
                        }
                        $segment = ($count / $statusTotal) * $circumference;
                    @endphp
                    <circle class="ring-progress donut-{{ $key }}" cx="44" cy="44" r="{{ $radius }}" stroke-width="13" stroke-linecap="butt"
                        stroke="{{ $meta['color'] }}"
                        stroke-dasharray="{{ round($segment, 2) }} {{ round($circumference - $segment, 2) }}"
                        stroke-dashoffset="{{ round(-$offset, 2) }}">
                        <title>{{ $meta['label'] }}: {{ $count }}</title>
                    </circle>
                    @php $offset += $segment; @endphp
                @endforeach
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="progress-ring-value">{{ $orderStatuses->sum() }}</span>
                <span class="text-[0.625rem] mt-1" style="color: var(--color-muted)">Orders</span>
            </div>
        </div>

        <ul class="flex-1 min-w-0 space-y-2">
            @foreach ($statusMeta as $key => $meta)
                <li class="flex items-center justify-between gap-3 text-xs">
                    <span class="flex items-center gap-2 min-w-0 truncate" style="color: var(--color-muted)">
                        <span class="status-dot {{ $key }}"></span>{{ $meta['label'] }}
                    </span>
                    <span class="font-semibold tabular-nums shrink-0" style="color: var(--color-text)">{{ number_format($orderStatuses->get($key, 0)) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</div>
