<x-admin.layouts.app :title="__('Categories')">
    @php
        $totalCategories = (int) ($stats['total'] ?? $categories->total());
        $totalDishes = (int) ($stats['total_dishes'] ?? 0);
        $populatedCount = (int) ($stats['populated'] ?? 0);
        $emptyCount = (int) ($stats['empty'] ?? 0);
        $withCoverCount = (int) ($stats['with_cover'] ?? 0);
        $coverPct = $totalCategories > 0 ? (int) round(($withCoverCount / $totalCategories) * 100) : 0;

        $activeSearch = request('search', '');
        $activeCoverage = request('coverage', '');
        $activeCover = request('cover', '');
        $activeSort = request('sort', 'name');
        $hasFilters = filled($activeSearch) || filled($activeCoverage) || filled($activeCover) || ($activeSort !== '' && $activeSort !== 'name');

        $palettes = [
            ['bg' => 'bg-indigo-500/12 dark:bg-indigo-500/18', 'border' => 'border-indigo-500/25', 'text' => 'text-indigo-700 dark:text-indigo-300', 'bar' => 'from-indigo-500 to-cyan-500'],
            ['bg' => 'bg-emerald-500/12 dark:bg-emerald-500/18', 'border' => 'border-emerald-500/25', 'text' => 'text-emerald-700 dark:text-emerald-300', 'bar' => 'from-emerald-500 to-teal-400'],
            ['bg' => 'bg-cyan-500/12 dark:bg-cyan-500/18', 'border' => 'border-cyan-500/25', 'text' => 'text-cyan-700 dark:text-cyan-300', 'bar' => 'from-cyan-500 to-sky-400'],
            ['bg' => 'bg-amber-500/12 dark:bg-amber-500/18', 'border' => 'border-amber-500/25', 'text' => 'text-amber-700 dark:text-amber-300', 'bar' => 'from-amber-500 to-orange-400'],
            ['bg' => 'bg-violet-500/12 dark:bg-violet-500/18', 'border' => 'border-violet-500/25', 'text' => 'text-violet-700 dark:text-violet-300', 'bar' => 'from-violet-500 to-indigo-400'],
            ['bg' => 'bg-rose-500/12 dark:bg-rose-500/18', 'border' => 'border-rose-500/25', 'text' => 'text-rose-700 dark:text-rose-300', 'bar' => 'from-rose-500 to-pink-400'],
        ];
    @endphp

    <!-- Page Intro + Primary Action -->
    <x-admin.page-header
        eyebrow="MENU TAXONOMY"
        title="Categories"
        description="Organize campus dishes into storefront sections with cover cards and live item counts."
        tone="cyan"
        scope="Storefront Sections"
    >
        <x-slot:actions>
            <a href="{{ route('admin.menu-items.index') }}" class="btn-ghost rounded-full">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span>Browse Dishes</span>
            </a>
            <button type="button" onclick="openAdminDialog('createCategoryDialog')" class="btn-cafe rounded-full">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Category</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Taxonomy KPI Strip -->
    @php
        $catRingC = 2 * M_PI * 25;
        $catRingOffset = round($catRingC * (1 - ($coverPct / 100)), 2);
        $populatedPct = $totalCategories > 0 ? (int) round(($populatedCount / $totalCategories) * 100) : 0;
        $emptyPct = max(0, 100 - $populatedPct);
    @endphp
    <div class="kpi-grid">
        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Categories</span>
                        <span class="kpi-caption">Storefront navigation groups</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($totalCategories) }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">{{ $populatedPct }}% Active</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    <span class="kpi-meter-seg" style="width: {{ $populatedPct }}%; background: var(--color-emerald);"></span>
                    <span class="kpi-meter-seg" style="width: {{ $emptyPct }}%; background: var(--color-amber);"></span>
                </div>
                <div class="kpi-sub">
                    <span><strong class="trend-pos">{{ $populatedCount }}</strong> populated &middot; <strong>{{ $emptyCount }}</strong> empty</span>
                </div>
            </div>
        </div>

        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Assigned Dishes</span>
                        <span class="kpi-caption">
                            @if(!empty($stats['top_name']))
                                Top: {{ $stats['top_name'] }} ({{ $stats['top_count'] }})
                            @else
                                No dishes assigned yet
                            @endif
                        </span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($totalDishes) }}</div>
                    <span class="kpi-pill-chip kpi-chip-emerald">Catalogue</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>Avg {{ $totalCategories > 0 ? number_format($totalDishes / $totalCategories, 1) : '0.0' }} dishes / category</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Cover Imagery</span>
                        <span class="kpi-caption">{{ $withCoverCount }} of {{ $totalCategories }} have photos</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row" style="align-items: center;">
                    <div class="kpi-value">{{ $coverPct }}%</div>
                    <div class="kpi-gauge-wrap" aria-hidden="true">
                        <svg viewBox="0 0 60 60">
                            <defs>
                                <linearGradient id="catCoverGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#06B6D4"/>
                                    <stop offset="100%" stop-color="#4F46E5"/>
                                </linearGradient>
                            </defs>
                            <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                            <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#catCoverGrad)" stroke-dasharray="{{ round($catRingC, 2) }}" stroke-dashoffset="{{ $catRingOffset }}"/>
                        </svg>
                        <span class="kpi-gauge-center">{{ $coverPct }}%</span>
                    </div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">Visual Ready</span>
                <span>{{ $withCoverCount }} / {{ $totalCategories }} covers</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Empty Groups</span>
                        <span class="kpi-caption">{{ $emptyCount > 0 ? 'Ready for dishes or cleanup' : 'Every group has dishes' }}</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($emptyCount) }}</div>
                    <span class="kpi-pill-chip kpi-chip-amber">{{ $emptyCount === 0 ? 'Healthy' : 'Needs Dishes' }}</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>{{ $populatedCount }} active sections visible</span>
            </div>
        </div>
    </div>

    <!-- Separated Eleken SaaS Filter Hub -->
    @php
        $catFilterChips = [];
        $catQuery = request()->query();
        unset($catQuery['page']);
        if (filled($activeSearch)) {
            $catFilterChips[] = [
                'label' => 'Search',
                'value' => '"' . $activeSearch . '"',
                'remove_url' => route('admin.categories.index', array_diff_key($catQuery, ['search' => ''])),
            ];
        }
        if (filled($activeCoverage)) {
            $catFilterChips[] = [
                'label' => 'Coverage',
                'value' => $activeCoverage === 'populated' ? 'Has Dishes' : 'Empty Only',
                'remove_url' => route('admin.categories.index', array_diff_key($catQuery, ['coverage' => ''])),
            ];
        }
        if (filled($activeCover)) {
            $catFilterChips[] = [
                'label' => 'Cover',
                'value' => $activeCover === 'with_cover' ? 'With Cover' : 'Missing Cover',
                'remove_url' => route('admin.categories.index', array_diff_key($catQuery, ['cover' => ''])),
            ];
        }
        if ($activeSort !== '' && $activeSort !== 'name') {
            $sortLabels = ['dishes_desc' => 'Most Dishes', 'newest' => 'Newest First'];
            $catFilterChips[] = [
                'label' => 'Sort',
                'value' => $sortLabels[$activeSort] ?? $activeSort,
                'remove_url' => route('admin.categories.index', array_diff_key($catQuery, ['sort' => ''])),
            ];
        }
    @endphp
    <div class="saas-filter-hub">
        <form method="GET" action="{{ route('admin.categories.index') }}" id="categories-filter-form" class="space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="saas-filter-row flex-1">
                    <div class="saas-search-wrap sm:max-w-xs">
                        <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input
                            type="search"
                            name="search"
                            id="search"
                            value="{{ $activeSearch }}"
                            placeholder="Search categories by name..."
                            class="saas-search-input"
                        >
                        @if(filled($activeSearch))
                            <a href="{{ route('admin.categories.index', array_diff_key($catQuery, ['search' => ''])) }}" class="saas-search-clear" title="Clear search" aria-label="Clear search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>

                    <div class="saas-select-wrap">
                        <select name="coverage" onchange="this.form.submit()" aria-label="Filter by dish coverage" class="saas-select">
                            <option value="">All Coverage</option>
                            <option value="populated" @selected($activeCoverage === 'populated')>Has Dishes</option>
                            <option value="empty" @selected($activeCoverage === 'empty')>Empty Only</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="cover" onchange="this.form.submit()" aria-label="Filter by cover image" class="saas-select">
                            <option value="">All Cover Art</option>
                            <option value="with_cover" @selected($activeCover === 'with_cover')>With Cover Image</option>
                            <option value="missing_cover" @selected($activeCover === 'missing_cover')>Missing Cover Image</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div class="saas-select-wrap">
                        <select name="sort" onchange="this.form.submit()" aria-label="Sort categories" class="saas-select">
                            <option value="name" @selected($activeSort === 'name' || $activeSort === '')>Sort: Name (A–Z)</option>
                            <option value="dishes_desc" @selected($activeSort === 'dishes_desc')>Sort: Most Dishes</option>
                            <option value="newest" @selected($activeSort === 'newest')>Sort: Newest First</option>
                        </select>
                        <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <button type="submit" class="btn-ghost h-[38px] px-3.5 rounded-xl text-xs">
                        <span>Search</span>
                    </button>
                </div>

                <!-- View Mode Switcher -->
                <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0">
                    <span class="text-xs font-medium tabular-nums" style="color: var(--color-muted)">
                        <strong style="color: var(--color-text)">{{ $categories->total() }}</strong> {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}
                    </span>

                    <div class="inline-flex items-center p-0.5 rounded-full border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)" role="group" aria-label="Categories view mode">
                        <button type="button" data-view-toggle="grid" onclick="setCategoriesView('grid')" class="cat-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Cards</span>
                        </button>
                        <button type="button" data-view-toggle="table" onclick="setCategoriesView('table')" class="cat-view-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            <span>Table</span>
                        </button>
                    </div>

                    <a href="{{ route('admin.categories.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                </div>
            </div>

            <!-- Quick Filter Presets -->
            <div class="saas-presets-row">
                @php
                    $isAll = $activeCoverage === '' && $activeCover === '';
                @endphp
                <a href="{{ route('admin.categories.index', array_filter(['search' => $activeSearch, 'sort' => $activeSort !== 'name' ? $activeSort : null])) }}"
                   class="saas-preset-pill {{ $isAll ? 'is-active' : '' }}">
                    All ({{ $totalCategories }})
                </a>
                <a href="{{ route('admin.categories.index', array_filter(['search' => $activeSearch, 'coverage' => 'populated', 'sort' => $activeSort !== 'name' ? $activeSort : null])) }}"
                   class="saas-preset-pill {{ $activeCoverage === 'populated' && $activeCover === '' ? 'is-active' : '' }}">
                    Populated ({{ $populatedCount }})
                </a>
                <a href="{{ route('admin.categories.index', array_filter(['search' => $activeSearch, 'coverage' => 'empty', 'sort' => $activeSort !== 'name' ? $activeSort : null])) }}"
                   class="saas-preset-pill {{ $activeCoverage === 'empty' ? 'is-active' : '' }}">
                    Empty ({{ $emptyCount }})
                </a>
                <a href="{{ route('admin.categories.index', array_filter(['search' => $activeSearch, 'cover' => 'with_cover', 'sort' => $activeSort !== 'name' ? $activeSort : null])) }}"
                   class="saas-preset-pill {{ $activeCover === 'with_cover' ? 'is-active' : '' }}">
                    With Cover ({{ $withCoverCount }})
                </a>
                <a href="{{ route('admin.categories.index', array_filter(['search' => $activeSearch, 'cover' => 'missing_cover', 'sort' => $activeSort !== 'name' ? $activeSort : null])) }}"
                   class="saas-preset-pill {{ $activeCover === 'missing_cover' ? 'is-active' : '' }}">
                    Missing Cover ({{ max(0, $totalCategories - $withCoverCount) }})
                </a>
            </div>

            <x-admin.active-filter-chips
                :chips="$catFilterChips"
                :reset-url="route('admin.categories.index')"
                :total="$categories->total()"
                noun="category"
            />
        </form>
    </div>

    @if($categories->isEmpty())
        <div class="cafe-card p-12 text-center">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 flex items-center justify-center text-indigo-600 dark:text-indigo-300 mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                </svg>
            </div>
            <p class="text-base font-bold" style="color: var(--color-text)">No matching categories</p>
            <p class="text-xs mt-1 max-w-md mx-auto" style="color: var(--color-muted)">
                {{ $hasFilters ? 'No categories match the current search or filter settings.' : 'Create your first menu category to organize dishes for students.' }}
            </p>
            <div class="mt-5 flex items-center justify-center gap-2.5">
                @if($hasFilters)
                    <a href="{{ route('admin.categories.index') }}" class="btn-ghost text-xs rounded-full">Reset Filters</a>
                @endif
                <button type="button" onclick="openAdminDialog('createCategoryDialog')" class="btn-cafe text-xs rounded-full">Create Category</button>
            </div>
        </div>
    @else
        <!-- Visual Grid View -->
        <div id="categories-grid-view" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($categories as $category)
                @php
                    $palette = $palettes[$category->id % count($palettes)];
                    $dishCount = (int) $category->menu_items_count;
                    $availCount = (int) ($category->available_items_count ?? $dishCount);
                    $sharePct = $totalDishes > 0 ? min(100, (int) round(($dishCount / $totalDishes) * 100)) : 0;
                    $refCode = '#CAT-' . str_pad($category->id, 3, '0', STR_PAD_LEFT);
                @endphp
                <article class="cafe-card p-5 flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5 min-w-0">
                                @if($category->image_url)
                                    <img
                                        src="{{ $category->image_url }}"
                                        alt="{{ $category->name }}"
                                        class="w-13 h-13 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0 shadow-sm"
                                    >
                                @else
                                    <div class="w-13 h-13 rounded-2xl {{ $palette['bg'] }} border {{ $palette['border'] }} {{ $palette['text'] }} flex items-center justify-center shrink-0">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                        </svg>
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-mono font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                                            {{ $refCode }}
                                        </span>
                                        @if($category->image_url)
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                                                Cover Set
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="font-bold text-base tracking-tight truncate mt-1" style="color: var(--color-text)">
                                        {{ $category->name }}
                                    </h3>
                                </div>
                            </div>

                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $dishCount > 0 ? $palette['bg'] . ' ' . $palette['text'] . ' border ' . $palette['border'] : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' }}">
                                {{ $dishCount }} {{ \Illuminate\Support\Str::plural('dish', $dishCount) }}
                            </span>
                        </div>

                        <!-- Menu Distribution & Stock Coverage -->
                        <div class="mt-4 pt-3.5 border-t border-black/5 dark:border-white/5">
                            <div class="flex items-center justify-between text-[11px] mb-1.5">
                                <span style="color: var(--color-muted)">
                                    @if($dishCount > 0)
                                        {{ $availCount }} of {{ $dishCount }} available today
                                    @else
                                        No dishes assigned yet
                                    @endif
                                </span>
                                <span class="font-semibold tabular-nums" style="color: var(--color-text)">{{ $sharePct }}% share</span>
                            </div>
                            <div class="h-1.5 rounded-full overflow-hidden bg-black/8 dark:bg-white/10">
                                <div class="h-full rounded-full bg-gradient-to-r {{ $palette['bar'] }}" style="width: {{ $dishCount > 0 ? max(8, $sharePct) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer Actions -->
                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-black/5 dark:border-white/5">
                        <a href="{{ route('admin.menu-items.index', ['category' => $category->id]) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:underline">
                            <span>View Dishes</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>

                        <div class="inline-flex items-center gap-1.5">
                            <a href="{{ route('admin.categories.edit', $category) }}" data-edit-drawer data-drawer-title="Edit Category" data-drawer-subtitle="Update storefront label and cover image for {{ $category->name }}" title="Edit category" aria-label="Edit {{ $category->name }}" class="cafe-icon-btn cafe-icon-btn--edit">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                <span class="sr-only">Edit</span>
                            </a>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline"
                                  data-confirm-title="Delete Category"
                                  data-confirm-item-label="Category"
                                  data-confirm-item="{{ $category->name }}"
                                  data-confirm-message="This permanently deletes the category from your cafeteria catalog and removes it from student menu filters."
                                  data-confirm-impact="{{ $dishCount > 0 ? 'This category still has ' . $dishCount . ' linked ' . ($dishCount === 1 ? 'dish' : 'dishes') . ' — move or remove them first if blocked.' : 'This action cannot be undone.' }}"
                                  data-confirm-action="Delete Category">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        title="{{ $dishCount > 0 ? 'Move or remove dishes before deleting' : 'Delete category' }}"
                                        aria-label="Delete {{ $category->name }}"
                                        class="cafe-icon-btn cafe-icon-btn--delete {{ $dishCount > 0 ? 'opacity-65' : '' }}">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span class="sr-only">Delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Compact Glass Table View -->
        <x-table-card
            id="categories-table-view"
            class="hidden"
            title="Category Directory"
            :subtitle="'Showing ' . $categories->count() . ' of ' . $categories->total() . ' classifications'"
            badge="Storefront sections"
            accent="emerald"
        >
            <x-slot:icon>
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            </x-slot:icon>

            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] uppercase tracking-wider text-[11px]" style="color: var(--color-muted)">
                            <th class="px-5 py-3 font-semibold">Category</th>
                            <th class="px-5 py-3 font-semibold">Assigned Dishes</th>
                            <th class="px-5 py-3 font-semibold">Menu Share</th>
                            <th class="px-5 py-3 font-semibold">Display Cover</th>
                            <th class="px-5 py-3 font-semibold">Created</th>
                            <th class="px-5 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5 dark:divide-white/5">
                        @foreach($categories as $category)
                            @php
                                $palette = $palettes[$category->id % count($palettes)];
                                $dishCount = (int) $category->menu_items_count;
                                $availCount = (int) ($category->available_items_count ?? $dishCount);
                                $sharePct = $totalDishes > 0 ? min(100, (int) round(($dishCount / $totalDishes) * 100)) : 0;
                            @endphp
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl {{ $palette['bg'] }} border {{ $palette['border'] }} {{ $palette['text'] }} flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.menu-items.index', ['category' => $category->id]) }}" class="font-bold text-sm hover:underline block" style="color: var(--color-text)">
                                                {{ $category->name }}
                                            </a>
                                            <span class="text-[11px] font-mono" style="color: var(--color-muted)">
                                                #CAT-{{ str_pad($category->id, 3, '0', STR_PAD_LEFT) }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-3.5">
                                    <a href="{{ route('admin.menu-items.index', ['category' => $category->id]) }}"
                                       class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $dishCount > 0 ? $palette['bg'] . ' ' . $palette['text'] . ' border ' . $palette['border'] : 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border border-amber-500/25' }}">
                                        {{ $dishCount }} {{ \Illuminate\Support\Str::plural('dish', $dishCount) }}
                                    </a>
                                    @if($dishCount > 0)
                                        <span class="block text-[11px] mt-0.5" style="color: var(--color-muted)">{{ $availCount }} available</span>
                                    @endif
                                </td>

                                <td class="px-5 py-3.5">
                                    <div class="w-28">
                                        <div class="flex justify-between text-[11px] mb-1">
                                            <span class="font-semibold tabular-nums" style="color: var(--color-text)">{{ $sharePct }}%</span>
                                        </div>
                                        <div class="h-1.5 rounded-full overflow-hidden bg-black/8 dark:bg-white/10">
                                            <div class="h-full rounded-full bg-gradient-to-r {{ $palette['bar'] }}" style="width: {{ $dishCount > 0 ? max(8, $sharePct) : 0 }}%"></div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-3.5">
                                    @if($category->image_url)
                                        <div class="flex items-center gap-2">
                                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-10 h-10 object-cover rounded-xl border border-black/10 dark:border-white/10">
                                            <span class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">Ready</span>
                                        </div>
                                    @else
                                        <span class="text-[11px]" style="color: var(--color-muted)">No cover image</span>
                                    @endif
                                </td>

                                <td class="px-5 py-3.5 text-[11px]" style="color: var(--color-muted)">
                                    {{ $category->created_at?->format('M d, Y') }}
                                </td>

                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.categories.edit', $category) }}" data-edit-drawer data-drawer-title="Edit Category" data-drawer-subtitle="Update storefront label and cover image for {{ $category->name }}" title="Edit category" aria-label="Edit {{ $category->name }}" class="cafe-icon-btn cafe-icon-btn--edit">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline"
                                  data-confirm-title="Delete Category"
                                  data-confirm-item-label="Category"
                                  data-confirm-item="{{ $category->name }}"
                                  data-confirm-message="This permanently deletes the category from your cafeteria catalog and removes it from student menu filters."
                                  data-confirm-impact="{{ $dishCount > 0 ? 'This category still has ' . $dishCount . ' linked ' . ($dishCount === 1 ? 'dish' : 'dishes') . ' — move or remove them first if blocked.' : 'This action cannot be undone.' }}"
                                  data-confirm-action="Delete Category">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete category" aria-label="Delete {{ $category->name }}" class="cafe-icon-btn cafe-icon-btn--delete">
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
        </x-table-card>

        <div class="mt-5 cafe-pagination-sticky">
            {{ $categories->links() }}
        </div>
    @endif

    <script>
        (function () {
            const VIEW_KEY = 'admin_categories_view';
            const grid = document.getElementById('categories-grid-view');
            const table = document.getElementById('categories-table-view');
            const buttons = document.querySelectorAll('.cat-view-btn');

            function applyView(mode) {
                const resolved = mode === 'table' ? 'table' : 'grid';
                if (grid) grid.classList.toggle('hidden', resolved !== 'grid');
                if (table) table.classList.toggle('hidden', resolved !== 'table');

                buttons.forEach(function (btn) {
                    const active = btn.getAttribute('data-view-toggle') === resolved;
                    btn.classList.toggle('bg-white', active);
                    btn.classList.toggle('dark:bg-white/15', active);
                    btn.classList.toggle('shadow-sm', active);
                    btn.style.color = active ? 'var(--color-text)' : 'var(--color-muted)';
                });
            }

            window.setCategoriesView = function (mode) {
                try {
                    localStorage.setItem(VIEW_KEY, mode);
                } catch (e) {}
                applyView(mode);
            };

            let saved = 'grid';
            try {
                saved = localStorage.getItem(VIEW_KEY) || 'grid';
            } catch (e) {}
            applyView(saved);
        })();

        function syncCatDialogPreview() {
            const nameInput = document.getElementById('cat-dialog-name');
            const urlInput = document.getElementById('cat-dialog-image');
            const previewName = document.getElementById('cat-dialog-preview-name');
            const previewImg = document.getElementById('cat-dialog-preview-img');
            const previewFallback = document.getElementById('cat-dialog-preview-fallback');

            if (previewName && nameInput) {
                previewName.textContent = nameInput.value.trim() || 'Category Name';
            }

            if (previewImg && previewFallback && urlInput) {
                const url = urlInput.value.trim();
                if (/^https?:\/\//i.test(url)) {
                    previewImg.src = url;
                    previewImg.classList.remove('hidden');
                    previewFallback.classList.add('hidden');
                    previewImg.onerror = function () {
                        previewImg.classList.add('hidden');
                        previewFallback.classList.remove('hidden');
                    };
                } else {
                    previewImg.classList.add('hidden');
                    previewFallback.classList.remove('hidden');
                }
            }
        }
        document.addEventListener('DOMContentLoaded', syncCatDialogPreview);
    </script>

    <x-admin.dialog
        id="createCategoryDialog"
        eyebrow="New Classification"
        title="Create Category"
        subtitle="Add a menu section and optional cover image without leaving the directory."
        :open="request()->boolean('create') || $errors->hasAny(['name', 'image_url'])"
        max-width="max-w-lg"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
            </svg>
        </x-slot:icon>

        <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- Compact Live Preview Card -->
            <div class="admin-dialog-preview flex items-center justify-between gap-3.5">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div id="cat-dialog-preview-fallback" class="w-12 h-12 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                    <img id="cat-dialog-preview-img" src="{{ old('image_url') }}" alt="Category cover preview" class="hidden w-12 h-12 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider" style="color: var(--color-indigo-soft)">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Live Preview</span>
                        </span>
                        <p id="cat-dialog-preview-name" class="font-bold text-sm truncate mt-0.5" style="color: var(--color-text)">
                            {{ old('name') ?: 'Category Name' }}
                        </p>
                    </div>
                </div>
                <span class="text-[11px] font-mono px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/8 shrink-0" style="color: var(--color-muted)">#CAT-NEW</span>
            </div>

            <div>
                <label for="cat-dialog-name" class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">
                    Category Name <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="cat-dialog-name"
                    name="name"
                    required
                    class="glass-input w-full px-3.5 py-2.5 text-sm"
                    value="{{ old('name') }}"
                    placeholder="e.g. Rice &amp; Grilled, Beverages &amp; Cafe"
                    oninput="syncCatDialogPreview()"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <x-image-upload
                name="image"
                label="Cover Image"
                hint="Shown on category directory cards and menu filters · PNG, JPG, WebP up to 5MB"
                preview-callback="syncCatDialogImagePreview"
                :compact="true"
            />
            <script>
                window.syncCatDialogImagePreview = function (url) {
                    const img = document.getElementById('cat-dialog-preview-img');
                    const fallback = document.getElementById('cat-dialog-preview-fallback');
                    if (!img || !fallback) return;
                    if (url) {
                        img.src = url;
                        img.classList.remove('hidden');
                        fallback.classList.add('hidden');
                    } else {
                        img.classList.add('hidden');
                        fallback.classList.remove('hidden');
                    }
                };
            </script>

            <div class="admin-dialog-footer">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px]" style="color: var(--color-muted)">
                    <kbd class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/10 font-mono text-[10px]">Esc</kbd>
                    <span>to close</span>
                </span>
                <div class="flex items-center gap-2.5 ml-auto">
                    <button type="button" onclick="closeAdminDialog('createCategoryDialog')" class="btn-ghost text-xs rounded-full px-4 py-2">Cancel</button>
                    <button type="submit" class="btn-cafe text-xs rounded-full px-5 py-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Create Category</span>
                    </button>
                </div>
            </div>
        </form>
    </x-admin.dialog>
</x-admin.layouts.app>
