@use('App\Enums\OrderStatus')
@use('App\Support\Money')
@use('App\Support\StudentCartSummary')
<x-counter.layouts.app :title="'Order #' . $order->id" :counter="$counter">
    @php
        $statusVal = $order->status->value;
        $steps = ['pending' => 'Pending', 'preparing' => 'In Prep', 'ready' => 'Ready at Counter', 'completed' => 'Completed'];
        $stepKeys = array_keys($steps);
        $currentIdx = array_search($statusVal, $stepKeys, true);
        $slotText = $order->pickupSlotLabel();
        $subtotalCents = $order->items->sum(fn ($item) => (int) $item->price * (int) $item->quantity);
    @endphp

    <!-- Page Header (Matching Admin Orders Show) -->
    <x-admin.page-header
        :eyebrow="'ORDER AUDIT · #' . ($order->reference_no ?? ('ORD-' . $order->id))"
        :title="'Order #' . $order->id"
        :description="'Review meal items, payment status, pickup window (' . $slotText . '), and fulfillment progress.'"
        tone="cyan"
        :pulse="in_array($statusVal, ['pending', 'preparing', 'ready'], true)"
    >
        <x-slot:meta>
            <span>{{ $counter->name }}</span>
            <span aria-hidden="true">&middot;</span>
            <span>Placed {{ $order->created_at?->format('M d, Y \a\t g:i A') }}</span>
            <span aria-hidden="true">&middot;</span>
            <span>{{ $order->serviceModeLabel() }}</span>
        </x-slot:meta>
        <x-slot:actions>
            <span class="px-3 py-1.5 rounded-full text-xs font-semibold {{ $order->isPaid() ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                {{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}
            </span>

            @if($order->isCashDue() && $order->status !== OrderStatus::Cancelled)
                <form action="{{ route('counter.orders.confirm-cash', [$counter, $order]) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" data-test="counter-confirm-cash-btn" class="px-3.5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors cursor-pointer">
                        Confirm Cash Paid ({{ $order->formatted_total }})
                    </button>
                </form>
            @endif

            @if($order->status->isSettled())
                <span class="{{ $order->status->badgeClass() }}">
                    {{ $order->status === OrderStatus::Completed ? 'Completed' : 'Cancelled' }}
                </span>
            @else
                @php
                    $showStatusOptions = array_merge([$order->status], $order->status->allowedTransitions());
                    $showStatusLabels = [
                        'pending' => 'Pending',
                        'preparing' => 'In Prep',
                        'ready' => 'Ready at Counter',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ];
                @endphp
                <form action="{{ route('counter.orders.update-status', [$counter, $order]) }}" method="POST" class="inline">
                    @csrf
                    @method('PUT')
                    <div class="status-select-wrap">
                        <select
                            name="status"
                            onchange="this.form.submit()"
                            aria-label="Order status"
                            class="status-select status-tone-{{ $order->status->tone() }} status-badge--live"
                        >
                            @foreach($showStatusOptions as $optStatus)
                                <option
                                    value="{{ $optStatus->value }}"
                                    data-tone="{{ $optStatus->tone() }}"
                                    data-live="{{ $optStatus->isInFlight() ? '1' : '0' }}"
                                    @selected($order->status === $optStatus)
                                >
                                    {{ $showStatusLabels[$optStatus->value] ?? $optStatus->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif

            <a href="{{ route('counter.orders.index', $counter) }}" class="btn-ghost rounded-full px-4 py-2 text-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Orders</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- 4-Step Lifecycle Progress Bar (Matching Admin Orders Show) -->
    <div class="cafe-card p-5 mb-6">
        @if($statusVal === 'cancelled')
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                    <span class="text-sm font-bold text-rose-700 dark:text-rose-300">Order Cancelled</span>
                </div>
                <span class="text-xs" style="color: var(--color-muted)">Ticket removed from active prep</span>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($stepKeys as $idx => $key)
                    @php
                        $done = $currentIdx !== false && $idx <= $currentIdx;
                        $isCurrent = $currentIdx === $idx;
                    @endphp
                    <div class="rounded-2xl p-3 border {{ $done ? 'bg-indigo-500/10 border-indigo-500/30' : 'border-black/10 dark:border-white/10' }}" @unless($done) style="background: var(--color-surface-sunken)" @endunless>
                        <div class="flex items-center justify-between text-[11px] font-semibold mb-1.5">
                            <span class="{{ $done ? 'text-indigo-700 dark:text-indigo-300' : '' }}" @unless($done) style="color: var(--color-muted)" @endunless>
                                Step {{ $idx + 1 }}
                            </span>
                            @if($isCurrent)
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-indigo-600 text-white">Current</span>
                            @elseif($done)
                                <span class="text-emerald-600 dark:text-emerald-400">Done</span>
                            @endif
                        </div>
                        <p class="text-xs font-bold" style="color: var(--color-text)">{{ $steps[$key] }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            @if(filled($order->notes))
                <div class="cafe-card p-4 border-amber-500/30 bg-amber-500/10">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300 mb-1">Kitchen Notes</p>
                    <p class="text-sm font-medium" style="color: var(--color-text)">{{ $order->notes }}</p>
                </div>
            @endif

            <!-- Order Items -->
            <div class="cafe-card p-6">
                <h3 class="text-base font-bold mb-4" style="color: var(--color-text)">Order Items ({{ $order->items->sum('quantity') }})</h3>
                <div class="space-y-3.5">
                    @foreach($order->items as $item)
                        <div class="flex items-center gap-4 p-3.5 rounded-2xl border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)">
                            @if($item->menuItem?->image_url)
                                <img src="{{ $item->menuItem->image_url }}" alt="{{ $item->menuItem->name }}" class="w-16 h-16 object-cover rounded-xl shrink-0 border border-black/10 dark:border-white/10">
                            @else
                                <div class="w-16 h-16 bg-indigo-500/12 border border-indigo-500/20 text-indigo-700 dark:text-indigo-300 rounded-xl flex items-center justify-center shrink-0">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-sm truncate" style="color: var(--color-text)">{{ $item->menuItem?->name ?? 'Removed item' }}</h4>
                                <p class="text-xs mt-0.5" style="color: var(--color-muted)">
                                    {{ $item->menuItem?->category?->name ?? 'General' }} &middot; Qty {{ $item->quantity }} &middot; {{ $item->formatted_price }} each
                                </p>
                                @if(is_array($item->customizations) && $item->customizations !== [])
                                    @php($customTags = StudentCartSummary::formatCustomizationLabels($item->customizations))
                                    @if(!empty($customTags))
                                        <div class="flex flex-wrap gap-1.5 mt-2">
                                            @foreach($customTags as $cTag)
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">{{ $cTag }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-bold text-sm tabular-nums" style="color: var(--color-text)">{{ Money::format($item->price * $item->quantity) }}</p>
                                <p class="text-[11px] tabular-nums" style="color: var(--color-muted)">{{ Money::formatKhr($item->price * $item->quantity) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Customer & Station Info -->
            <div class="cafe-card p-6">
                <h3 class="text-base font-bold mb-4" style="color: var(--color-text)">Customer &amp; Station Info</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-xs" style="color: var(--color-muted)">Student Name</p>
                        <p class="font-semibold mt-0.5" style="color: var(--color-text)">{{ $order->user?->name ?? 'Guest Customer' }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--color-muted)">Email</p>
                        <p class="font-semibold mt-0.5" style="color: var(--color-text)">{{ $order->user?->email ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--color-muted)">Phone</p>
                        <p class="font-semibold mt-0.5" style="color: var(--color-text)">{{ $order->user?->phone ?? 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--color-muted)">Wallet Balance</p>
                        <p class="font-semibold mt-0.5 text-emerald-600 dark:text-emerald-400 tabular-nums">{{ Money::format($order->user?->wallet?->balance ?? 0) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Summary Sidebar -->
        <div class="lg:col-span-1">
            <div class="cafe-card p-6 sticky top-24 space-y-5">
                <div>
                    <h3 class="text-base font-bold mb-4" style="color: var(--color-text)">Order Summary</h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between" style="color: var(--color-muted)">
                            <span>Subtotal</span>
                            <span class="font-medium tabular-nums" style="color: var(--color-text)">{{ Money::format($subtotalCents > 0 ? $subtotalCents : $order->total_amount) }}</span>
                        </div>
                        @if(($order->discount_amount ?? 0) > 0)
                            <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                <span>Discount{{ $order->promo_code ? " ({$order->promo_code})" : '' }}</span>
                                <span class="font-medium tabular-nums">-{{ Money::format($order->discount_amount) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between" style="color: var(--color-muted)">
                            <span>Queue &amp; Pickup</span>
                            <span class="font-semibold text-emerald-600 dark:text-emerald-400">Free</span>
                        </div>
                        <div class="border-t border-black/10 dark:border-white/10 pt-3 flex justify-between items-baseline">
                            <span class="text-base font-bold" style="color: var(--color-text)">Total</span>
                            <div class="text-right">
                                <span class="text-lg font-extrabold tabular-nums block" style="color: var(--color-text)">{{ $order->formatted_total }}</span>
                                <span class="text-xs tabular-nums" style="color: var(--color-muted)">{{ Money::formatKhr($order->total_amount) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                @if($order->isCashDue() && $order->status !== OrderStatus::Cancelled)
                    <div class="rounded-2xl border border-amber-500/35 bg-amber-500/10 p-4 space-y-2.5">
                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                            Collect {{ $order->formatted_total }} ({{ Money::formatKhr($order->total_amount) }}) cash before marking Completed.
                        </p>
                        <form method="POST" action="{{ route('counter.orders.confirm-cash', [$counter, $order]) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 px-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors cursor-pointer">
                                Confirm Cash Received ({{ $order->formatted_total }})
                            </button>
                        </form>
                    </div>
                @endif

                <div class="border-t border-black/10 dark:border-white/10 pt-4 text-xs space-y-1" style="color: var(--color-muted)">
                    <p>Placed: {{ $order->created_at?->format('M d, Y g:i A') }}</p>
                    @if($order->updated_at && $order->created_at && $order->updated_at->ne($order->created_at))
                        <p>Last updated: {{ $order->updated_at->format('M d, Y g:i A') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-counter.layouts.app>
