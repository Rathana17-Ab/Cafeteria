<x-layouts.public :title="__('Shopping Cart')">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Cart</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">My cart</h1>
            <p class="text-sm text-[var(--app-ink-2)] mt-1">Review your items before choosing a pickup slot.</p>
        </div>
        <a href="{{ route('menu.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
            <span aria-hidden="true">&larr;</span>
            <span>Back to menu</span>
        </a>
    </div>

    @if(empty($items))
        <div class="student-glass-card rounded-3xl text-center py-14 px-6">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] flex items-center justify-center mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-extrabold text-[var(--app-ink)]">Your tray is empty</h2>
            <p class="mt-1.5 text-sm text-[var(--app-ink-2)]">Browse campus stalls or add one of the quick pairings below.</p>
            <a href="{{ route('menu.index') }}" class="mt-5 mp-btn mp-btn-terra">
                <span>Browse menu</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <x-student.recommended-pairings :pairings="$cartSummary['pairings']" />
    @else
        @php($unitsCount = $cartSummary['unitsCount'] ?? count($items))
        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 min-w-0">
                <div class="student-glass-card rounded-3xl p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-[var(--app-line)]">
                        <h2 class="text-base font-extrabold text-[var(--app-ink)]">Your items</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] text-xs font-bold tabular-nums">
                            {{ $unitsCount }} {{ \Illuminate\Support\Str::plural('item', $unitsCount) }}
                        </span>
                    </div>

                    <div class="divide-y divide-[var(--app-line)]">
                        @foreach($items as $idx => $cartItem)
                            @php($dish = $cartItem['item'])
                            @php($qty = $cartItem['quantity'])
                            @php($visual = \App\Support\StudentDishVisual::forItem($dish, $idx))
                            <div class="py-4 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center gap-4">
                                <div class="flex items-center gap-3.5 flex-1 min-w-0">
                                    @if($dish->image_url)
                                        <img src="{{ $dish->image_url }}" alt="{{ $dish->name }}" class="w-14 h-14 rounded-2xl object-cover shrink-0">
                                    @else
                                        <div class="w-14 h-14 rounded-2xl {{ $visual['toneClass'] }} flex items-center justify-center shrink-0">
                                            <x-student.dish-icon :item="$dish" :index="$idx" size="md" />
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <h3 class="font-extrabold text-sm sm:text-base text-[var(--app-ink)] truncate">{{ $dish->name }}</h3>
                                        <p class="text-xs text-[var(--app-ink-2)] mt-0.5 tabular-nums">
                                            @if($dish->counter)
                                                <span class="font-semibold text-[#FF6B00]">{{ $dish->counter->name }}</span> &middot;
                                            @endif
                                            {{ \App\Support\Money::format($cartItem['unitPrice'] ?? $dish->price) }} each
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
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-4">
                                    <div class="inline-flex items-center gap-1 rounded-full bg-[var(--app-bg)] border border-[var(--app-line-2)] p-1">
                                        <form action="{{ route('cart.update', $dish) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="quantity" value="{{ max(0, $qty - 1) }}">
                                            <button type="submit"
                                                    class="w-7 h-7 rounded-full text-[var(--app-ink)] hover:bg-[var(--app-surface)] hover:text-[#FF6B00] text-sm font-extrabold flex items-center justify-center transition-colors cursor-pointer"
                                                    aria-label="Decrease {{ $dish->name }} quantity">
                                                &minus;
                                            </button>
                                        </form>

                                        <span class="min-w-[26px] text-center text-xs sm:text-sm font-extrabold text-[var(--app-ink)] tabular-nums">{{ $qty }}</span>

                                        <form action="{{ route('cart.update', $dish) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="quantity" value="{{ min(99, $qty + 1) }}">
                                            <button type="submit"
                                                    class="w-7 h-7 rounded-full bg-[#FF6B00] text-white hover:bg-[#E65F00] text-sm font-extrabold flex items-center justify-center transition-colors cursor-pointer"
                                                    aria-label="Increase {{ $dish->name }} quantity">
                                                +
                                            </button>
                                        </form>
                                    </div>

                                    <span class="font-extrabold text-sm sm:text-base text-[var(--app-ink)] tabular-nums min-w-[68px] text-right">
                                        {{ \App\Support\Money::format($cartItem['subtotal']) }}
                                    </span>

                                    <form action="{{ route('cart.remove', $dish) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-[var(--app-ink-3)] hover:text-rose-600 hover:bg-rose-500/10 transition-colors cursor-pointer"
                                                title="Remove item"
                                                aria-label="Remove {{ $dish->name }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @auth
                    <!-- Promo Code & Bite Points Rewards Card -->
                    <div class="student-glass-card rounded-3xl p-5 sm:p-6 mt-5 grid sm:grid-cols-2 gap-4">
                        <div>
                            <h3 class="text-sm font-extrabold text-[var(--app-ink)] mb-2">Promo Code</h3>
                            @if(!empty($cartSummary['promoCode']))
                                <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/25 text-xs">
                                    <div>
                                        <span class="font-extrabold text-emerald-700 dark:text-emerald-300">{{ $cartSummary['promoCode'] }}</span>
                                        <span class="text-[var(--app-ink-2)] ml-1">(-{{ \App\Support\Money::format($cartSummary['promoDiscount'] ?? 0) }})</span>
                                    </div>
                                    <form action="{{ route('cart.promo.remove') }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Remove promo code" aria-label="Remove promo code" class="w-7 h-7 rounded-full flex items-center justify-center text-rose-500 hover:bg-rose-500/12 cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span class="sr-only">Remove</span>
                                        </button>
                                    </form>
                                </div>
                            @else
                                <form action="{{ route('cart.promo.apply') }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text"
                                           name="promo_code"
                                           placeholder="Enter code (e.g. CAMPUS10)"
                                           class="flex-1 min-w-0 h-10 px-3.5 rounded-xl bg-[var(--app-bg)] border border-[var(--app-line-2)] text-xs font-semibold text-[var(--app-ink)] placeholder:text-[var(--app-ink-3)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15">
                                    <button type="submit" class="h-10 px-4 rounded-xl bg-[#FF6B00] hover:bg-[#E65F00] text-white text-xs font-extrabold cursor-pointer transition-colors">
                                        Apply
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-sm font-extrabold text-[var(--app-ink)] mb-2">Bite Points Rewards</h3>
                            @php($pointsOn = (bool) session()->get('redeem_bite_points', false))
                            <form action="{{ route('cart.points.toggle') }}" method="POST" class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl bg-[#FFF4E6]/75 dark:bg-[#FF6B00]/12 border border-[#FF6B00]/20">
                                @csrf
                                <div class="text-xs">
                                    <p class="font-extrabold text-[var(--app-ink)] tabular-nums">{{ number_format((int) (auth()->user()->bite_points ?? 0)) }} pts available</p>
                                    <p class="text-[11px] text-[var(--app-ink-2)]">Redeem 100 pts = $1.00 off</p>
                                </div>
                                <button type="submit"
                                        @if((int)(auth()->user()->bite_points ?? 0) < 100 && !$pointsOn) disabled @endif
                                        class="px-3.5 py-1.5 rounded-full text-xs font-extrabold cursor-pointer disabled:opacity-45 transition-colors {{ $pointsOn ? 'bg-[#FF6B00] text-white' : 'bg-[var(--app-surface)] border border-[#FF6B00]/35 text-[#FF6B00] hover:bg-[#FF6B00] hover:text-white' }}">
                                    {{ $pointsOn ? 'Applied' : 'Redeem' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endauth

                <x-student.recommended-pairings :pairings="$cartSummary['pairings']" />
            </div>

            <div class="lg:col-span-4 lg:sticky lg:top-20">
                <x-student.my-order-panel :cart-summary="$cartSummary" mode="cart" :summary-only="true" />
            </div>
        </div>
    @endif
</x-layouts.public>
