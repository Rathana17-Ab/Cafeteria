<x-layouts.public :title="$category->name">
    <div class="flex flex-col xl:flex-row gap-6 lg:gap-7 items-start">
        <div class="flex-1 min-w-0 w-full">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[var(--app-line)]">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">Campus Menu &middot; Category</p>
                    <div class="flex items-baseline gap-3">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">{{ $category->name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] text-xs font-bold tabular-nums">
                            {{ $category->menuItems->count() }} {{ \Illuminate\Support\Str::plural('dish', $category->menuItems->count()) }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('menu.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
                    <span aria-hidden="true">&larr;</span>
                    <span>Back to menu</span>
                </a>
            </div>

            @if($category->menuItems->isEmpty())
                <div class="student-glass-card rounded-2xl text-center py-14 px-6">
                    <p class="text-sm font-semibold text-[var(--app-ink-2)]">No items available in this category.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    @foreach($category->menuItems as $idx => $item)
                        <x-student.dish-card
                            :item="$item"
                            :category-name="$category->name"
                            :index="$idx"
                            :is-favorited="in_array($item->id, $favoriteIds ?? [], true)"
                        />
                    @endforeach
                </div>
            @endif
        </div>

        <div class="w-full xl:w-[356px] xl:sticky xl:top-20 shrink-0">
            <x-student.order-details-panel :cart-summary="$cartSummary" :promo-codes="$promoCodes ?? collect()" />
        </div>
    </div>

    <x-student.bottom-cart-bar :cart-summary="$cartSummary" />
    <x-student.dish-spotlight-modal />
</x-layouts.public>
