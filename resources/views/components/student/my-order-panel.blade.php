@props([
    'cartSummary',
    'mode' => 'cart',
    'summaryOnly' => true,
])

@php
    $items = $cartSummary['items'] ?? [];
    $total = $cartSummary['total'] ?? 0;
    $discount = (int) ($cartSummary['discount'] ?? 0);
    $finalTotal = $cartSummary['finalTotal'] ?? $total;
    $unitsCount = $cartSummary['unitsCount'] ?? 0;
    $counterCount = $cartSummary['counterCount'] ?? 0;
    $walletBalance = auth()->check() ? (auth()->user()->wallet?->balance ?? 0) : 0;
    $canAfford = $walletBalance >= $finalTotal;
    $shortfall = max(0, $finalTotal - $walletBalance);
@endphp

<aside id="order-summary-panel" class="student-glass-card rounded-3xl p-5 sm:p-6">
    <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-[var(--app-line)]">
        <h2 class="text-base sm:text-lg font-extrabold text-[var(--app-ink)] tracking-tight">Order summary</h2>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] tabular-nums">
            {{ $unitsCount }} {{ \Illuminate\Support\Str::plural('item', $unitsCount) }}
        </span>
    </div>

    <div class="space-y-3 text-sm">
        <div class="flex items-center justify-between">
            <span class="text-[var(--app-ink-2)]">Pickup counters</span>
            <span class="font-bold text-[var(--app-ink)] tabular-nums">{{ $counterCount }} {{ \Illuminate\Support\Str::plural('window', $counterCount) }}</span>
        </div>
        <div class="flex items-center justify-between">
            <span class="text-[var(--app-ink-2)]">Pickup fee</span>
            <span class="font-extrabold text-emerald-600 dark:text-emerald-400">Free</span>
        </div>
        @if($discount > 0)
            <div class="flex items-center justify-between">
                <span class="text-[var(--app-ink-2)]">Discounts &amp; Points</span>
                <span class="font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">-{{ \App\Support\Money::format($discount) }}</span>
            </div>
        @endif
        @auth
            <div class="flex items-center justify-between">
                <span class="text-[var(--app-ink-2)]">Wallet balance</span>
                <span class="font-bold text-[var(--app-ink)] tabular-nums">{{ \App\Support\Money::format($walletBalance) }}</span>
            </div>
        @endauth
    </div>

    <div class="my-4 pt-4 border-t border-[var(--app-line)] flex items-baseline justify-between">
        <span class="text-sm font-extrabold text-[var(--app-ink)]">Total</span>
        <div class="text-right">
            <span class="block text-2xl font-extrabold text-[#FF6B00] tabular-nums">{{ \App\Support\Money::format($finalTotal) }}</span>
            <span class="block text-[11px] font-semibold text-[var(--app-ink-3)] tabular-nums">{{ \App\Support\Money::formatKhr($finalTotal) }}</span>
        </div>
    </div>

    @auth
        @if(! $canAfford)
            <div class="mb-4 p-3.5 rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/12 border border-[#FF6B00]/25 text-xs">
                <p class="font-extrabold text-[#C2410C] dark:text-[#FDBA74]">
                    You&rsquo;re {{ \App\Support\Money::format($shortfall) }} short
                </p>
                <p class="text-[var(--app-ink-2)] mt-0.5 leading-relaxed">
                    Top up at the cafeteria desk, or pay via KHQR / Counter Cash at checkout.
                </p>
            </div>

            <div class="space-y-2.5">
                <a href="{{ route('wallet.index') }}"
                   class="w-full mp-btn mp-btn-terra gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>View wallet balance</span>
                </a>
                <a href="{{ route('checkout') }}"
                   class="w-full py-2.5 px-4 rounded-full border border-[var(--app-line-2)] bg-[var(--app-bg)] text-[var(--app-ink)] text-xs font-extrabold flex items-center justify-center hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
                    Checkout with KHQR or Cash &rarr;
                </a>
            </div>
        @else
            <a href="{{ route('checkout') }}"
               class="w-full mp-btn mp-btn-terra gap-2">
                <span>Choose pickup slot</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @endif

        <div class="mt-4 pt-3.5 border-t border-[var(--app-line)] flex items-center justify-between text-xs">
            <a href="{{ route('menu.index') }}" class="font-extrabold text-[#FF6B00] hover:underline">
                + Add more dishes
            </a>

            <form action="{{ route('cart.clear') }}" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-[var(--app-ink-3)] hover:text-rose-600 font-semibold cursor-pointer transition-colors">
                    Clear cart
                </button>
            </form>
        </div>
    @else
        <a href="{{ route('login') }}"
           class="w-full mp-btn mp-btn-terra text-center block">
            Login to confirm order
        </a>
    @endauth
</aside>
