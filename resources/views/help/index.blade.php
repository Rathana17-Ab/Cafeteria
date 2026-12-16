<x-layouts.public :title="__('Order Help & FAQ')">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Support</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">Order Help &amp; Pickup Guide</h1>
            <p class="text-sm text-[var(--app-ink-2)] mt-1">Everything you need for smooth campus ordering, Bite Points, promo codes, and pickup slots.</p>
        </div>
        <a href="{{ route('menu.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
            <span aria-hidden="true">&larr;</span>
            <span>Back to menu</span>
        </a>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            <!-- Interactive FAQ Cards -->
            <div class="student-glass-card rounded-3xl p-6 space-y-4">
                <h2 class="text-base font-extrabold text-[var(--app-ink)]">Frequently Asked Questions</h2>

                <div class="space-y-3">
                    <div class="p-4 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-line)]">
                        <h3 class="text-sm font-extrabold text-[var(--app-ink)]">How does multi-counter ordering work?</h3>
                        <p class="text-xs text-[var(--app-ink-2)] mt-1 leading-relaxed">
                            When your tray has dishes from different food stalls, checkout automatically splits your order into one ticket per counter so every kitchen prepares your food simultaneously.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-line)]">
                        <h3 class="text-sm font-extrabold text-[var(--app-ink)]">How do Bite Points rewards work?</h3>
                        <p class="text-xs text-[var(--app-ink-2)] mt-1 leading-relaxed">
                            You earn <strong class="text-[#FF6B00]">1 Bite Point per $1.00 spent</strong> on every order. Once you collect 100 Bite Points, toggle Redeem inside Order Details or Checkout to take $1.00 off instantly.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-line)]">
                        <h3 class="text-sm font-extrabold text-[var(--app-ink)]">Can I cancel an order if my schedule changes?</h3>
                        <p class="text-xs text-[var(--app-ink-2)] mt-1 leading-relaxed">
                            Yes&mdash;while an order is still in <strong class="text-[var(--app-ink)]">Pending</strong> status, open it from My Orders and click Cancel Order for an instant refund back to your Campus Wallet.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-line)]">
                        <h3 class="text-sm font-extrabold text-[var(--app-ink)]">What payment methods are supported?</h3>
                        <p class="text-xs text-[var(--app-ink-2)] mt-1 leading-relaxed">
                            You can pay immediately using your prepaid Campus Wallet, or select Bakong KHQR or Cash at Counter directly from Order Details.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Active Promo Codes Reference -->
            @if(isset($promoCodes) && $promoCodes->isNotEmpty())
                <div class="student-glass-card rounded-3xl p-6">
                    <h2 class="text-base font-extrabold text-[var(--app-ink)] mb-3.5">Active Campus Promo Codes</h2>
                    <div class="grid sm:grid-cols-3 gap-3">
                        @foreach($promoCodes as $promo)
                            <div class="p-4 rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/12 border border-[#FF6B00]/25">
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FF6B00] text-white font-mono text-xs font-extrabold">{{ $promo->code }}</span>
                                <p class="text-xs font-extrabold text-[var(--app-ink)] mt-2">{{ $promo->title }}</p>
                                <p class="text-[11px] text-[var(--app-ink-2)] mt-0.5 leading-relaxed">{{ $promo->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="student-glass-card rounded-3xl p-6">
                <h2 class="text-base font-extrabold text-[var(--app-ink)] mb-2">Recent Order Support</h2>
                <p class="text-xs text-[var(--app-ink-2)] mb-4">Jump directly to a ticket to check live kitchen status or request counter assistance.</p>

                @if($recentOrders->isEmpty())
                    <p class="text-xs text-[var(--app-ink-3)] py-5 text-center border border-dashed border-[var(--app-line-2)] rounded-2xl">
                        No recent orders yet.
                    </p>
                @else
                    <div class="space-y-2.5">
                        @foreach($recentOrders as $order)
                            <a href="{{ route('orders.show', $order) }}"
                               class="p-3.5 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-line)] flex items-center justify-between gap-2 hover:border-[#FF6B00] transition-colors no-underline">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-extrabold text-[var(--app-ink)]">#{{ $order->reference_no ?? $order->id }}</p>
                                    <p class="text-[11px] text-[var(--app-ink-2)] truncate">{{ $order->counter?->name ?? 'Main Station' }}</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00]">
                                    {{ $order->status->label() }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.public>
