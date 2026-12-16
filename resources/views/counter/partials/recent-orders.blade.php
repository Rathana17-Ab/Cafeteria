@use('App\Enums\OrderStatus')
@if($recentOrders->isEmpty())
    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No orders yet</div>
@else
    @foreach($recentOrders as $order)
        <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
            <div class="min-w-0">
                <p class="text-xs font-bold truncate" style="color: var(--color-text)">
                    <span class="font-mono text-cyan-700 dark:text-cyan-400">#{{ $order->reference_no ?? $order->id }}</span>
                    &middot; {{ $order->user?->name ?? 'Guest' }}
                </p>
                <p class="text-[11px] truncate mt-0.5" style="color: var(--color-muted)">
                    {{ $order->created_at->format('M d, Y g:i A') }} &middot; {{ $order->items->sum('quantity') }} item(s)
                </p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                @include('partials.order-status-badge', ['order' => $order])
                <div class="text-right tabular-nums">
                    <span class="text-xs font-bold block" style="color: var(--color-text)">{{ $order->formatted_total }}</span>
                    <span class="text-[10px] block" style="color: var(--color-muted)">{{ \App\Support\Money::formatKhr($order->total_amount) }}</span>
                </div>
                <a href="{{ route('counter.orders.show', [$counter, $order]) }}" class="btn-ghost rounded-full py-1 px-2.5 text-xs">
                    View
                </a>
            </div>
        </div>
    @endforeach
@endif
