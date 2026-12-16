<x-layouts.public :title="__('Menu')" :full-bleed="true">
    @php
        $nonEmptyCategories = $categories->filter(fn ($c) => $c->menuItems->isNotEmpty());
        $totalDishes = $nonEmptyCategories->sum(fn ($c) => $c->menuItems->count());
        $availableCounters = $nonEmptyCategories
            ->flatMap->menuItems
            ->pluck('counter')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
        $initialFavoritesOnly = request()->boolean('favorites');
        $initialSearch = (string) request('q', '');
        $stationsCount = isset($counters) ? $counters->count() : $availableCounters->count();
    @endphp

    <!-- Android App Top Hero & Promo Banner Showcase -->
    <section class="bg-[var(--app-bg)] pt-5 sm:pt-7 pb-4">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
                <!-- Primary Android Orange Hero Card -->
                <div class="lg:col-span-8 relative rounded-3xl overflow-hidden bg-gradient-to-br from-[#FF6B00] via-[#FF7A1A] to-[#FF9436] text-white p-6 sm:p-9 shadow-[0_18px_40px_-18px_rgba(255,107,0,0.48)] flex flex-col justify-between">
                    <div class="pointer-events-none absolute -right-12 -top-12 w-56 h-56 rounded-full bg-white/12 blur-2xl" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute right-8 -bottom-16 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl" aria-hidden="true"></div>

                    <div class="relative z-10">
                        <div class="flex flex-wrap items-center gap-2 mb-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-[#FF6B00] text-xs font-extrabold tracking-tight shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
                                </svg>
                                <span>Skip the Break Rush</span>
                            </span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-black/15 backdrop-blur-xs text-white/95 text-xs font-semibold tabular-nums">
                                Today&rsquo;s campus menu &middot; {{ $totalDishes }} {{ \Illuminate\Support\Str::plural('dish', $totalDishes) }}
                                @if($availableCounters->isNotEmpty())
                                    &middot; {{ $availableCounters->count() }} {{ \Illuminate\Support\Str::plural('stall', $availableCounters->count()) }}
                                @endif
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-[1.12] text-white max-w-2xl">
                            Discover Your Perfect Meal, Fresh From Campus Stalls
                        </h1>

                        <p class="text-sm sm:text-base text-white/90 max-w-xl mt-3 leading-relaxed">
                            Order ahead between classes, customize spice &amp; add-ons just like the mobile app, and pick up your tray hot when your ticket flashes ready.
                        </p>
                    </div>

                    <div class="relative z-10 mt-6 flex flex-wrap items-center gap-2.5">
                        <a href="#menuCatalog"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white text-[#FF6B00] hover:bg-[#FFF4E6] text-xs sm:text-sm font-extrabold shadow-sm transition-all">
                            <span>Order Now</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        @if(isset($counters) && $counters->isNotEmpty())
                            <a href="#stalls"
                               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white/16 hover:bg-white/25 border border-white/25 text-white text-xs sm:text-sm font-bold transition-all">
                                <span>Browse Stalls ({{ $stationsCount }})</span>
                            </a>
                        @endif
                        <button type="button"
                                onclick="window.openPickupBoardDrawer()"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-black/18 hover:bg-black/28 text-white text-xs sm:text-sm font-bold transition-all cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                            <span>Live Pickup Board</span>
                        </button>
                    </div>
                </div>

                <!-- Right Dual App Feature Cards (Matching Android Banner Carousel Cards) -->
                <div class="lg:col-span-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4">
                    <div class="student-glass-card rounded-2xl p-5 flex items-start gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-[#FF6B00]">Fast Pass Pickup</span>
                            <h2 class="text-sm sm:text-base font-extrabold text-[var(--app-ink)] mt-0.5">Ready in ~5 Minutes</h2>
                            <p class="text-xs text-[var(--app-ink-2)] mt-1 leading-relaxed">
                                Pick your exact break slot and track live kitchen prep without queuing at the counter.
                            </p>
                        </div>
                    </div>

                    <div class="student-glass-card rounded-2xl p-5 flex items-start gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Wallet &amp; Bite Points</span>
                            <h2 class="text-sm sm:text-base font-extrabold text-[var(--app-ink)] mt-0.5">Bakong KHQR &amp; Rewards</h2>
                            <p class="text-xs text-[var(--app-ink-2)] mt-1 leading-relaxed">
                                Pay cleanly via Campus Wallet or instant KHQR and earn Bite Points on every completed order.
                            </p>
                            @auth
                                <a href="{{ route('wallet.index') }}" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#FF6B00] hover:underline mt-2">
                                    <span>Open Wallet</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Active Order Tracker Strip -->
    @if(isset($activeOrders) && $activeOrders->isNotEmpty())
        <section class="py-3 bg-[var(--app-bg)]" aria-label="Active Order Progress">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl bg-[#FFF4E6]/85 dark:bg-[#1E2634] border border-[#FF6B00]/20 p-4">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#FF6B00] animate-ping"></span>
                            <span class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00]">Live Kitchen Progress</span>
                        </div>
                        <button type="button"
                                onclick="window.openPickupBoardDrawer()"
                                class="text-xs font-extrabold text-[#FF6B00] hover:underline cursor-pointer">
                            Open Pickup Board &rarr;
                        </button>
                    </div>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($activeOrders as $activeOrder)
                            @php
                                $isReady = $activeOrder->status->value === 'ready';
                                $pct = match ($activeOrder->status->value) {
                                    'pending' => 25,
                                    'preparing' => 65,
                                    'ready' => 100,
                                    default => 100,
                                };
                            @endphp
                            <a href="{{ route('orders.show', $activeOrder) }}"
                               class="student-glass-card rounded-2xl p-3.5 hover:border-[#FF6B00] transition-all no-underline block">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="font-mono text-xs font-extrabold text-[var(--app-ink)]">#{{ $activeOrder->reference_no ?? $activeOrder->id }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $isReady ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-[#FFF4E6] dark:bg-[#FF6B00]/20 text-[#FF6B00]' }}">
                                        {{ $activeOrder->status->label() }}
                                    </span>
                                </div>
                                <p class="text-xs text-[var(--app-ink-2)] truncate">
                                    {{ $activeOrder->counter?->name ?? 'Main Station' }} &middot; {{ $activeOrder->pickupSlotLabel() }}
                                </p>
                                <div class="mt-2.5 h-1.5 rounded-full bg-black/8 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full {{ $isReady ? 'bg-emerald-500' : 'bg-[#FF6B00]' }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- Main Interactive App Menu & Sticky Order Tray -->
    <section id="menuCatalog" class="py-6 sm:py-8 bg-[var(--app-bg)]" aria-label="Campus Menu Catalog">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col xl:flex-row gap-6 lg:gap-7 items-start">
                <!-- Left/Center Menu & Filters -->
                <div class="flex-1 min-w-0 w-full">
                    <!-- Category Pills Strip (Android Horizontal Category Chips) -->
                    <section class="mb-4" aria-label="Categories">
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <div>
                                <h2 class="text-lg sm:text-xl font-extrabold text-[var(--app-ink)] tracking-tight">Categories</h2>
                            </div>
                            @auth
                                <button type="button"
                                        id="favFilterBtn"
                                        onclick="toggleFavoritesFilter(this)"
                                        aria-pressed="{{ $initialFavoritesOnly ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition-all cursor-pointer {{ $initialFavoritesOnly ? 'bg-rose-500 text-white border-rose-500 shadow-xs' : 'bg-[var(--app-surface)] border-[var(--app-line-2)] text-[var(--app-ink)] hover:border-rose-400 hover:text-rose-500' }}">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                                    <span>Favourites</span>
                                </button>
                            @endauth
                        </div>

                        @if($nonEmptyCategories->isNotEmpty())
                            <div class="app-h-scroll flex items-center gap-2 overflow-x-auto pb-1">
                                <button type="button"
                                        data-cat-filter="all"
                                        onclick="selectCategoryFilter('all', this)"
                                        class="menu-cat-pill student-pill-active inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink)] shrink-0 cursor-pointer transition-all">
                                    <span>All dishes</span>
                                    <span class="text-[11px] opacity-75 tabular-nums">{{ $totalDishes }}</span>
                                </button>

                                @foreach($nonEmptyCategories as $category)
                                    <button type="button"
                                            data-cat-filter="{{ $category->id }}"
                                            onclick="selectCategoryFilter('{{ $category->id }}', this)"
                                            class="menu-cat-pill inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-[var(--app-surface)] border border-[var(--app-line-2)] text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] shrink-0 cursor-pointer transition-all">
                                        <span>{{ $category->name }}</span>
                                        <span class="text-[11px] opacity-65 tabular-nums">{{ $category->menuItems->count() }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <!-- Sticky Search, Stall Filter & Dietary Chips Bar -->
                    <div class="sticky top-[76px] z-20 mb-6 rounded-2xl p-3 sm:p-3.5 bg-[var(--app-surface)]/95 backdrop-blur-md border border-[var(--app-line)] shadow-sm">
                        <div class="flex flex-wrap items-center gap-2.5 mb-2.5">
                            <div class="relative flex-1 min-w-[210px]">
                                <label for="menuSearchInput" class="sr-only">Search dishes or stalls</label>
                                <svg class="w-4 h-4 text-[var(--app-ink-3)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input id="menuSearchInput"
                                       type="search"
                                       value="{{ $initialSearch }}"
                                       placeholder="Search food, drinks, or campus stalls..."
                                       oninput="applyMenuFilters()"
                                       class="w-full h-10 pl-10 pr-4 rounded-xl bg-[var(--app-bg)] border border-[var(--app-line-2)] text-xs sm:text-sm text-[var(--app-ink)] placeholder:text-[var(--app-ink-3)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15 transition-all">
                            </div>

                            @if($availableCounters->isNotEmpty())
                                <select id="stallFilterSelect"
                                        onchange="applyMenuFilters()"
                                        aria-label="Filter by stall"
                                        class="h-10 min-w-[144px] px-3.5 rounded-xl bg-[var(--app-bg)] border border-[var(--app-line-2)] text-xs font-bold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00] cursor-pointer">
                                    <option value="all">All stalls</option>
                                    @foreach($availableCounters as $counter)
                                        <option value="{{ $counter->id }}">{{ $counter->name }}</option>
                                    @endforeach
                                </select>
                            @endif

                            <select id="menuSortSelect"
                                    onchange="applyMenuFilters()"
                                    aria-label="Sort dishes"
                                    class="h-10 min-w-[154px] px-3.5 rounded-xl bg-[var(--app-bg)] border border-[var(--app-line-2)] text-xs font-bold text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00] cursor-pointer">
                                <option value="featured">Sort: Featured</option>
                                <option value="rating_desc">Sort: Top Rated</option>
                                <option value="price_asc">Sort: Price Low &rarr; High</option>
                                <option value="price_desc">Sort: Price High &rarr; Low</option>
                            </select>

                            <button type="button"
                                    data-student-more-filters
                                    aria-haspopup="dialog"
                                    class="h-10 px-3.5 rounded-xl bg-[var(--app-bg)] border border-[var(--app-line-2)] text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] inline-flex items-center gap-1.5 cursor-pointer transition-colors shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/>
                                </svg>
                                <span>Filters</span>
                            </button>
                        </div>

                        <!-- Dietary Quick Chips -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-bold text-[var(--app-ink-3)] mr-1">Dietary:</span>
                            <button type="button"
                                    data-diet-filter="all"
                                    aria-pressed="true"
                                    onclick="selectDietaryFilter('all', this)"
                                    class="diet-pill px-3 py-1 rounded-full text-xs font-bold bg-[#FF6B00] text-white border border-[#FF6B00] cursor-pointer transition-all">
                                All Dishes
                            </button>
                            @foreach($dietaryTags as $tagKey => $tagLabel)
                                <button type="button"
                                        data-diet-filter="{{ $tagKey }}"
                                        aria-pressed="false"
                                        onclick="selectDietaryFilter('{{ $tagKey }}', this)"
                                        class="diet-pill px-3 py-1 rounded-full text-xs font-semibold bg-[var(--app-bg)] text-[var(--app-ink-2)] border border-[var(--app-line)] hover:border-[#FF6B00] hover:text-[#FF6B00] cursor-pointer transition-all">
                                    {{ $tagLabel }}
                                </button>
                            @endforeach

                            <span id="studentAppliedClearWrap" class="hidden items-center gap-2 ml-1">
                                <span class="text-[11px] font-semibold text-[var(--app-ink-3)]">Filtered</span>
                                <button type="button"
                                        onclick="resetAllMenuFilters()"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] hover:bg-[#FF6B00] hover:text-white cursor-pointer transition-colors">
                                    Clear all
                                </button>
                            </span>
                        </div>
                    </div>

                    <!-- Flat Sorted Grid (shown when Sort != Featured) -->
                    <div id="sortedDishesWrap" class="hidden mb-10">
                        <div id="sortedDishesGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5"></div>
                    </div>

                    <!-- Category Dish Sections -->
                    @forelse($nonEmptyCategories as $category)
                        <section class="mb-9 menu-category-section" data-cat-section="{{ $category->id }}">
                            <div class="flex items-center justify-between gap-4 mb-4">
                                <div class="flex items-baseline gap-2.5">
                                    <h3 class="text-lg sm:text-xl font-extrabold text-[var(--app-ink)] tracking-tight">{{ $category->name }}</h3>
                                    <span class="text-xs font-semibold text-[var(--app-ink-3)] tabular-nums section-visible-count">
                                        {{ $category->menuItems->count() }} {{ \Illuminate\Support\Str::plural('dish', $category->menuItems->count()) }}
                                    </span>
                                </div>

                                <a href="{{ route('menu.show', $category) }}"
                                   class="inline-flex items-center gap-1 text-xs font-extrabold text-[#FF6B00] hover:underline">
                                    <span>See all</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 category-dish-grid">
                                @foreach($category->menuItems as $idx => $item)
                                    <x-student.dish-card
                                        :item="$item"
                                        :category-name="$category->name"
                                        :index="$idx"
                                        :is-favorited="in_array($item->id, $favoriteIds, true)"
                                    />
                                @endforeach
                            </div>
                        </section>
                    @empty
                        <div class="student-glass-card rounded-2xl text-center py-14 px-6">
                            <div class="w-12 h-12 rounded-2xl bg-[#FFF4E6] text-[#FF6B00] flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                                </svg>
                            </div>
                            <p class="text-base font-extrabold text-[var(--app-ink)] mb-1">Menu is empty right now</p>
                            <p class="text-sm text-[var(--app-ink-2)]">Check back shortly or browse our open food counters.</p>
                        </div>
                    @endforelse

                    <!-- Empty Filter State -->
                    <div id="menuEmptyFilter" class="hidden student-glass-card rounded-2xl text-center py-14 px-6 mb-8">
                        <div class="w-12 h-12 rounded-2xl bg-[#FFF4E6] text-[#FF6B00] flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <p class="text-base font-extrabold text-[var(--app-ink)]">No dishes match your filters</p>
                        <p class="text-xs sm:text-sm text-[var(--app-ink-2)] mt-1">Try clearing your search, dietary tag, or favourite filter.</p>
                        <button type="button"
                                onclick="resetAllMenuFilters()"
                                class="mt-4 mp-btn mp-btn-terra">
                            Reset filters
                        </button>
                    </div>
                </div>

                <!-- Right Sticky Order Details Tray -->
                <div class="w-full xl:w-[356px] xl:sticky xl:top-20 shrink-0">
                    <x-student.order-details-panel :cart-summary="$cartSummary" :promo-codes="$promoCodes" />
                </div>
            </div>
        </div>
    </section>

    <!-- Campus Stalls / Counters Directory (Clean Android Card Grid) -->
    @if(isset($counters) && $counters->isNotEmpty())
        <section id="stalls" class="py-10 sm:py-14 bg-[var(--app-bg)] border-t border-[var(--app-line)]" aria-label="Explore by counter">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] block mb-1">Explore by counter</span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">
                            Campus Food Stalls
                        </h2>
                    </div>

                    <button type="button"
                            onclick="window.openPickupBoardDrawer()"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] text-xs font-extrabold hover:bg-[#FF6B00] hover:text-white transition-colors cursor-pointer">
                        <span class="w-2 h-2 rounded-full bg-current"></span>
                        <span>View live station pickup board &rarr;</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    @foreach($counters as $counter)
                        @php
                            $metric = $queueMetrics->get($counter->id, ['orders_ahead' => 0, 'est_wait_mins' => 4]);
                        @endphp
                        <article class="student-glass-card rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-[#FF6B00]/50 transition-all">
                            <div>
                                <div class="flex items-start justify-between gap-3 mb-3">
                                    <div class="w-11 h-11 rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1.5-5h15L21 9M4 9h16v10a2 2 0 01-2 2H6a2 2 0 01-2-2V9zm5 4h6"/>
                                        </svg>
                                    </div>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $metric['orders_ahead'] === 0 ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' : 'bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00]' }} tabular-nums">
                                        ~{{ $metric['est_wait_mins'] }}m wait
                                    </span>
                                </div>

                                <h3 class="text-base sm:text-lg font-extrabold text-[var(--app-ink)] leading-snug">
                                    {{ $counter->name }}
                                </h3>
                                <p class="text-xs font-semibold text-[var(--app-ink-2)] mt-0.5">
                                    {{ $counter->location ?: 'Campus Food Hall' }}
                                </p>
                            </div>

                            <div class="pt-3.5 border-t border-[var(--app-line)] flex items-center justify-between gap-3">
                                <div class="text-xs text-[var(--app-ink-2)] tabular-nums">
                                    <span class="font-bold text-[var(--app-ink)]">{{ $counter->available_dishes_count }}</span> dishes
                                    &middot;
                                    <span>{{ $metric['orders_ahead'] }} {{ \Illuminate\Support\Str::plural('order', $metric['orders_ahead']) }} ahead</span>
                                </div>

                                <a href="{{ route('menu.counter', $counter) }}"
                                   class="inline-flex items-center gap-1 px-3.5 py-2 rounded-full bg-[#FF6B00] hover:bg-[#E65F00] text-white text-xs font-extrabold transition-colors shrink-0">
                                    <span>Explore food</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-student.bottom-cart-bar :cart-summary="$cartSummary" />
    <x-student.dish-spotlight-modal />

    <script>
        (function () {
            let activeCategory = 'all';
            let activeDietary = 'all';
            let favoritesOnly = @json($initialFavoritesOnly);

            window.syncMenuSearchFromHeader = function (val) {
                const input = document.getElementById('menuSearchInput');
                if (input && input.value !== val) {
                    input.value = val;
                    window.applyMenuFilters();
                }
            };

            window.__onMenuHeaderSearchSubmit = function (e) {
                if (document.getElementById('menuSearchInput')) {
                    e.preventDefault();
                    window.applyMenuFilters();
                    document.getElementById('menuCatalog')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return false;
                }
                return true;
            };

            window.selectCategoryFilter = function (catId, btn) {
                activeCategory = String(catId || 'all');
                document.querySelectorAll('.menu-cat-pill').forEach(function (pill) {
                    pill.classList.toggle('student-pill-active', pill === btn);
                });
                window.applyMenuFilters();
            };

            window.selectDietaryFilter = function (tag, btn) {
                activeDietary = String(tag || 'all');
                document.querySelectorAll('.diet-pill').forEach(function (pill) {
                    const active = pill === btn;
                    pill.setAttribute('aria-pressed', active ? 'true' : 'false');
                    pill.classList.toggle('bg-[#FF6B00]', active);
                    pill.classList.toggle('text-white', active);
                    pill.classList.toggle('border-[#FF6B00]', active);
                    pill.classList.toggle('font-bold', active);
                    pill.classList.toggle('bg-[var(--app-bg)]', !active);
                    pill.classList.toggle('text-[var(--app-ink-2)]', !active);
                    pill.classList.toggle('border-[var(--app-line)]', !active);
                    pill.classList.toggle('font-semibold', !active);
                });
                window.applyMenuFilters();
            };

            window.toggleFavoritesFilter = function (btn) {
                favoritesOnly = !favoritesOnly;
                btn.setAttribute('aria-pressed', favoritesOnly ? 'true' : 'false');
                btn.classList.toggle('bg-rose-500', favoritesOnly);
                btn.classList.toggle('text-white', favoritesOnly);
                btn.classList.toggle('border-rose-500', favoritesOnly);
                btn.classList.toggle('bg-[var(--app-surface)]', !favoritesOnly);
                btn.classList.toggle('border-[var(--app-line-2)]', !favoritesOnly);
                btn.classList.toggle('text-[var(--app-ink)]', !favoritesOnly);
                window.applyMenuFilters();
            };

            window.resetAllMenuFilters = function () {
                const searchInput = document.getElementById('menuSearchInput');
                const headerInput = document.getElementById('headerGlobalSearch');
                const stallSelect = document.getElementById('stallFilterSelect');
                const sortSelect = document.getElementById('menuSortSelect');
                if (searchInput) searchInput.value = '';
                if (headerInput) headerInput.value = '';
                if (stallSelect) stallSelect.value = 'all';
                if (sortSelect) sortSelect.value = 'featured';
                activeCategory = 'all';
                activeDietary = 'all';
                favoritesOnly = false;
                document.querySelectorAll('.menu-cat-pill').forEach((p, idx) => p.classList.toggle('student-pill-active', idx === 0));
                const allDietBtn = document.querySelector('[data-diet-filter="all"]');
                if (allDietBtn) window.selectDietaryFilter('all', allDietBtn);
                const favBtn = document.getElementById('favFilterBtn');
                if (favBtn) {
                    favBtn.classList.remove('bg-rose-500', 'text-white', 'border-rose-500');
                    favBtn.classList.add('bg-[var(--app-surface)]', 'border-[var(--app-line-2)]', 'text-[var(--app-ink)]');
                    favBtn.setAttribute('aria-pressed', 'false');
                }
                window.applyMenuFilters();
            };

            window.applyMenuFilters = function () {
                const query = (document.getElementById('menuSearchInput')?.value || '').trim().toLowerCase();
                const selectedStall = document.getElementById('stallFilterSelect')?.value || 'all';
                const sortBy = document.getElementById('menuSortSelect')?.value || 'featured';
                const sortedWrap = document.getElementById('sortedDishesWrap');
                const sortedGrid = document.getElementById('sortedDishesGrid');
                const appliedWrap = document.getElementById('studentAppliedClearWrap');
                if (appliedWrap) {
                    const hasAnyFilter = Boolean(
                        query ||
                        selectedStall !== 'all' ||
                        sortBy !== 'featured' ||
                        activeDietary !== 'all' ||
                        activeCategory !== 'all' ||
                        favoritesOnly
                    );
                    appliedWrap.classList.toggle('hidden', !hasAnyFilter);
                    appliedWrap.classList.toggle('inline-flex', hasAnyFilter);
                }

                let totalVisible = 0;
                const matchingCards = [];

                document.querySelectorAll('.menu-category-section').forEach(function (section) {
                    const secCatId = section.getAttribute('data-cat-section');
                    const catOk = activeCategory === 'all' || secCatId === activeCategory;
                    let secVisible = 0;

                    section.querySelectorAll('.menu-dish-card').forEach(function (card) {
                        const haystack = card.getAttribute('data-search') || '';
                        const counterId = card.getAttribute('data-counter-id') || '0';
                        const dietList = (card.getAttribute('data-dietary') || '').split(',');
                        const isFav = card.getAttribute('data-favorite') === '1';

                        const matchesQuery = !query || haystack.includes(query);
                        const matchesStall = selectedStall === 'all' || counterId === selectedStall;
                        const matchesDiet = activeDietary === 'all' || dietList.includes(activeDietary);
                        const matchesFav = !favoritesOnly || isFav;
                        const visible = catOk && matchesQuery && matchesStall && matchesDiet && matchesFav;

                        card.classList.toggle('hidden', !visible);
                        if (visible) {
                            secVisible++;
                            totalVisible++;
                            matchingCards.push(card);
                        }
                    });

                    const countSpan = section.querySelector('.section-visible-count');
                    if (countSpan) {
                        countSpan.textContent = secVisible + ' ' + (secVisible === 1 ? 'dish' : 'dishes');
                    }

                    section.classList.toggle('hidden', sortBy !== 'featured' || secVisible === 0);
                });

                if (sortedWrap && sortedGrid) {
                    sortedGrid.innerHTML = '';
                    if (sortBy !== 'featured' && matchingCards.length > 0) {
                        const cloned = matchingCards.slice().sort(function (a, b) {
                            if (sortBy === 'price_asc') return Number(a.dataset.price) - Number(b.dataset.price);
                            if (sortBy === 'price_desc') return Number(b.dataset.price) - Number(a.dataset.price);
                            if (sortBy === 'rating_desc') return Number(b.dataset.rating) - Number(a.dataset.rating);
                            return 0;
                        });
                        cloned.forEach(function (orig) {
                            const copy = orig.cloneNode(true);
                            copy.classList.remove('hidden');
                            sortedGrid.appendChild(copy);
                        });
                        sortedWrap.classList.remove('hidden');
                    } else {
                        sortedWrap.classList.add('hidden');
                    }
                }

                document.getElementById('menuEmptyFilter')?.classList.toggle('hidden', totalVisible > 0);
            };

            document.addEventListener('DOMContentLoaded', function () {
                if (@json($initialSearch !== '' || $initialFavoritesOnly)) {
                    window.applyMenuFilters();
                }
            });
        })();
    </script>
</x-layouts.public>
