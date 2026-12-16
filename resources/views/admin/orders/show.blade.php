@use('App\Enums\OrderStatus')
<x-admin.layouts.app :title="'Order #' . $order->id">
    @php
        $statusVal = $order->status->value;
        $steps = ['pending' => 'Pending', 'preparing' => 'In Prep', 'ready' => 'Ready at Counter', 'completed' => 'Completed'];
        $stepKeys = array_keys($steps);
        $currentIdx = array_search($statusVal, $stepKeys, true);
        $slotText = method_exists($order, 'pickupSlotLabel') ? $order->pickupSlotLabel() : ($order->pickup_slot ?: 'ASAP');
        $subtotalCents = $order->items->sum(fn ($i) => $i->price * $i->quantity);
    @endphp

    <!-- Page Header -->
    <x-admin.page-header
        :eyebrow="'ORDER AUDIT · #' . ($order->reference_no ?? ('ORD-' . $order->id))"
        :title="'Order #' . $order->id"
        :description="'Review meal items, payment verification, pickup window (' . $slotText . '), and status history.'"
        tone="cyan"
        :pulse="in_array($statusVal, ['pending', 'preparing', 'ready'], true)"
    >
        <x-slot:meta>
            <span>{{ $order->counter?->name ?? 'Main Counter' }}</span>
            <span aria-hidden="true">&middot;</span>
            <span>Placed {{ $order->created_at?->format('M d, Y \a\t g:i A') ?? '—' }}</span>
        </x-slot:meta>
        <x-slot:actions>
            <span class="px-3 py-1.5 rounded-full text-xs font-semibold {{ $order->isPaid() ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                {{ $order->paymentMethodLabel() }} - {{ $order->paymentStatusLabel() }}
            </span>
            @if($order->isCashDue() && $order->status !== OrderStatus::Cancelled)
                <form action="{{ route('admin.orders.confirm-cash', $order) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" data-test="admin-confirm-cash-btn" class="px-3.5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors cursor-pointer">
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
                <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="inline">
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
            <a href="{{ route('admin.orders.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Orders</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Lifecycle Progress Bar -->
    <div class="cafe-card p-5 mb-6">
        @if($statusVal === 'cancelled')
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                    <span class="text-sm font-bold text-rose-700 dark:text-rose-300">Order Cancelled</span>
                </div>
                <span class="text-xs" style="color: var(--color-muted)">Wallet refund settled</span>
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
                                <h4 class="font-bold text-sm truncate" style="color: var(--color-text)">{{ $item->menuItem?->name ?? 'Menu Item' }}</h4>
                                <p class="text-xs mt-0.5" style="color: var(--color-muted)">
                                    {{ $item->menuItem?->category?->name ?? 'General' }} &middot; Qty {{ $item->quantity }} &times; {{ $item->formatted_price }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-bold text-sm tabular-nums" style="color: var(--color-text)">{{ \App\Support\Money::format($item->price * $item->quantity) }}</p>
                                <p class="text-[11px] tabular-nums" style="color: var(--color-muted)">{{ \App\Support\Money::formatKhr($item->price * $item->quantity) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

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
                        <p class="text-xs" style="color: var(--color-muted)">Wallet Balance</p>
                        <p class="font-semibold mt-0.5 text-emerald-600 dark:text-emerald-400 tabular-nums">{{ \App\Support\Money::format($order->user?->wallet?->balance ?? 0) }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--color-muted)">Pickup Counter &amp; Slot</p>
                        <p class="font-semibold mt-0.5" style="color: var(--color-text)">{{ $order->counter?->name ?? 'Main Counter' }} &middot; {{ $slotText }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-1">
            <div class="cafe-card p-6 sticky top-24">
                <h3 class="text-base font-bold mb-4" style="color: var(--color-text)">Order Summary</h3>
                <div class="space-y-3 mb-4 text-sm">
                    <div class="flex justify-between" style="color: var(--color-muted)">
                        <span>Subtotal</span>
                        <span class="font-medium tabular-nums" style="color: var(--color-text)">{{ \App\Support\Money::format($subtotalCents) }}</span>
                    </div>
                    <div class="flex justify-between" style="color: var(--color-muted)">
                        <span>Queue &amp; Pickup</span>
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400">Free</span>
                    </div>
                    <div class="border-t border-black/10 dark:border-white/10 pt-3 flex justify-between items-baseline">
                        <span class="text-base font-bold" style="color: var(--color-text)">Total</span>
                        <div class="text-right">
                            <span class="text-lg font-extrabold tabular-nums block" style="color: var(--color-text)">{{ $order->formatted_total }}</span>
                            <span class="text-xs tabular-nums" style="color: var(--color-muted)">{{ \App\Support\Money::formatKhr($order->total_amount) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin.layouts.app>
