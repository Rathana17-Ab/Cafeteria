<x-layouts.public :title="__('Checkout')">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Checkout</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">Checkout &amp; Pickup Slot</h1>
            <p class="text-sm text-[var(--app-ink-2)] mt-1">Choose your break window, review live station wait times, and pay cleanly.</p>
        </div>
        <a href="{{ route('cart.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
            <span aria-hidden="true">&larr;</span>
            <span>Back to cart</span>
        </a>
    </div>

    <div class="grid lg:grid-cols-3 gap-7">
        <div class="lg:col-span-2 space-y-5">
            @if(count($counterGroups) > 1)
                <div class="rounded-2xl border border-[#FF6B00]/25 bg-[#FFF4E6] dark:bg-[#FF6B00]/12 p-4 flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#FF6B00] text-white flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div class="text-sm text-[var(--app-ink)]">
                        <p class="font-extrabold">Parallel Multi-Counter Preparation ({{ count($counterGroups) }} Stations)</p>
                        <p class="mt-0.5 text-xs sm:text-sm text-[var(--app-ink-2)]">Your basket spans multiple stalls. Checkout creates one ticket per station so counters cook simultaneously without waiting on each other.</p>
                    </div>
                </div>
            @endif

            <!-- Live Station Wait Estimate -->
            <div class="grid sm:grid-cols-2 gap-3.5">
                @foreach($counterGroups as $group)
                    <div class="student-glass-card rounded-2xl p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#FF6B00]">Pickup Station</p>
                            <h2 class="font-extrabold text-[var(--app-ink)] truncate mt-0.5">{{ $group['name'] }}</h2>
                            <p class="text-xs text-[var(--app-ink-2)] mt-0.5">
                                {{ $group['items_count'] }} {{ $group['items_count'] === 1 ? 'item' : 'items' }}
                                @if(! empty($group['location']))
                                    &middot; {{ $group['location'] }}
                                @endif
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $group['orders_ahead'] >= 4 ? 'bg-[#FFF4E6] dark:bg-[#FF6B00]/18 text-[#FF6B00]' : 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' }} tabular-nums">
                                ~{{ $group['est_wait_mins'] }} min
                            </span>
                            <p class="text-[11px] text-[var(--app-ink-3)] mt-1 tabular-nums">{{ $group['orders_ahead'] }} ahead</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Cart Items -->
            <div class="space-y-3">
                @foreach($items as $cartItem)
                    <div class="student-glass-card rounded-2xl p-4 flex gap-4 items-center">
                        @if($cartItem['item']->image_url)
                            <img src="{{ $cartItem['item']->image_url }}" alt="{{ $cartItem['item']->name }}" class="w-16 h-16 object-cover rounded-2xl">
                        @else
                            <div class="w-16 h-16 bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] rounded-2xl flex items-center justify-center shrink-0">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        @endif

                        <div class="flex-1 min-w-0">
                            <h3 class="font-extrabold text-[var(--app-ink)] truncate">{{ $cartItem['item']->name }}</h3>
                            <p class="text-xs sm:text-sm text-[var(--app-ink-2)] tabular-nums">
                                Qty: {{ $cartItem['quantity'] }} &times; {{ \App\Support\Money::format($cartItem['unitPrice'] ?? $cartItem['item']->price) }}
                                @if($cartItem['item']->counter)
                                    &middot; <span class="text-xs font-semibold text-[#FF6B00]">{{ $cartItem['item']->counter->name }}</span>
                                @endif
                            </p>
                            @if(!empty($cartItem['customLabels']))
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    @foreach($cartItem['customLabels'] as $cLabel)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00]">
                                            {{ $cLabel }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <span class="font-extrabold text-[var(--app-ink)] tabular-nums">{{ \App\Support\Money::format($cartItem['subtotal']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        @php
            $discount = (int) ($cartSummary['discount'] ?? 0);
            $finalTotal = $cartSummary['finalTotal'] ?? $total;
            $serviceModes = \App\Models\Order::serviceModeOptions();
            $paymentMethods = \App\Models\Order::paymentMethodOptions();
        @endphp
        <div class="lg:col-span-1">
            <div class="student-glass-card rounded-3xl p-6 sticky top-20">
                <h2 class="text-lg font-extrabold text-[var(--app-ink)] mb-4">Payment &amp; Pickup</h2>

                <div class="space-y-3 mb-5 text-sm">
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Subtotal</span>
                        <span class="tabular-nums font-bold text-[var(--app-ink)]">{{ \App\Support\Money::format($total) }}</span>
                    </div>
                    @if($discount > 0)
                        <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                            <span>Promo &amp; Points Discount</span>
                            <span class="tabular-nums font-extrabold">-{{ \App\Support\Money::format($discount) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-[var(--app-ink-2)]">
                        <span>Queue Fee</span>
                        <span class="font-extrabold text-emerald-600 dark:text-emerald-400">Free</span>
                    </div>
                    <div class="border-t border-[var(--app-line)] pt-3.5 flex justify-between items-baseline text-base font-extrabold text-[var(--app-ink)]">
                        <span>Total</span>
                        <div class="text-right">
                            <span class="block text-2xl text-[#FF6B00] tabular-nums">{{ \App\Support\Money::format($finalTotal) }}</span>
                            <span class="block text-[11px] font-semibold text-[var(--app-ink-3)] tabular-nums">{{ \App\Support\Money::formatKhr($finalTotal) }}</span>
                        </div>
                    </div>
                </div>

                <div class="mb-5 p-3.5 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-line-2)]">
                    <div class="flex justify-between text-xs sm:text-sm mb-1.5">
                        <span class="text-[var(--app-ink-2)]">Wallet Balance</span>
                        <span class="font-extrabold text-[var(--app-ink)] tabular-nums">{{ \App\Support\Money::format($balance) }}</span>
                    </div>
                    @if($balance >= $finalTotal)
                        <div class="flex justify-between text-xs text-emerald-600 dark:text-emerald-400 font-bold">
                            <span>Remaining after order</span>
                            <span class="tabular-nums">{{ \App\Support\Money::format($balance - $finalTotal) }}</span>
                        </div>
                    @else
                        <p class="text-xs font-semibold text-[#C2410C] dark:text-[#FDBA74]">Wallet is {{ \App\Support\Money::format($finalTotal - $balance) }} short (select KHQR or Counter Cash below, or top up wallet).</p>
                    @endif
                </div>

                <form action="{{ route('orders.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="service_mode" class="block text-xs font-bold text-[var(--app-ink-2)] mb-1.5">
                            Service Mode
                        </label>
                        <select id="service_mode"
                                name="service_mode"
                                class="w-full h-10 rounded-xl border border-[var(--app-line-2)] bg-[var(--app-bg)] px-3.5 text-sm font-semibold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15">
                            @foreach($serviceModes as $modeVal => $modeLabel)
                                <option value="{{ $modeVal }}" @selected(old('service_mode', 'pickup') === $modeVal)>{{ $modeLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="payment_method" class="block text-xs font-bold text-[var(--app-ink-2)] mb-1.5">
                            Payment Method
                        </label>
                        <select id="payment_method"
                                name="payment_method"
                                class="w-full h-10 rounded-xl border border-[var(--app-line-2)] bg-[var(--app-bg)] px-3.5 text-sm font-semibold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15">
                            @foreach($paymentMethods as $pmVal => $pmLabel)
                                <option value="{{ $pmVal }}" @selected(old('payment_method', 'campus_wallet') === $pmVal)>{{ $pmLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="pickup_slot" class="block text-xs font-bold text-[var(--app-ink-2)] mb-1.5">
                            Pickup Window
                        </label>
                        <select
                            id="pickup_slot"
                            name="pickup_slot"
                            class="w-full h-10 rounded-xl border border-[var(--app-line-2)] bg-[var(--app-bg)] px-3.5 text-sm font-semibold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15"
                        >
                            @foreach($pickupSlots as $slotValue => $slotLabel)
                                <option value="{{ $slotValue }}" @selected(old('pickup_slot', 'asap') === $slotValue)>{{ $slotLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="order_notes" class="block text-xs font-bold text-[var(--app-ink-2)] mb-1.5">
                            Kitchen Notes <span class="font-normal text-[var(--app-ink-3)]">(optional)</span>
                        </label>
                        <input
                            id="order_notes"
                            name="notes"
                            type="text"
                            maxlength="255"
                            value="{{ old('notes') }}"
                            placeholder="e.g., Less ice, no chili, extra cutlery..."
                            class="w-full h-10 rounded-xl border border-[var(--app-line-2)] bg-[var(--app-bg)] px-3.5 text-sm text-[var(--app-ink)] placeholder:text-[var(--app-ink-3)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15"
                        >
                    </div>

                    <button type="submit" class="w-full mp-btn mp-btn-terra cursor-pointer">
                        Place Order &middot; {{ \App\Support\Money::format($finalTotal) }}
                    </button>
                </form>

                <a href="{{ route('cart.index') }}" class="block w-full py-2 mt-4 text-center text-[var(--app-ink-3)] hover:text-[#FF6B00] text-xs font-bold">
                    &larr; Back to Cart
                </a>
            </div>
        </div>
    </div>
</x-layouts.public>
