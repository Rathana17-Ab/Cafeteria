@props(['cartSummary'])

@php
    $items = $cartSummary['items'] ?? [];
    $unitsCount = $cartSummary['unitsCount'] ?? 0;
    $total = $cartSummary['total'] ?? 0;
    $firstDishName = $items[0]['item']->name ?? '';
    $extraPositions = max(0, count($items) - 1);
@endphp

@if($unitsCount > 0)
    @push('bottom-bar')
        <div data-student-bottom-bar class="xl:hidden sticky bottom-[66px] lg:bottom-0 z-30 px-3 sm:px-6 pb-2.5 pt-1 pointer-events-none">
            <div class="max-w-4xl mx-auto rounded-2xl bg-[#1E293B] dark:bg-[#FF7A1A] text-white px-4 py-3 shadow-xl border border-white/10 flex items-center justify-between gap-3 pointer-events-auto">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-[#FF6B00] dark:bg-white/20 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-extrabold text-white truncate">
                            {{ $unitsCount }} {{ \Illuminate\Support\Str::plural('item', $unitsCount) }} in your cart
                        </p>
                        @if($firstDishName !== '')
                            <p class="text-[11px] text-white/75 truncate">
                                {{ $firstDishName }}@if($extraPositions > 0) + {{ $extraPositions }} more @endif
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <span class="text-base sm:text-lg font-extrabold text-white tabular-nums">
                        {{ \App\Support\Money::format($total) }}
                    </span>
                    <a href="{{ route('cart.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#FF6B00] dark:bg-white hover:bg-[#E55F00] text-white dark:text-[#FF6B00] text-xs font-extrabold transition-colors shadow-xs">
                        <span>View cart</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    @endpush
@endif
