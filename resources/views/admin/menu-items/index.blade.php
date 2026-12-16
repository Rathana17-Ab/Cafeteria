<x-admin.layouts.app :title="__('Menu Items Management')">
    @php
        $totalDishes = (int) ($stats['total'] ?? $menuItems->total());
        $availableDishes = (int) ($stats['available'] ?? 0);
        $soldOutDishes = (int) ($stats['sold_out'] ?? 0);
        $avgPriceCents = (int) ($stats['avg_price'] ?? 0);
        $inStockPct = $totalDishes > 0 ? (int) round(($availableDishes / $totalDishes) * 100) : 0;

        $activeSearch = request('search', '');
        $activeCategory = request('category', '');
        $activeCounter = request('counter', '');
        $activeStock = request('stock', '');
        $activeSort = request('sort', 'name');
        $hasFilters = filled($activeSearch) || filled($activeCategory) || filled($activeCounter) || filled($activeStock) || ($activeSort !== '' && $activeSort !== 'name');
    @endphp

    <!-- Header -->
    <x-admin.page-header
        eyebrow="CATALOGUE & STOCK CONTROL"
        title="Campus Menu Catalogue"
        description="Manage campus dishes, counter routing, live stock toggles, and USD/KHR pricing."
        tone="cyan"
        scope="Menu Catalogue"
    >
        <x-slot:actions>
            <a href="{{ route('admin.categories.index') }}" class="btn-ghost rounded-full">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                <span>Categories</span>
            </a>
            <button type="button" onclick="openAdminDialog('createMenuItemDialog')" class="btn-cafe rounded-full">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Menu Item</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Menu Catalogue KPI Strip -->
    @php
        $menuRingC = 2 * M_PI * 25;
        $menuRingOffset = round($menuRingC * (1 - ($inStockPct / 100)), 2);
        $soldOutPct = $totalDishes > 0 ? (int) round(($soldOutDishes / $totalDishes) * 100) : 0;
    @endphp
    <div class="kpi-grid">
        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Dishes</span>
                        <span class="kpi-caption">Across {{ $categories->count() }} {{ \Illuminate\Support\Str::plural('category', $categories->count()) }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($totalDishes) }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">{{ $counters->count() }} Stations</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span><strong>{{ $availableDishes }}</strong> live &middot; <strong>{{ $soldOutDishes }}</strong> paused</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">In Stock</span>
                        <span class="kpi-caption" id="kpi-available-sub">{{ $inStockPct }}% live on student storefront</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value" id="kpi-available-count">{{ number_format($availableDishes) }}</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="menuStockGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#10B981"/>
                                    <stop offset="100%" stop-color="#06B6D4"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#menuStockGrad)" stroke-dasharray="{{ round($menuRingC, 2) }}" stroke-dashoffset="{{ $menuRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ $inStockPct }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">Active Menu</span>
                <span>{{ $availableDishes }} / {{ $totalDishes }} dishes</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Sold Out</span>
                        <span class="kpi-caption">{{ $soldOutDishes > 0 ? 'Paused from student ordering' : 'All dishes active today' }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value" id="kpi-sold-out-count">{{ number_format($soldOutDishes) }}</div>
                    <span class="kpi-pill-chip kpi-chip-amber">{{ $soldOutPct }}% Paused</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    <span class="kpi-meter-seg" style="width: {{ max($soldOutPct, $soldOutDishes > 0 ? 8 : 0) }}%; background: var(--color-amber);"></span>
                </div>
                <div class="kpi-sub">
                    <span>{{ $soldOutDishes > 0 ? 'Restock via toggle switch' : '100% menu ready' }}</span>
                </div>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Average Price</span>
                        <span class="kpi-caption">Campus dish mean pricing</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ \App\Support\Money::format($avgPriceCents) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">Dual Currency</span>
                <span class="tabular-nums">{{ \App\Support\Money::formatKhr($avgPriceCents) }}</span>
            </div>
        </div>
    </div>

    <!-- Separated Eleken SaaS Filter Hub -->
    @php
        $menuFilterChips = [];
        $menuQuery = request()->query();
        unset($menuQuery['page']);
        if (filled($activeSearch)) {
            $menuFilterChips[] = [
                'label' => 'Search',
                'value' => '"' . $activeSearch . '"',
                'remove_url' => route('admin.menu-items.index', array_diff_key($menuQuery, ['search' => ''])),
            ];
        }
        if (filled($activeCategory)) {
            $selectedCatName = $categories->firstWhere('id', (int) $activeCategory)?->name ?? ('#' . $activeCategory);
            $menuFilterChips[] = [
                'label' => 'Category',
                'value' => $selectedCatName,
                'remove_url' => route('admin.menu-items.index', array_diff_key($menuQuery, ['category' => ''])),
            ];
        }
        if (filled($activeCounter)) {
            $selectedCounterName = $counters->firstWhere('id', (int) $activeCounter)?->name ?? ('#' . $activeCounter);
            $menuFilterChips[] = [
                'label' => 'Station',
                'value' => $selectedCounterName,
                'remove_url' => route('admin.menu-items.index', array_diff_key($menuQuery, ['counter' => ''])),
            ];
        }
        if (filled($activeStock)) {
            $menuFilterChips[] = [
                'label' => 'Stock',
                'value' => $activeStock === 'available' ? 'In Stock' : 'Sold Out',
                'remove_url' => route('admin.menu-items.index', array_diff_key($menuQuery, ['stock' => ''])),
            ];
        }
        if ($activeSort !== '' && $activeSort !== 'name') {
            $sortLabels = ['price_asc' => 'Price Low–High', 'price_desc' => 'Price High–Low', 'newest' => 'Newest'];
            $menuFilterChips[] = [
                'label' => 'Sort',
                'value' => $sortLabels[$activeSort] ?? $activeSort,
                'remove_url' => route('admin.menu-items.index', array_diff_key($menuQuery, ['sort' => ''])),
            ];
        }
    @endphp
    <div class="saas-filter-hub">
        <form method="GET" action="{{ route('admin.menu-items.index') }}" class="space-y-3">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="saas-filter-row flex-1">
                    <div class="saas-search-wrap sm:max-w-xs">
                        <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input
                            type="search"
                            name="search"
                            value="{{ $activeSearch }}"
                            placeholder="Search dish or description..."
                            class="saas-search-input"
                        >
                        @if(filled($activeSearch))
                            <a href="{{ route('admin.menu-items.index', array_diff_key($menuQuery, ['search' => ''])) }}" class="saas-search-clear" title="Clear search" aria-label="Clear search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>

                    <div class="saas-select-wrap">
                        <select name="category" onchange="this.form.submit()" aria-label="Filter by category" class="saas-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $activeCategory === (string) $category->id)>
                                    {{ $category->name }} ({{ $category->menu_items_count }})
                                </option>
                            @endforeach
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="counter" onchange="this.form.submit()" aria-label="Filter by station counter" class="saas-select">
                            <option value="">All Stations</option>
                            @foreach($counters as $counter)
                                <option value="{{ $counter->id }}" @selected((string) $activeCounter === (string) $counter->id)>
                                    {{ $counter->name }}
                                </option>
                            @endforeach
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="stock" onchange="this.form.submit()" aria-label="Filter by stock status" class="saas-select">
                            <option value="">All Stock</option>
                            <option value="available" @selected($activeStock === 'available')>In Stock</option>
                            <option value="sold_out" @selected($activeStock === 'sold_out')>Sold Out</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="sort" onchange="this.form.submit()" aria-label="Sort dishes" class="saas-select">
                            <option value="name" @selected($activeSort === 'name' || $activeSort === '')>Sort: Name (A–Z)</option>
                            <option value="price_asc" @selected($activeSort === 'price_asc')>Price: Low to High</option>
                            <option value="price_desc" @selected($activeSort === 'price_desc')>Price: High to Low</option>
                            <option value="newest" @selected($activeSort === 'newest')>Sort: Newest</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <button type="submit" class="btn-ghost h-[38px] px-3.5 rounded-xl text-xs">
                        <span>Search</span>
                    </button>
                </div>

                <!-- View Toggle + Count -->
                <div class="flex items-center justify-between xl:justify-end gap-3 shrink-0">
                    <span class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">
                        Showing <strong style="color: var(--color-text)">{{ $menuItems->total() }}</strong> {{ \Illuminate\Support\Str::plural('dish', $menuItems->total()) }}
                    </span>

                    <div class="inline-flex items-center p-0.5 rounded-full border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)" role="group" aria-label="Menu items view mode">
                        <button type="button" data-menu-view="table" onclick="setMenuItemsView('table')" class="menu-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <span>Table</span>
                        </button>
                        <button type="button" data-menu-view="grid" onclick="setMenuItemsView('grid')" class="menu-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Cards</span>
                        </button>
                    </div>

                    <a href="{{ route('admin.menu-items.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                </div>
            </div>

            <!-- Quick Stock & Category Presets -->
            <div class="saas-presets-row">
                @php
                    $baseParams = array_filter([
                        'search' => $activeSearch,
                        'counter' => $activeCounter,
                        'sort' => $activeSort !== 'name' ? $activeSort : null,
                    ]);
                @endphp
                <a href="{{ route('admin.menu-items.index', $baseParams) }}"
                   class="saas-preset-pill {{ $activeStock === '' && $activeCategory === '' ? 'is-active' : '' }}">
                    All ({{ $totalDishes }})
                </a>
                <a href="{{ route('admin.menu-items.index', array_merge($baseParams, ['stock' => 'available', 'category' => $activeCategory ?: null])) }}"
                   class="saas-preset-pill {{ $activeStock === 'available' ? 'is-active' : '' }}">
                    In Stock ({{ $availableDishes }})
                </a>
                <a href="{{ route('admin.menu-items.index', array_merge($baseParams, ['stock' => 'sold_out', 'category' => $activeCategory ?: null])) }}"
                   class="saas-preset-pill {{ $activeStock === 'sold_out' ? 'is-active' : '' }}">
                    Sold Out ({{ $soldOutDishes }})
                </a>
                @foreach($categories->take(5) as $catChip)
                    <a href="{{ route('admin.menu-items.index', array_merge($baseParams, ['category' => $catChip->id, 'stock' => $activeStock ?: null])) }}"
                       class="saas-preset-pill {{ (string) $activeCategory === (string) $catChip->id ? 'is-active' : '' }}">
                        {{ $catChip->name }}
                    </a>
                @endforeach
            </div>

            <x-admin.active-filter-chips
                :chips="$menuFilterChips"
                :reset-url="route('admin.menu-items.index')"
                :total="$menuItems->total()"
                noun="dish"
            />
        </form>
    </div>

    @if($menuItems->isEmpty())
        <div class="cafe-card p-12 text-center">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 flex items-center justify-center text-indigo-600 dark:text-indigo-300 mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </div>
            <p class="font-bold text-base" style="color: var(--color-text)">No menu items found</p>
            <p class="text-xs mt-1 max-w-md mx-auto" style="color: var(--color-muted)">
                {{ $hasFilters ? 'No dishes match your active filters. Reset filters or adjust your search.' : 'Add your first campus dish to start accepting student orders.' }}
            </p>
            <div class="mt-5 flex items-center justify-center gap-2.5">
                @if($hasFilters)
                    <a href="{{ route('admin.menu-items.index') }}" class="btn-ghost text-xs rounded-full">Reset Filters</a>
                @endif
                <button type="button" onclick="openAdminDialog('createMenuItemDialog')" class="btn-cafe text-xs rounded-full">Create First Item</button>
            </div>
        </div>
    @else
        <!-- Glass Table View -->
        <x-table-card
            id="menu-items-table-view"
            title="Menu Items Catalog"
            :subtitle="'Showing ' . $menuItems->count() . ' of ' . $menuItems->total() . ' campus dishes'"
            :badge="$menuItems->total() . ' ' . \Illuminate\Support\Str::plural('item', $menuItems->total())"
            accent="emerald"
        >
            <x-slot:icon>
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </x-slot:icon>
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] uppercase tracking-wider text-[11px]" style="color: var(--color-muted)">
                            <th class="px-3.5 py-3 font-semibold">Dish</th>
                            <th class="px-3.5 py-3 font-semibold">Category</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Station Counter</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Price (USD / KHR)</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Dietary Tag</th>
                            <th class="px-3.5 py-3 font-semibold whitespace-nowrap">Live Stock Status</th>
                            <th class="px-3.5 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5 dark:divide-white/5">
                        @foreach($menuItems as $item)
                            @php
                                $priceKhr = \App\Support\Money::formatKhr($item->price);
                                $isAvailable = $item->is_available;
                                $lowerName = strtolower($item->name . ' ' . ($item->description ?? ''));
                                $dietLabel = 'Standard';
                                $dietClasses = 'status-badge status-tone-neutral';
                                if (str_contains($lowerName, 'halal') || str_contains($lowerName, 'chicken') || str_contains($lowerName, 'beef')) {
                                    $dietLabel = 'Halal';
                                    $dietClasses = 'status-badge status-tone-emerald';
                                } elseif (str_contains($lowerName, 'spicy') || str_contains($lowerName, 'tom yum') || str_contains($lowerName, 'chili')) {
                                    $dietLabel = 'Spicy';
                                    $dietClasses = 'status-badge status-tone-rose';
                                } elseif (str_contains($lowerName, 'veg') || str_contains($lowerName, 'salad') || str_contains($lowerName, 'fruit')) {
                                    $dietLabel = 'Veg';
                                    $dietClasses = 'status-badge status-tone-cyan';
                                }
                            @endphp
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition {{ !$isAvailable ? 'opacity-65' : '' }}" id="row-item-{{ $item->id }}">
                                <td class="px-3.5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-10 h-10 rounded-xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                                        @else
                                            <div class="w-10 h-10 rounded-xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <strong class="font-bold text-sm block truncate max-w-[180px]" style="color: var(--color-text)">{{ $item->name }}</strong>
                                            <p class="text-[11px] line-clamp-1 max-w-[200px]" style="color: var(--color-muted)">{{ $item->description ?? 'Freshly prepared campus dish' }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-black/5 dark:bg-white/8 border border-black/10 dark:border-white/10" style="color: var(--color-text)">
                                        {{ $item->category?->name ?? 'General' }}
                                    </span>
                                </td>

                                <td class="px-3.5 py-3.5 font-medium whitespace-nowrap" style="color: var(--color-text)">
                                    {{ $item->counter?->name ?? 'Main Station' }}
                                </td>

                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <strong class="text-cyan-700 dark:text-sky-400 font-bold tabular-nums">{{ $item->formatted_price }}</strong>
                                    <span class="text-[11px] block tabular-nums" style="color: var(--color-muted)">{{ $priceKhr }}</span>
                                </td>

                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <span class="{{ $dietClasses }}">
                                        {{ $dietLabel }}
                                    </span>
                                </td>

                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <div class="status-select-wrap">
                                        <select
                                            id="stock-select-{{ $item->id }}"
                                            data-stock-state="{{ $isAvailable ? '1' : '0' }}"
                                            onchange="changeItemStock({{ $item->id }}, @js($item->name), this)"
                                            aria-label="Stock status for {{ $item->name }}"
                                            class="status-select {{ $isAvailable ? 'status-tone-emerald' : 'status-tone-rose' }}"
                                        >
                                            <option value="1" data-tone="emerald" @selected($isAvailable)>In Stock</option>
                                            <option value="0" data-tone="rose" @selected(!$isAvailable)>Sold Out</option>
                                        </select>
                                    </div>
                                </td>

                                <td class="px-3.5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.menu-items.edit', $item) }}" data-edit-drawer data-drawer-title="Edit Menu Item" data-drawer-subtitle="Update pricing, counter station, artwork, and stock for {{ $item->name }}" title="Edit menu item" aria-label="Edit {{ $item->name }}" class="cafe-icon-btn cafe-icon-btn--edit">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.menu-items.destroy', $item) }}" method="POST" class="inline"
                                  data-confirm-title="Delete Menu Item"
                                  data-confirm-item-label="Dish"
                                  data-confirm-item="{{ $item->name }}"
                                  data-confirm-message="This permanently removes the dish from the cafeteria menu so students can no longer order it."
                                  data-confirm-impact="Past order history and financial reports will remain preserved, but this dish cannot be restored."
                                  data-confirm-action="Delete Dish">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete menu item" aria-label="Delete {{ $item->name }}" class="cafe-icon-btn cafe-icon-btn--delete">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span class="sr-only">Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-slot:footer>
                <div class="cafe-table-footer cafe-pagination-sticky">
                    {{ $menuItems->links() }}
                </div>
            </x-slot:footer>
        </x-table-card>

        <!-- Visual Cards Grid View -->
        <div id="menu-items-grid-view" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($menuItems as $item)
                @php
                    $priceKhr = \App\Support\Money::formatKhr($item->price);
                    $isAvailable = $item->is_available;
                    $lowerName = strtolower($item->name . ' ' . ($item->description ?? ''));
                    $dietLabel = 'Standard';
                    $dietClasses = 'bg-black/5 dark:bg-white/8 text-slate-600 dark:text-zinc-300 border-black/10 dark:border-white/10';
                    if (str_contains($lowerName, 'halal') || str_contains($lowerName, 'chicken') || str_contains($lowerName, 'beef')) {
                        $dietLabel = 'Halal';
                        $dietClasses = 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/25';
                    } elseif (str_contains($lowerName, 'spicy') || str_contains($lowerName, 'tom yum') || str_contains($lowerName, 'chili')) {
                        $dietLabel = 'Spicy';
                        $dietClasses = 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/25';
                    } elseif (str_contains($lowerName, 'veg') || str_contains($lowerName, 'salad') || str_contains($lowerName, 'fruit')) {
                        $dietLabel = 'Veg';
                        $dietClasses = 'bg-teal-500/12 text-teal-700 dark:text-teal-300 border-teal-500/25';
                    }
                @endphp
                <article id="card-item-{{ $item->id }}" class="cafe-card p-5 flex flex-col justify-between gap-4 {{ !$isAvailable ? 'opacity-70' : '' }}">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5 min-w-0">
                                @if($item->image_url)
                                    <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-14 h-14 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                                @else
                                    <div class="w-14 h-14 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                                        {{ $item->category?->name ?? 'General' }}
                                    </span>
                                    <h3 class="font-bold text-base truncate mt-1" style="color: var(--color-text)">{{ $item->name }}</h3>
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="font-extrabold text-sm text-cyan-700 dark:text-sky-400 tabular-nums block">{{ $item->formatted_price }}</span>
                                <span class="text-[10px] tabular-nums" style="color: var(--color-muted)">{{ $priceKhr }}</span>
                            </div>
                        </div>

                        <p class="text-xs line-clamp-2 mt-3" style="color: var(--color-muted)">
                            {{ $item->description ?? 'Freshly prepared campus dish' }}
                        </p>

                        <div class="flex flex-wrap items-center gap-1.5 mt-3">
                            <span class="{{ $dietClasses }}">
                                {{ $dietLabel }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-black/5 dark:bg-white/8 border border-black/10 dark:border-white/10" style="color: var(--color-text)">
                                {{ $item->counter?->name ?? 'Main Station' }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-black/5 dark:border-white/5">
                        <div class="status-select-wrap">
                            <select
                                id="card-stock-select-{{ $item->id }}"
                                data-stock-state="{{ $isAvailable ? '1' : '0' }}"
                                onchange="changeItemStock({{ $item->id }}, @js($item->name), this)"
                                aria-label="Stock status for {{ $item->name }}"
                                class="status-select {{ $isAvailable ? 'status-tone-emerald' : 'status-tone-rose' }}"
                            >
                                <option value="1" data-tone="emerald" @selected($isAvailable)>In Stock</option>
                                <option value="0" data-tone="rose" @selected(!$isAvailable)>Sold Out</option>
                            </select>
                        </div>

                        <div class="inline-flex items-center gap-1.5">
                            <a href="{{ route('admin.menu-items.edit', $item) }}" data-edit-drawer data-drawer-title="Edit Menu Item" data-drawer-subtitle="Update pricing, counter station, artwork, and stock for {{ $item->name }}" title="Edit menu item" aria-label="Edit {{ $item->name }}" class="cafe-icon-btn cafe-icon-btn--edit">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                <span class="sr-only">Edit</span>
                            </a>
                            <form action="{{ route('admin.menu-items.destroy', $item) }}" method="POST" class="inline"
                                  data-confirm-title="Delete Menu Item"
                                  data-confirm-item-label="Dish"
                                  data-confirm-item="{{ $item->name }}"
                                  data-confirm-message="This permanently removes the dish from the cafeteria menu so students can no longer order it."
                                  data-confirm-impact="Past order history and financial reports will remain preserved, but this dish cannot be restored."
                                  data-confirm-action="Delete Dish">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Delete menu item" aria-label="Delete {{ $item->name }}" class="cafe-icon-btn cafe-icon-btn--delete">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span class="sr-only">Delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach

            <div class="sm:col-span-2 lg:col-span-3 pt-2 cafe-pagination-sticky">
                {{ $menuItems->links() }}
            </div>
        </div>
    @endif

    <script>
        (function () {
            const VIEW_KEY = 'admin_menu_items_view';
            const tableEl = document.getElementById('menu-items-table-view');
            const gridEl = document.getElementById('menu-items-grid-view');
            const viewBtns = document.querySelectorAll('.menu-view-btn');

            function applyMenuView(mode) {
                const resolved = mode === 'grid' ? 'grid' : 'table';
                if (tableEl) tableEl.classList.toggle('hidden', resolved !== 'table');
                if (gridEl) gridEl.classList.toggle('hidden', resolved !== 'grid');

                viewBtns.forEach(function (btn) {
                    const active = btn.getAttribute('data-menu-view') === resolved;
                    btn.classList.toggle('bg-white', active);
                    btn.classList.toggle('dark:bg-white/15', active);
                    btn.classList.toggle('shadow-sm', active);
                    btn.style.color = active ? 'var(--color-text)' : 'var(--color-muted)';
                });
            }

            window.setMenuItemsView = function (mode) {
                try {
                    localStorage.setItem(VIEW_KEY, mode);
                } catch (e) {}
                applyMenuView(mode);
            };

            let saved = 'table';
            try {
                saved = localStorage.getItem(VIEW_KEY) || 'table';
            } catch (e) {}
            applyMenuView(saved);
        })();

        function showMenuToast(message, isSuccess, title) {
            if (window.CafeteriaToast) {
                window.CafeteriaToast.show(message, {
                    variant: isSuccess ? 'success' : 'error',
                    title: title || (isSuccess ? 'Stock Updated' : 'Update Failed'),
                });
            }
        }

        function applyStockSelectState(selectEl, isAvailable) {
            if (!selectEl) return;
            const nextVal = isAvailable ? '1' : '0';
            if (selectEl.value !== nextVal) {
                selectEl.value = nextVal;
            }
            selectEl.setAttribute('data-stock-state', nextVal);
            selectEl.classList.toggle('status-tone-emerald', isAvailable);
            selectEl.classList.toggle('status-tone-rose', !isAvailable);
            selectEl.dispatchEvent(new Event('change', { bubbles: false }));
        }

        function syncStockKpis(deltaAvailable) {
            const availEl = document.getElementById('kpi-available-count');
            const soldEl = document.getElementById('kpi-sold-out-count');
            const subEl = document.getElementById('kpi-available-sub');
            if (!availEl || !soldEl) return;

            const currentAvail = parseInt(availEl.textContent.replace(/,/g, ''), 10) || 0;
            const currentSold = parseInt(soldEl.textContent.replace(/,/g, ''), 10) || 0;
            const nextAvail = Math.max(0, currentAvail + deltaAvailable);
            const nextSold = Math.max(0, currentSold - deltaAvailable);
            const total = nextAvail + nextSold;

            availEl.textContent = nextAvail.toLocaleString();
            soldEl.textContent = nextSold.toLocaleString();
            if (subEl && total > 0) {
                subEl.textContent = Math.round((nextAvail / total) * 100) + '% live on student storefront';
            }
        }

        function changeItemStock(itemId, itemName, triggerEl) {
            const tableSelect = document.getElementById(`stock-select-${itemId}`);
            const cardSelect = document.getElementById(`card-stock-select-${itemId}`);
            const row = document.getElementById(`row-item-${itemId}`);
            const card = document.getElementById(`card-item-${itemId}`);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            const currentlyInStock = (triggerEl?.getAttribute('data-stock-state') ?? '1') === '1';
            const nextInStock = triggerEl?.value === '1';
            if (nextInStock === currentlyInStock) return;

            applyStockSelectState(tableSelect, nextInStock);
            applyStockSelectState(cardSelect, nextInStock);
            if (row) row.classList.toggle('opacity-65', !nextInStock);
            if (card) card.classList.toggle('opacity-70', !nextInStock);
            syncStockKpis(nextInStock ? 1 : -1);

            fetch(`/admin/menu-items/${itemId}/toggle`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                }
            })
            .then(function (res) {
                if (!res.ok) throw new Error('Toggle request failed');
                return res.json();
            })
            .then(function (data) {
                const msg = data.is_available
                    ? `${itemName} marked In Stock`
                    : `${itemName} marked Sold Out`;
                showMenuToast(msg, true, 'Stock Updated');
            })
            .catch(function (err) {
                console.error('Error toggling availability:', err);
                applyStockSelectState(tableSelect, currentlyInStock);
                applyStockSelectState(cardSelect, currentlyInStock);
                if (row) row.classList.toggle('opacity-65', !currentlyInStock);
                if (card) card.classList.toggle('opacity-70', !currentlyInStock);
                syncStockKpis(currentlyInStock ? 1 : -1);
                showMenuToast('Could not update stock. Please retry.', false, 'Stock Update Failed');
            });
        }
    </script>

    <x-admin.dialog
        id="createMenuItemDialog"
        eyebrow="New Menu Dish"
        title="Create Menu Item"
        subtitle="Set dish pricing, station counter routing, and availability without leaving the catalogue."
        :open="request()->boolean('create') || $errors->hasAny(['category_id', 'counter_id', 'name', 'description', 'price', 'image_url'])"
        max-width="max-w-2xl"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
        </x-slot:icon>
        @include('admin.menu-items._form', [
            'action' => route('admin.menu-items.store'),
            'method' => 'POST',
            'submitLabel' => 'Create Menu Item',
            'inDialog' => true,
            'dialogId' => 'createMenuItemDialog',
        ])
    </x-admin.dialog>
</x-admin.layouts.app>
