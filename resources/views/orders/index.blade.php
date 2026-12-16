@use('App\Enums\OrderStatus')
<x-layouts.public :title="__('My Orders')">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Orders</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">My orders</h1>
            <p class="text-sm text-[var(--app-ink-2)] mt-1">Track live kitchen preparation and find your pickup counter.</p>
        </div>
        <a href="{{ route('orders.pickup-board') }}"
           target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors self-start">
            <svg class="w-4 h-4 text-[#FF6B00]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <span>Open pickup board</span>
        </a>
    </div>

    @if($orders->isEmpty())
        <div class="student-glass-card rounded-3xl text-center py-16 px-6">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] flex items-center justify-center mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                </svg>
            </div>
            <h2 class="text-xl font-extrabold text-[var(--app-ink)]">No orders yet</h2>
            <p class="mt-1.5 text-sm text-[var(--app-ink-2)] max-w-xs mx-auto leading-relaxed">
                Once you place an order, check back here for live updates and your pickup counter.
            </p>
            <a href="{{ route('menu.index') }}" class="mt-6 mp-btn mp-btn-terra">
                <span>Browse menu</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <article class="student-glass-card rounded-2xl overflow-hidden hover:border-[#FF6B00]/45 transition-all">
                    <div class="p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="flex items-center gap-3.5">
                                <div class="w-11 h-11 rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-extrabold text-[var(--app-ink)] font-mono">Ticket #{{ $order->reference_no ?? $order->id }}</h3>
                                        <span class="px-2 py-0.5 rounded-full bg-[var(--app-bg)] border border-[var(--app-line)] text-[11px] font-mono font-bold text-[var(--app-ink-2)]">
                                            {{ $order->pickupCode() }}
                                        </span>
                                    </div>
                                    <p class="text-xs sm:text-sm text-[var(--app-ink-2)] mt-0.5">
                                        <span class="font-semibold text-[var(--app-ink)]">{{ $order->counter?->name ?? 'Main Counter' }}</span>
                                        &middot; {{ $order->pickupSlotLabel() }}
                                        &middot; {{ $order->created_at->format('M d, g:i A') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold
                                    @if($order->status === OrderStatus::Completed)
                                        bg-slate-500/12 text-slate-700 dark:text-slate-300
                                    @elseif($order->status === OrderStatus::Ready)
                                        bg-emerald-500/15 text-emerald-700 dark:text-emerald-300
                                    @elseif($order->status === OrderStatus::Preparing)
                                        bg-sky-500/15 text-sky-700 dark:text-sky-300
                                    @elseif($order->status === OrderStatus::Pending)
                                        bg-[#FFF4E6] dark:bg-[#FF6B00]/18 text-[#FF6B00]
                                    @else
                                        bg-rose-500/15 text-rose-700 dark:text-rose-300
                                    @endif
                                ">
                                    {{ $order->status->label() }}
                                </span>

                                <span class="text-base sm:text-lg font-extrabold text-[#FF6B00] tabular-nums">{{ $order->formatted_total }}</span>

                                <a href="{{ route('orders.show', $order) }}"
                                   class="px-4 py-1.5 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] hover:bg-[#FF6B00] hover:text-white text-xs font-extrabold transition-colors">
                                    Track live &rarr;
                                </a>
                            </div>
                        </div>

                        <div class="mt-4 pt-3.5 border-t border-[var(--app-line)] flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--app-ink-2)]">
                            <span>
                                {{ $order->items->count() }} {{ \Illuminate\Support\Str::plural('item', $order->items->count()) }}
                                &middot; {{ $order->serviceModeLabel() }}
                                &middot; {{ $order->paymentMethodLabel() }}
                                @if((int) ($order->points_earned ?? 0) > 0)
                                    &middot; <strong class="text-emerald-600 dark:text-emerald-400">+{{ $order->points_earned }} Bite Points</strong>
                                @endif
                            </span>
                            @if(filled($order->notes))
                                <span class="text-[#C2410C] dark:text-[#FDBA74] font-semibold">Note: {{ $order->notes }}</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6 cafe-pagination-sticky">
            {{ $orders->links() }}
        </div>
    @endif
</x-layouts.public>
