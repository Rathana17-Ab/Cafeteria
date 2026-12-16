@use('App\Enums\OrderStatus')
<x-layouts.public :title="'Ticket #'.($order->reference_no ?? $order->id)">
    @php
        $refCode = $order->reference_no ?? $order->id;
        $statusVal = $order->status->value;
        $stepIdx = match ($order->status) {
            OrderStatus::Pending => 1,
            OrderStatus::Preparing => 2,
            OrderStatus::Ready => 3,
            OrderStatus::Completed => 4,
            OrderStatus::Cancelled => 0,
        };
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-extrabold font-mono bg-[#FF6B00] text-white tracking-wide shadow-xs">
                    Pickup #{{ $order->pickupCode() }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00]">
                    {{ $order->counter?->name ?? 'Main Counter' }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink-2)]">
                    {{ $order->pickupSlotLabel() }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] mt-2.5 font-mono tracking-tight">Ticket #{{ $refCode }}</h1>
            <p class="text-sm text-[var(--app-ink-2)] mt-1">
                Placed {{ $order->created_at->format('M d, Y \a\t g:i A') }}
                @if($order->counter?->location)
                    &middot; Pickup at {{ $order->counter->location }}
                @endif
            </p>
        </div>

        <span
            id="liveStatusBadge"
            class="self-start sm:self-center px-4 py-1.5 rounded-full text-sm font-extrabold
                @if($order->status === OrderStatus::Completed)
                    bg-slate-500/12 text-slate-700 dark:text-slate-300
                @elseif($order->status === OrderStatus::Ready)
                    bg-emerald-500 text-white shadow-xs
                @elseif($order->status === OrderStatus::Preparing)
                    bg-sky-500/15 text-sky-700 dark:text-sky-300
                @elseif($order->status === OrderStatus::Pending)
                    bg-[#FFF4E6] dark:bg-[#FF6B00]/18 text-[#FF6B00]
                @else
                    bg-rose-500/15 text-rose-700 dark:text-rose-300
                @endif
            "
        >
            {{ $order->status->label() }}
        </span>
    </div>

    <!-- Android App Live Order Progress Tracker -->
    <div id="liveQueueCard" class="mb-7 rounded-3xl p-5 sm:p-6 transition-colors {{ $order->status === OrderStatus::Ready ? 'bg-emerald-500/10 border border-emerald-500/35' : 'student-glass-card' }}">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
            <div>
                <p id="liveHeadline" class="text-lg font-extrabold text-[var(--app-ink)]">
                    @if($order->status === OrderStatus::Ready)
                        Ready for Pickup at {{ $queueSnapshot['counter_name'] }}!
                    @elseif($order->status === OrderStatus::Preparing)
                        Kitchen is preparing your order now
                    @elseif($order->status === OrderStatus::Pending)
                        In queue at {{ $queueSnapshot['counter_name'] }}
                    @elseif($order->status === OrderStatus::Completed)
                        Order picked up &amp; completed
                    @else
                        Order cancelled &amp; refunded to wallet
                    @endif
                </p>
                <p id="liveSubline" class="text-sm text-[var(--app-ink-2)] mt-0.5">
                    @if(in_array($order->status, [OrderStatus::Pending, OrderStatus::Preparing], true))
                        {{ $queueSnapshot['orders_ahead'] }} {{ $queueSnapshot['orders_ahead'] === 1 ? 'order' : 'orders' }} ahead &middot; Estimated wait ~{{ $queueSnapshot['estimated_wait_mins'] }} min (wait comfortably away from the stall)
                    @elseif($order->status === OrderStatus::Ready)
                        Quote ticket <strong class="font-mono text-[var(--app-ink)]">#{{ $refCode }}</strong> at the pickup window.
                    @else
                        Updated {{ $queueSnapshot['updated_at_human'] }}
                    @endif
                </p>
            </div>

            @if($order->status->isInFlight())
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-[var(--app-bg)] border border-[var(--app-line-2)] text-[var(--app-ink-2)] self-start sm:self-center">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span id="livePollNote">Live updates every 5s</span>
                </span>
            @endif
        </div>

        @if($order->status !== OrderStatus::Cancelled)
            <div class="grid grid-cols-4 gap-2 sm:gap-3.5" id="liveStepper" data-step="{{ $stepIdx }}">
                @foreach([1 => 'In Queue', 2 => 'Cooking', 3 => 'Ready Pickup', 4 => 'Collected'] as $idx => $stepName)
                    @php $done = $stepIdx >= $idx; @endphp
                    <div class="flex flex-col gap-1.5" data-step-col="{{ $idx }}">
                        <div class="h-2 rounded-full transition-colors {{ $done ? ($idx === 3 ? 'bg-emerald-500' : 'bg-[#FF6B00]') : 'bg-black/8 dark:bg-white/10' }}" data-step-bar="{{ $idx }}"></div>
                        <span class="text-[11px] sm:text-xs font-bold {{ $done ? 'text-[var(--app-ink)]' : 'text-[var(--app-ink-3)]' }}" data-step-label="{{ $idx }}">
                            {{ $stepName }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif

        @if(filled($order->notes))
            <div class="mt-4 pt-3.5 border-t border-[var(--app-line)] text-xs text-[var(--app-ink-2)]">
                <span class="font-extrabold text-[var(--app-ink)]">Kitchen Note:</span> {{ $order->notes }}
            </div>
        @endif
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-3.5">
            @foreach($order->items as $idx => $item)
                <div class="student-glass-card rounded-2xl p-4 flex gap-4 items-center">
                    @if($item->menuItem?->image_url)
                        <img src="{{ $item->menuItem->image_url }}" alt="{{ $item->menuItem->name }}" class="w-16 h-16 object-cover rounded-2xl">
                    @else
                        <div class="w-16 h-16 bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] rounded-2xl flex items-center justify-center shrink-0">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                    @endif

                    <div class="flex-1 min-w-0">
                        <h3 class="font-extrabold text-[var(--app-ink)]">{{ $item->menuItem?->name ?? 'Dish' }}</h3>
                        <p class="text-xs sm:text-sm text-[var(--app-ink-2)]">Qty: {{ $item->quantity }} &times; {{ $item->formatted_price }}</p>
                        @if(is_array($item->customizations) && $item->customizations !== [])
                            @php($customTags = \App\Support\StudentCartSummary::formatCustomizationLabels($item->customizations))
                            @if(!empty($customTags))
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    @foreach($customTags as $cTag)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00]">{{ $cTag }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @if($order->status === OrderStatus::Completed && $item->menuItem)
                            <form action="{{ route('menu-items.reviews.store', $item->menuItem) }}" method="POST" class="mt-2.5 inline-flex items-center gap-1.5">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <span class="text-[11px] font-semibold text-[var(--app-ink-3)]">Rate:</span>
                                @for($star = 1; $star <= 5; $star++)
                                    <button type="submit"
                                            name="rating"
                                            value="{{ $star }}"
                                            class="text-xs px-2 py-0.5 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] hover:bg-[#FF6B00] hover:text-white font-bold cursor-pointer transition-colors"
                                            title="Rate {{ $star }} stars">
                                        {{ $star }}&#9733;
                                    </button>
                                @endfor
                            </form>
                        @endif
                    </div>

                    <span class="font-extrabold text-[var(--app-ink)] tabular-nums">{{ \App\Support\Money::format($item->price * $item->quantity) }}</span>
                </div>
            @endforeach
        </div>

        <div class="lg:col-span-1">
            <div class="student-glass-card rounded-3xl p-6 sticky top-20">
                <h2 class="text-base font-extrabold text-[var(--app-ink)] mb-4">Order Summary</h2>

                <div class="space-y-3 text-sm">
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Subtotal</span>
                        <span class="tabular-nums font-bold text-[var(--app-ink)]">{{ \App\Support\Money::format($order->items->sum(fn ($i) => $i->price * $i->quantity)) }}</span>
                    </div>
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Service Mode</span>
                        <span class="font-bold text-[var(--app-ink)]">{{ $order->serviceModeLabel() }}</span>
                    </div>
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Payment Method</span>
                        <span class="font-bold text-[var(--app-ink)]">{{ $order->paymentMethodLabel() }}</span>
                    </div>
                    <div class="flex justify-between items-center text-[var(--app-ink-2)]">
                        <span>Payment Status</span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-extrabold
                            @if($order->isPaid())
                                bg-emerald-500/15 text-emerald-700 dark:text-emerald-300
                            @elseif($order->isCashDue())
                                bg-[#FFF4E6] text-[#C2410C] dark:bg-[#FF6B00]/15 dark:text-[#FDBA74]
                            @elseif($order->isAwaitingPayment())
                                bg-rose-500/15 text-rose-700 dark:text-rose-300
                            @else
                                bg-slate-500/12 text-slate-600 dark:text-slate-300
                            @endif
                        ">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                    </div>
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Pickup Counter</span>
                        <span class="font-bold text-[var(--app-ink)]">{{ $order->counter?->name ?? 'Main Counter' }}</span>
                    </div>
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Pickup Slot</span>
                        <span class="font-bold text-[var(--app-ink)]">{{ $order->pickupSlotLabel() }}</span>
                    </div>
                    @if((float) ($order->discount_amount ?? 0) > 0)
                        <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                            <span>Savings {{ $order->promo_code ? "({$order->promo_code})" : '' }}</span>
                            <span class="font-extrabold tabular-nums">-{{ \App\Support\Money::format($order->discount_amount) }}</span>
                        </div>
                    @endif
                    @if((int) ($order->points_earned ?? 0) > 0)
                        <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                            <span>Bite Points Earned</span>
                            <span class="font-extrabold tabular-nums">+{{ $order->points_earned }} pts</span>
                        </div>
                    @endif
                    <div class="border-t border-[var(--app-line)] pt-3.5 flex justify-between items-baseline text-base font-extrabold text-[var(--app-ink)]">
                        <span>{{ $order->isPaid() ? 'Total Paid' : 'Total Due' }}</span>
                        <div class="text-right">
                            <span class="block text-xl text-[#FF6B00] tabular-nums">{{ $order->formatted_total }}</span>
                            <span class="block text-[11px] font-semibold text-[var(--app-ink-3)] tabular-nums">{{ \App\Support\Money::formatKhr($order->total_amount) }}</span>
                        </div>
                    </div>
                </div>

                @if($order->isAwaitingPayment() && $order->payment_id)
                    <a href="{{ route('payments.khqr.show', $order->payment_id) }}" class="mt-4 block w-full py-3 px-4 text-center rounded-full bg-[#E1232E] hover:bg-[#c81d27] text-white text-xs font-extrabold shadow-xs transition-colors">
                        Complete Bakong KHQR Payment &rarr;
                    </a>
                @elseif($order->isCashDue() && $order->status !== OrderStatus::Cancelled)
                    <div class="mt-4 rounded-2xl border border-[#FF6B00]/25 bg-[#FFF4E6] dark:bg-[#FF6B00]/12 p-3.5 text-xs text-[#9A3412] dark:text-[#FDBA74]">
                        <p class="font-extrabold">Cash Due at Counter</p>
                        <p class="mt-0.5">Please pay {{ $order->formatted_total }} ({{ \App\Support\Money::formatKhr($order->total_amount) }}) when collecting your order.</p>
                    </div>
                @endif

                @if($order->status === OrderStatus::Pending)
                    <form id="cancelOrderForm" action="{{ route('orders.cancel', $order) }}" method="POST" class="mt-5"
                          data-confirm-title="Cancel Pending Order"
                          data-confirm-eyebrow="Order Cancellation"
                          data-confirm-tone="warning"
                          data-confirm-item-label="Order"
                          data-confirm-item="{{ $order->pickupCode() }} · {{ $order->formatted_total }}"
                          data-confirm-message="{{ $order->payment_method === 'campus_wallet' && $order->isPaid() ? 'Your pending order will be cancelled immediately and the full amount will be refunded back to your Campus Wallet.' : 'Your pending order will be cancelled and removed from the kitchen queue.' }}"
                          data-confirm-impact="Once cancelled, this order cannot be reopened — you will need to place a new order."
                          data-confirm-action="Cancel Order"
                          data-confirm-cancel="Keep Order">
                        @csrf
                        <button type="submit" class="w-full py-2.5 px-4 rounded-full border border-rose-300 dark:border-rose-700/70 text-rose-600 dark:text-rose-300 hover:bg-rose-500/10 text-xs font-extrabold transition-colors cursor-pointer">
                            {{ $order->payment_method === 'campus_wallet' && $order->isPaid() ? 'Cancel Order & Refund Wallet' : 'Cancel Pending Order' }}
                        </button>
                    </form>
                @endif

                <a href="{{ route('orders.pickup-board') }}" target="_blank" class="block w-full py-2.5 mt-4 text-center rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] hover:bg-[#FF6B00] hover:text-white text-xs font-extrabold transition-colors">
                    Open Dining Hall Pickup Board
                </a>

                <a href="{{ route('help.index') }}" class="block w-full py-2.5 mt-2.5 text-center rounded-full border border-[var(--app-line-2)] text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] text-xs font-bold transition-colors">
                    Need Order Help?
                </a>

                <a href="{{ route('orders.index') }}" class="block w-full py-2 mt-3 text-center text-[var(--app-ink-3)] hover:text-[#FF6B00] text-xs font-bold">
                    &larr; Back to Orders
                </a>
            </div>
        </div>
    </div>

    @if($order->status->isInFlight())
        <script>
            (function () {
                const liveUrl = @json(route('orders.live', $order));
                const ticketRef = @json($refCode);
                const stepMap = { pending: 1, preparing: 2, ready: 3, completed: 4, cancelled: 0 };

                const applyLive = (d) => {
                    const badge = document.getElementById('liveStatusBadge');
                    const card = document.getElementById('liveQueueCard');
                    const headline = document.getElementById('liveHeadline');
                    const subline = document.getElementById('liveSubline');
                    const cancelForm = document.getElementById('cancelOrderForm');

                    if (badge) badge.textContent = d.status_label;
                    if (cancelForm && !d.can_cancel) cancelForm.remove();

                    if (d.status === 'ready') {
                        if (card) card.className = 'mb-7 rounded-3xl border p-5 sm:p-6 transition-colors bg-emerald-500/10 border-emerald-500/35';
                        if (headline) headline.textContent = `Ready for Pickup at ${d.counter_name}!`;
                        if (subline) subline.innerHTML = `Quote ticket <strong class="font-mono">#${ticketRef}</strong> at the pickup window.`;
                    } else if (d.status === 'preparing') {
                        if (headline) headline.textContent = 'Kitchen is preparing your order now';
                        if (subline) subline.textContent = `${d.orders_ahead} ${d.orders_ahead === 1 ? 'order' : 'orders'} ahead • Estimated wait ~${d.estimated_wait_mins} min`;
                    } else if (d.status === 'pending') {
                        if (headline) headline.textContent = `In queue at ${d.counter_name}`;
                        if (subline) subline.textContent = `${d.orders_ahead} ${d.orders_ahead === 1 ? 'order' : 'orders'} ahead • Estimated wait ~${d.estimated_wait_mins} min (wait comfortably away from the stall)`;
                    } else if (d.status === 'completed') {
                        if (headline) headline.textContent = 'Order picked up & completed';
                        if (subline) subline.textContent = `Updated ${d.updated_at_human}`;
                    } else if (d.status === 'cancelled') {
                        if (headline) headline.textContent = 'Order cancelled & refunded to wallet';
                        if (subline) subline.textContent = `Updated ${d.updated_at_human}`;
                    }

                    const activeStep = stepMap[d.status] ?? 0;
                    for (let i = 1; i <= 4; i++) {
                        const bar = document.querySelector(`[data-step-bar="${i}"]`);
                        const label = document.querySelector(`[data-step-label="${i}"]`);
                        const done = activeStep >= i;
                        if (bar) {
                            bar.className = 'h-2 rounded-full transition-colors ' + (done ? (i === 3 ? 'bg-emerald-500' : 'bg-[#FF6B00]') : 'bg-black/8 dark:bg-white/10');
                        }
                        if (label) {
                            label.className = 'text-[11px] sm:text-xs font-bold ' + (done ? 'text-[var(--app-ink)]' : 'text-[var(--app-ink-3)]');
                        }
                    }

                    return d.status === 'completed' || d.status === 'cancelled';
                };

                const timer = setInterval(async () => {
                    try {
                        const res = await fetch(liveUrl, { headers: { Accept: 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (applyLive(data)) {
                            clearInterval(timer);
                            const note = document.getElementById('livePollNote');
                            if (note) note.textContent = 'Finalized';
                        }
                    } catch (_) {
                        // silent retry on next tick
                    }
                }, 5000);
            })();
        </script>
    @endif
</x-layouts.public>
