@props([
    'cartSummary',
    'promoCodes' => collect(),
])

@php
    $items = $cartSummary['items'] ?? [];
    $unitsCount = (int) ($cartSummary['unitsCount'] ?? 0);
    $total = (float) ($cartSummary['total'] ?? 0);
    $discount = (int) ($cartSummary['discount'] ?? 0);
    $promoCode = $cartSummary['promoCode'] ?? null;
    $promoDiscount = (int) ($cartSummary['promoDiscount'] ?? 0);
    $pointsRedeemed = (int) ($cartSummary['pointsRedeemed'] ?? 0);
    $pointsDiscount = (int) ($cartSummary['pointsDiscount'] ?? 0);
    $finalTotal = (float) ($cartSummary['finalTotal'] ?? $total);
    $user = auth()->user();
    $bitePoints = (int) ($user?->bite_points ?? 0);
    $pointsEnabled = (bool) session()->get('redeem_bite_points', false);
    $pickupSlots = \App\Models\Order::pickupSlotOptions();
    $serviceModes = \App\Models\Order::serviceModeOptions();
    $paymentMethods = \App\Models\Order::paymentMethodOptions();
    $defaultServiceMode = $user?->preferred_service_mode ?: 'pickup';
    $defaultPickupSlot = $user?->preferred_pickup_slot ?: 'asap';
@endphp

