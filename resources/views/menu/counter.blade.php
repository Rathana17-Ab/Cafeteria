<x-layouts.public :title="$counter->name">
    @php
        $ahead = $queueMetric['orders_ahead'] ?? 0;
        $wait = $queueMetric['est_wait_mins'] ?? 4;
    @endphp

    <div class="flex flex-col xl:flex-row gap-6 lg:gap-7 items-start">
        <div class="flex-1 min-w-0 w-full">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00]">
                    Campus Stalls &middot; {{ $counter->name }}
                </p>
                <a href="{{ route('menu.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
                    <span aria-hidden="true">&larr;</span>
                    <span>All campus stalls</span>
                </a>
            </div>

            <!-- Counter Showcase Banner (Android Orange Gradient Hero) -->
            <section class="student-hero-mint rounded-3xl px-6 py-6 sm:px-8 sm:py-7 mb-5 relative overflow-hidden">
                <div class="pointer-events-none absolute -right-10 -top-10 w-44 h-44 rounded-full bg-white/12 blur-2xl" aria-hidden="true"></div>
                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                    <div class="max-w-2xl">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $counter->isActive() ? 'bg-white text-[#FF6B00]' : 'bg-black/25 text-white' }}">
                                {{ $counter->isActive() ? 'Open Now' : ucfirst($counter->status) }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-black/18 text-white text-xs font-semibold tabular-nums">
                                @if($ahead === 0)
                                    No queue &middot; ~{{ $wait }} min prep
                                @else
                                    {{ $ahead }} {{ \Illuminate\Support\Str::plural('order', $ahead) }} in queue &middot; ~{{ $wait }} min est.
                                @endif
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-white/16 text-white text-xs font-bold tabular-nums">
                                {{ $items->count() }} {{ \Illuminate\Support\Str::plural('dish', $items->count()) }}
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
                            {{ $counter->name }}
                        </h1>
                        <p class="text-sm sm:text-base text-white/90 mt-1.5 leading-relaxed">
                            @if($counter->description)
                                {{ $counter->description }}
                            @else
                                Freshly prepared food from {{ $counter->name }} &mdash; pre-order now and pick up cleanly without waiting in line.
                            @endif
                        </p>
                    </div>

                    @if($counter->location || !empty($counter->operating_hours))
                        <div class="rounded-2xl bg-black/18 backdrop-blur-xs border border-white/20 px-5 py-4 shrink-0 text-xs space-y-2 min-w-[200px]">
                            @if($counter->location)
                                <div>
                                    <span class="text-white/75 block uppercase tracking-wider text-[10px] font-bold">Pickup Window</span>
                                    <span class="font-extrabold text-white text-sm">{{ $counter->location }}</span>
                                </div>
                            @endif
                            <div>
                                <span class="text-white/75 block uppercase tracking-wider text-[10px] font-bold">Current Prep Wait</span>
                                <span class="font-extrabold text-white text-sm tabular-nums">~{{ $wait }} minutes</span>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <!-- Switch Between Campus Counters -->
            @if($otherCounters->count() > 1)
                <div class="app-h-scroll flex items-center gap-2 overflow-x-auto pb-1 mb-5">
                    <a href="{{ route('menu.index') }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] shrink-0 transition-colors">
                        All stalls
                    </a>
                    @foreach($otherCounters as $stall)
                        <a href="{{ route('menu.counter', $stall) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs shrink-0 transition-colors {{ $stall->id === $counter->id ? 'bg-[#FF6B00] text-white font-extrabold shadow-xs' : 'bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink)] font-semibold hover:border-[#FF6B00] hover:text-[#FF6B00]' }}">
                            <span>{{ $stall->name }}</span>
                            <span class="{{ $stall->id === $counter->id ? 'text-white/85' : 'text-[var(--app-ink-3)]' }} tabular-nums">{{ $stall->available_dishes_count }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            @if($items->isEmpty())
                <div class="student-glass-card rounded-2xl text-center py-14 px-6">
                    <h2 class="text-base font-extrabold text-[var(--app-ink)]">No dishes available right now</h2>
                    <p class="text-sm text-[var(--app-ink-2)] mt-1.5">{{ $counter->name }} doesn&rsquo;t have live menu items listed yet.</p>
                    <a href="{{ route('menu.index') }}" class="mt-5 mp-btn mp-btn-terra">
                        Browse other stalls &rarr;
                    </a>
                </div>
            @else
                <!-- Search & Category Filter Within Stall -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                    <div class="flex items-center gap-2 flex-wrap">
                        <button
                            type="button"
                            data-cat-filter="all"
                            onclick="selectStallCategory('all', this)"
                            class="stall-cat-pill student-pill-active px-4 py-1.5 rounded-full text-xs font-bold bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink)] hover:border-[#FF6B00] cursor-pointer transition-colors"
                        >
                            All categories
                        </button>
                        @foreach($categories as $group)
                            <button
                                type="button"
                                data-cat-filter="{{ $group['id'] }}"
                                onclick="selectStallCategory('{{ $group['id'] }}', this)"
                                class="stall-cat-pill inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-bold bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink)] hover:border-[#FF6B00] cursor-pointer transition-colors"
                            >
                                <span>{{ $group['name'] }}</span>
                                <span class="opacity-70 tabular-nums">{{ $group['items']->count() }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="relative sm:w-64 shrink-0">
                        <label for="stallDishSearch" class="sr-only">Search dishes at {{ $counter->name }}</label>
                        <svg class="w-4 h-4 text-[var(--app-ink-3)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input
                            id="stallDishSearch"
                            type="search"
                            placeholder="Search {{ $counter->name }}..."
                            oninput="filterStallMenu()"
                            class="w-full h-10 pl-10 pr-4 rounded-xl bg-[var(--app-surface)] border border-[var(--app-line-2)] text-xs sm:text-sm text-[var(--app-ink)] placeholder:text-[var(--app-ink-3)] focus:outline-none focus:ring-2 focus:ring-[#FF6B00]/15 focus:border-[#FF6B00]"
                        >
                    </div>
                </div>

                @foreach($categories as $group)
                    <section data-category-id="{{ $group['id'] }}" class="stall-category-section mb-9">
                        <div class="flex items-baseline gap-2.5 mb-4">
                            <h2 class="text-lg sm:text-xl font-extrabold text-[var(--app-ink)] tracking-tight">{{ $group['name'] }}</h2>
                            <span class="text-xs font-semibold text-[var(--app-ink-3)] tabular-nums">
                                {{ $group['items']->count() }} {{ \Illuminate\Support\Str::plural('dish', $group['items']->count()) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                            @foreach($group['items'] as $idx => $item)
                                <x-student.dish-card
                                    :item="$item"
                                    :category-name="$group['name']"
                                    :index="$idx"
                                    :show-counter="false"
                                    :is-favorited="in_array($item->id, $favoriteIds ?? [], true)"
                                />
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div id="stallEmptySearch" class="hidden student-glass-card rounded-2xl text-center py-12 px-6">
                    <p class="text-base font-extrabold text-[var(--app-ink)]">No dishes match your filter.</p>
                </div>
            @endif
        </div>

        <div class="w-full xl:w-[356px] xl:sticky xl:top-20 shrink-0">
            <x-student.order-details-panel :cart-summary="$cartSummary" :promo-codes="$promoCodes ?? collect()" />
        </div>
    </div>

    <x-student.bottom-cart-bar :cart-summary="$cartSummary" />
    <x-student.dish-spotlight-modal />

    <script>
        window.__stallCatFilter = 'all';

        function selectStallCategory(catId, btn) {
            window.__stallCatFilter = catId;
            document.querySelectorAll('.stall-cat-pill').forEach(pill => {
                pill.classList.toggle('student-pill-active', pill === btn);
            });
            filterStallMenu();
        }

        function filterStallMenu() {
            const raw = document.getElementById('stallDishSearch')?.value || '';
            const q = raw.toLowerCase().trim();
            let totalVisible = 0;

            document.querySelectorAll('.stall-category-section').forEach(section => {
                const catMatches = window.__stallCatFilter === 'all' || section.dataset.categoryId === String(window.__stallCatFilter);
                let sectionVisible = 0;

                section.querySelectorAll('.menu-dish-card').forEach(card => {
                    const match = catMatches && (!q || (card.dataset.search || '').includes(q));
                    card.style.display = match ? '' : 'none';
                    if (match) sectionVisible++;
                });

                section.style.display = sectionVisible > 0 ? '' : 'none';
                totalVisible += sectionVisible;
            });

            const empty = document.getElementById('stallEmptySearch');
            if (empty) empty.classList.toggle('hidden', totalVisible > 0);
        }
    </script>
</x-layouts.public>