<aside id="orderDetailsPanel"
       class="student-glass-card rounded-3xl p-5 xl:sticky xl:top-24 flex flex-col gap-4"
       aria-label="Order Details">
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-[var(--app-border)]">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 text-[#FF6B00] flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-[var(--app-ink)]">Order Details</h2>
                <p class="text-[11px] font-medium text-[var(--app-ink-3)]">
                    @if($unitsCount > 0)
                        {{ $unitsCount }} {{ \Illuminate\Support\Str::plural('item', $unitsCount) }} ready in tray
                    @else
                        Tap + on any dish to start
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if($unitsCount > 0)
                <form action="{{ route('cart.clear') }}" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="text-xs font-bold text-rose-500 hover:underline cursor-pointer">
                        Clear
                    </button>
                </form>
            @endif
            <a href="{{ route('cart.index') }}"
               class="w-8 h-8 rounded-full bg-[var(--app-surface-2)] text-[var(--app-ink-2)] hover:bg-[#FFF4E6] hover:text-[#FF6B00] flex items-center justify-center transition-colors"
               title="Open Full Cart">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z"/></svg>
            </a>
        </div>
    </div>

    <!-- Dining Option Segmented Pill Selector (Matches Android Cart Eat-In / Takeaway) -->
    <div class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-[var(--app-surface-2)]" role="tablist" aria-label="Service Mode">
        @foreach($serviceModes as $modeKey => $modeLabel)
            <button type="button"
                    data-service-mode="{{ $modeKey }}"
                    onclick="selectOrderServiceMode('{{ $modeKey }}', this)"
                    class="order-mode-pill py-1.5 px-2 rounded-xl text-[11px] font-bold transition-all cursor-pointer {{ $defaultServiceMode === $modeKey ? 'bg-[#FF6B00] text-white shadow-xs' : 'text-[var(--app-ink-2)] hover:text-[var(--app-ink)]' }}">
                {{ $modeKey === 'pickup' ? 'Pickup' : $modeLabel }}
            </button>
        @endforeach
    </div>

    <!-- Live Tray Line Items -->
    @if(empty($items))
        <div class="py-9 px-4 rounded-2xl bg-[var(--app-surface-2)]/60 border border-dashed border-[var(--app-border-strong)] text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 text-[#FF6B00] flex items-center justify-center mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <p class="text-xs font-extrabold text-[var(--app-ink)]">Your tray is empty</p>
            <p class="text-[11px] text-[var(--app-ink-3)] mt-1 leading-relaxed">
                Tap the orange <span class="font-extrabold text-[#FF6B00]">+</span> button on any dish to add it here.
            </p>
        </div>
    @else
        <div class="space-y-2.5 max-h-[290px] overflow-y-auto pr-1 cafe-scroll">
            @foreach($items as $entry)
                @php
                    $dish = $entry['item'];
                    $qty = (int) $entry['quantity'];
                    $labels = $entry['customLabels'] ?? [];
                @endphp
                <div class="p-2.5 rounded-2xl bg-[var(--app-bg)] border border-[var(--app-border)] flex items-center gap-2.5">
                    @if($dish->image_url)
                        <img src="{{ $dish->image_url }}" alt="{{ $dish->name }}" class="w-12 h-12 rounded-xl object-cover shrink-0">
                    @else
                        <div class="w-12 h-12 rounded-xl bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 text-[#FF6B00] flex items-center justify-center shrink-0">
                            <x-student.dish-icon :item="$dish" :index="$loop->index" size="sm" />
                        </div>
                    @endif

                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-[var(--app-ink)] truncate">{{ $dish->name }}</p>
                        @if(! empty($labels))
                            <p class="text-[10px] text-[#FF6B00] font-semibold truncate">{{ implode(' · ', $labels) }}</p>
                        @else
                            <p class="text-[10px] text-[var(--app-ink-3)] truncate">{{ $dish->counter?->name ?? 'Main Station' }}</p>
                        @endif
                        <p class="text-xs font-extrabold text-[#FF6B00] mt-0.5 tabular-nums">
                            {{ \App\Support\Money::format($entry['subtotal']) }}
                        </p>
                    </div>

                    @auth
                        <div class="flex items-center gap-1 shrink-0">
                            <form action="{{ route('cart.update', $dish) }}" method="POST" class="inline">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="quantity" value="{{ $qty - 1 }}">
                                <button type="submit" class="w-6 h-6 rounded-full bg-[var(--app-surface)] border border-[var(--app-border-strong)] text-[var(--app-ink)] hover:border-[#FF6B00] text-xs font-bold flex items-center justify-center cursor-pointer" aria-label="Decrease {{ $dish->name }}">
                                    &minus;
                                </button>
                            </form>
                            <span class="w-5 text-center text-xs font-extrabold text-[var(--app-ink)] tabular-nums">{{ $qty }}</span>
                            <form action="{{ route('cart.update', $dish) }}" method="POST" class="inline">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="quantity" value="{{ $qty + 1 }}">
                                <button type="submit" class="w-6 h-6 rounded-full bg-[#FF6B00] text-white hover:bg-[#E55F00] text-xs font-bold flex items-center justify-center cursor-pointer" aria-label="Increase {{ $dish->name }}">
                                    +
                                </button>
                            </form>
                        </div>
                    @endauth
                </div>
            @endforeach
        </div>

        @auth
            <!-- Promo Code Apply -->
            <div class="pt-2 border-t border-[var(--app-border)]">
                @if($promoCode)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-xs">
                        <div class="min-w-0">
                            <span class="font-extrabold text-emerald-700 dark:text-emerald-300">{{ $promoCode }}</span>
                            <span class="text-[var(--app-ink-2)] text-[11px] ml-1">(-{{ \App\Support\Money::format($promoDiscount) }})</span>
                        </div>
                        <form action="{{ route('cart.promo.remove') }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Remove promo code" aria-label="Remove promo code" class="cafe-icon-btn cafe-icon-btn--delete" style="width: 26px; height: 26px;">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span class="sr-only">Remove</span>
                            </button>
                        </form>
                    </div>
                @else
                    <form action="{{ route('cart.promo.apply') }}" method="POST" class="flex items-center gap-1.5">
                        @csrf
                        <input type="text"
                               name="promo_code"
                               placeholder="Promo code (e.g. CAMPUS10)"
                               class="flex-1 min-w-0 h-9 px-3 rounded-xl bg-[var(--app-bg)] border border-[var(--app-border-strong)] text-xs text-[var(--app-ink)] placeholder:text-[var(--app-ink-3)] focus:outline-none focus:border-[#FF6B00]">
                        <button type="submit"
                                class="h-9 px-3.5 rounded-xl bg-[var(--app-surface-2)] hover:bg-[#FFF4E6] text-[var(--app-ink)] hover:text-[#FF6B00] text-xs font-bold transition-colors cursor-pointer shrink-0">
                            Apply
                        </button>
                    </form>
                    @if($promoCodes->isNotEmpty())
                        <p class="text-[10px] text-[var(--app-ink-3)] mt-1.5">
                            Available:
                            @foreach($promoCodes->take(2) as $code)
                                <span class="font-mono font-bold text-[#FF6B00]">{{ $code->code }}</span>@if(!$loop->last), @endif
                            @endforeach
                        </p>
                    @endif
                @endif
            </div>

            <!-- Bite Points Rewards Toggle -->
            <form action="{{ route('cart.points.toggle') }}" method="POST"
                  class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-2xl bg-[#FFF4E6]/75 dark:bg-[#FF7A1A]/12 border border-[#FF6B00]/20">
                @csrf
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[var(--app-ink)] flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#FF6B00]" aria-hidden="true"></span>
                        Bite Points: <span class="tabular-nums">{{ number_format($bitePoints) }} pts</span>
                    </p>
                    <p class="text-[10px] text-[var(--app-ink-3)]">
                        @if($pointsRedeemed > 0)
                            Redeeming {{ $pointsRedeemed }} pts (-{{ \App\Support\Money::format($pointsDiscount) }})
                        @else
                            100 pts = $1.00 off
                        @endif
                    </p>
                </div>
                <button type="submit"
                        @if($bitePoints < 100 && ! $pointsEnabled) disabled @endif
                        class="px-3 py-1 rounded-full text-[11px] font-bold transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed {{ $pointsEnabled ? 'bg-[#FF6B00] text-white' : 'bg-[var(--app-surface)] border border-[var(--app-border-strong)] text-[var(--app-ink)] hover:border-[#FF6B00]' }}">
                    {{ $pointsEnabled ? 'Applied' : 'Redeem' }}
                </button>
            </form>

            <!-- Instant Checkout Form -->
            <form action="{{ route('orders.store') }}" method="POST" class="space-y-3 pt-2 border-t border-[var(--app-border)]">
                @csrf
                <input type="hidden" name="service_mode" id="orderDetailsServiceMode" value="{{ $defaultServiceMode }}">

                <div class="grid grid-cols-1 gap-2.5">
                    <div>
                        <label for="orderDetailsSlot" class="block text-[10.5px] font-bold uppercase tracking-wider text-[var(--app-ink-3)] mb-1">
                            Pickup Time
                        </label>
                        <select id="orderDetailsSlot"
                                name="pickup_slot"
                                class="w-full h-9 px-3 rounded-xl bg-[var(--app-bg)] border border-[var(--app-border-strong)] text-xs font-semibold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00]">
                            @foreach($pickupSlots as $slotValue => $slotLabel)
                                <option value="{{ $slotValue }}" @selected($defaultPickupSlot === $slotValue)>{{ $slotLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="orderDetailsPayment" class="block text-[10.5px] font-bold uppercase tracking-wider text-[var(--app-ink-3)] mb-1">
                            Payment Method
                        </label>
                        <select id="orderDetailsPayment"
                                name="payment_method"
                                class="w-full h-9 px-3 rounded-xl bg-[var(--app-bg)] border border-[var(--app-border-strong)] text-xs font-semibold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00]">
                            @foreach($paymentMethods as $pmKey => $pmLabel)
                                <option value="{{ $pmKey }}">{{ $pmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Totals Summary -->
                <div class="space-y-1.5 text-xs pt-1">
                    <div class="flex items-center justify-between text-[var(--app-ink-2)]">
                        <span>Subtotal</span>
                        <span class="font-semibold text-[var(--app-ink)] tabular-nums">{{ \App\Support\Money::format($total) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-[var(--app-ink-2)]">
                        <span>Pickup Fee</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">Free</span>
                    </div>
                    @if($discount > 0)
                        <div class="flex items-center justify-between text-emerald-600 dark:text-emerald-400">
                            <span>Discounts &amp; Points</span>
                            <span class="font-bold tabular-nums">-{{ \App\Support\Money::format($discount) }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between text-sm font-extrabold text-[var(--app-ink)] pt-2 border-t border-[var(--app-border)]">
                        <span>Total</span>
                        <div class="text-right">
                            <span class="text-base text-[#FF6B00] tabular-nums">{{ \App\Support\Money::format($finalTotal) }}</span>
                            <span class="block text-[10.5px] font-medium text-[var(--app-ink-3)] tabular-nums">{{ \App\Support\Money::formatKhr($finalTotal) }}</span>
                        </div>
                    </div>
                </div>

                <button type="submit"
                        class="w-full h-11 rounded-full bg-[#FF6B00] hover:bg-[#E55F00] text-white text-xs font-extrabold shadow-md shadow-[#FF6B00]/25 transition-all cursor-pointer">
                    Confirm Order &rarr;
                </button>
                <a href="{{ route('checkout') }}"
                   class="block text-center text-[11px] font-semibold text-[var(--app-ink-3)] hover:text-[#FF6B00] transition-colors">
                    Review split counter breakdown &amp; kitchen notes
                </a>
            </form>
        @else
            <div class="pt-3 border-t border-[var(--app-border)] space-y-2.5">
                <div class="flex items-center justify-between text-sm font-extrabold text-[var(--app-ink)]">
                    <span>Estimated Total</span>
                    <span class="text-[#FF6B00] tabular-nums">{{ \App\Support\Money::format($total) }}</span>
                </div>
                <a href="{{ route('login') }}"
                   class="mp-btn mp-btn-terra w-full">
                    Sign in to Place Order
                </a>
            </div>
        @endauth
    @endif
</aside>

<script>
    window.selectOrderServiceMode = function (mode, btn) {
        const input = document.getElementById('orderDetailsServiceMode');
        if (input) input.value = mode;
        document.querySelectorAll('.order-mode-pill').forEach(function (pill) {
            const active = pill === btn;
            pill.classList.toggle('bg-[#FF6B00]', active);
            pill.classList.toggle('text-white', active);
            pill.classList.toggle('shadow-xs', active);
            pill.classList.toggle('text-[var(--app-ink-2)]', !active);
        });
    };
</script>
