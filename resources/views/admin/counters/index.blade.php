<x-admin.layouts.app :title="__('Counters Station Control')">
    <style>
        /* Modern Carousel Section Header */
        .carousel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.85rem;
        }
        .carousel-title-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .carousel-count-badge {
            background: var(--color-indigo-tint);
            border: 1px solid var(--color-preparing-line);
            color: var(--color-indigo-soft);
            font-size: 0.725rem;
            font-weight: 700;
            padding: 0.2rem 0.65rem;
            border-radius: 9999px;
        }
        .carousel-nav-arrows {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .nav-arrow-btn {
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            background: var(--glass-icon-plate-bg);
            border: 1px solid var(--glass-icon-plate-border);
            color: var(--color-text);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: var(--glass-icon-plate-shadow);
        }
        .nav-arrow-btn:hover {
            transform: scale(1.06);
            box-shadow: var(--glass-shadow);
        }
        .nav-arrow-btn:active {
            transform: scale(0.95);
        }
        .nav-arrow-btn:disabled {
            opacity: 0.35;
            cursor: not-allowed;
            transform: none;
        }

        /* Modern Horizontal Smooth Scroll Carousel */
        .station-carousel-container {
            position: relative;
            margin-bottom: 1.75rem;
            max-width: 100%;
            overflow: hidden;
        }
        .station-carousel {
            display: flex;
            gap: 1.15rem;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            padding: 0.25rem 0.25rem 1rem 0.25rem;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            scrollbar-color: rgba(99, 102, 241, 0.35) transparent;
        }
        .station-carousel::-webkit-scrollbar { height: 6px; }
        .station-carousel::-webkit-scrollbar-track { background: rgba(var(--color-fg-rgb), 0.04); border-radius: 10px; }
        .station-carousel::-webkit-scrollbar-thumb { background: rgba(99, 102, 241, 0.38); border-radius: 10px; }
        .station-carousel::-webkit-scrollbar-thumb:hover { background: rgba(99, 102, 241, 0.65); }

        .station-card {
            flex: 0 0 280px;
            scroll-snap-align: start;
            background: var(--color-surface);
            backdrop-filter: blur(var(--glass-blur)) saturate(155%);
            -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(155%);
            border-radius: 22px;
            padding: 1.25rem 1.35rem;
            border: 1px solid var(--color-border);
            box-shadow: var(--glass-shadow);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .station-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--glass-shadow-hover);
        }

        /* Subtle Frosted Accent Glows */
        .card-amber { border-color: rgba(245, 158, 11, 0.35); background: linear-gradient(160deg, rgba(245, 158, 11, 0.12) 0%, var(--color-surface) 60%); }
        .card-pink { border-color: rgba(236, 72, 153, 0.32); background: linear-gradient(160deg, rgba(236, 72, 153, 0.12) 0%, var(--color-surface) 60%); }
        .card-emerald { border-color: rgba(16, 185, 129, 0.35); background: linear-gradient(160deg, rgba(16, 185, 129, 0.12) 0%, var(--color-surface) 60%); }
        .card-crimson { border-color: rgba(239, 68, 68, 0.35); background: linear-gradient(160deg, rgba(239, 68, 68, 0.12) 0%, var(--color-surface) 60%); }
        .card-cyan { border-color: rgba(6, 182, 212, 0.38); background: linear-gradient(160deg, rgba(6, 182, 212, 0.12) 0%, var(--color-surface) 60%); }
        .card-violet { border-color: rgba(168, 85, 247, 0.38); background: linear-gradient(160deg, rgba(168, 85, 247, 0.12) 0%, var(--color-surface) 60%); }
        .card-teal { border-color: rgba(20, 184, 166, 0.38); background: linear-gradient(160deg, rgba(20, 184, 166, 0.12) 0%, var(--color-surface) 60%); }
        .card-orange { border-color: rgba(249, 115, 22, 0.38); background: linear-gradient(160deg, rgba(249, 115, 22, 0.12) 0%, var(--color-surface) 60%); }
        .card-green { border-color: rgba(34, 197, 94, 0.38); background: linear-gradient(160deg, rgba(34, 197, 94, 0.12) 0%, var(--color-surface) 60%); }

        .station-card-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; gap: 0.5rem; }
        .station-tag { font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; display: flex; align-items: center; gap: 0.45rem; }

        .tag-amber { color: #B45309; } .dark .tag-amber { color: #FBBF24; }
        .tag-pink { color: #BE185D; } .dark .tag-pink { color: #F472B6; }
        .tag-emerald { color: #047857; } .dark .tag-emerald { color: #34D399; }
        .tag-crimson { color: #B91C1C; } .dark .tag-crimson { color: #F87171; }
        .tag-cyan { color: #0E7490; } .dark .tag-cyan { color: #22D3EE; }
        .tag-violet { color: #7E22CE; } .dark .tag-violet { color: #C084FC; }
        .tag-teal { color: #0F766E; } .dark .tag-teal { color: #2DD4BF; }
        .tag-orange { color: #C2410C; } .dark .tag-orange { color: #FB923C; }
        .tag-green { color: #15803D; } .dark .tag-green { color: #4ADE80; }

        .off-pill { background: rgba(var(--color-fg-rgb), 0.08); color: var(--color-muted); font-size: 0.65rem; padding: 0.12rem 0.45rem; border-radius: 9999px; font-weight: 600; }

        .station-icon-wrap {
            width: 36px; height: 36px; border-radius: 9999px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            background: var(--glass-icon-plate-bg);
            border: 1px solid var(--glass-icon-plate-border);
            box-shadow: var(--glass-icon-plate-shadow);
        }
        .icon-amber { color: #D97706; } .icon-pink { color: #DB2777; } .icon-emerald { color: #059669; }
        .icon-crimson { color: #DC2626; } .icon-cyan { color: #0891B2; } .icon-violet { color: #9333EA; }
        .icon-teal { color: #0D9488; } .icon-orange { color: #EA580C; } .icon-green { color: #16A34A; }

        .station-metrics { margin-bottom: 1rem; }
        .staff-count { font-size: 1.55rem; font-weight: 800; color: var(--color-text); display: flex; align-items: baseline; gap: 0.35rem; }
        .staff-count span { font-size: 0.8rem; font-weight: 500; color: var(--color-muted); }
        .queue-status-text { font-size: 0.775rem; color: var(--color-muted); margin-top: 0.2rem; }

        .station-footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--color-border-subtle); padding-top: 0.75rem; }
        .configure-link { font-size: 0.775rem; font-weight: 600; color: var(--color-muted); cursor: pointer; text-decoration: none; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 0.35rem; }
        .configure-link:hover { color: var(--color-text); }

        .btn-glow-primary {
            background: linear-gradient(135deg, var(--color-indigo) 0%, var(--color-cyan) 100%);
            color: #fff;
            border-radius: 9999px;
            padding: 0.5rem 1rem;
            box-shadow: 0 4px 16px rgba(79, 70, 229, 0.32);
            border: none;
            display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 600; text-decoration: none;
        }
        .btn-glow-primary:hover { filter: brightness(1.06); transform: translateY(-1px); color: #fff; }

        /* Table Card and Styles */
        .table-card {
            background: var(--color-surface);
            backdrop-filter: blur(var(--glass-blur)) saturate(155%);
            -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(155%);
            border: 1px solid var(--color-border);
            border-radius: 22px;
            padding: 1.5rem;
            box-shadow: var(--glass-shadow);
            overflow: hidden;
        }
        .table-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .table-top-title h3 { font-size: 1.15rem; font-weight: 800; color: var(--color-text); }
        .table-top-title p { font-size: 0.775rem; color: var(--color-muted); margin-top: 0.15rem; }
        .filters-bar { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
        .search-input-wrap { position: relative; }
        .search-icon { position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--color-muted); width: 15px; height: 15px; }
        .search-input {
            background: var(--glass-input-bg); border: 1px solid var(--glass-input-border); border-radius: 9999px;
            padding: 0.5rem 0.9rem 0.5rem 2.3rem; font-size: 0.8rem; color: var(--color-text); outline: none; width: 250px;
        }
        .search-input::placeholder { color: var(--color-muted); }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .table-card table {
            width: 100%;
            border-collapse: collapse;
        }
        .table-card thead th {
            padding: 0.75rem 1rem;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--color-muted);
            border-bottom: 1px solid var(--color-border-subtle);
            white-space: nowrap;
            text-align: left;
        }
        .table-card tbody td {
            padding: 0.85rem 1rem;
            font-size: 0.825rem;
            border-bottom: 1px solid var(--color-border-subtle);
            vertical-align: middle;
        }
        .table-card tbody tr:last-child td {
            border-bottom: none;
        }
        .station-cell { display: flex; align-items: center; gap: 0.75rem; }
        .station-initial-badge {
            width: 36px; height: 36px; border-radius: 9999px; border: 1px solid;
            display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 800;
        }
        .station-name-text { font-weight: 700; color: var(--color-text); font-size: 0.9rem; }
        .station-slug-text { font-size: 0.725rem; color: var(--color-muted); font-family: monospace; }

        .badge { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.725rem; font-weight: 600; }
        .badge-active { background: var(--color-completed-bg); color: var(--color-completed-fg); border: 1px solid var(--color-completed-line); }
        .badge-maintenance { background: var(--color-pending-bg); color: var(--color-pending-fg); border: 1px solid var(--color-pending-line); }
        .badge-inactive { background: rgba(var(--color-fg-rgb), 0.08); color: var(--color-muted); }

        .queue-pill { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 9999px; font-weight: 700; font-size: 0.775rem; }
        .queue-low { background: var(--color-preparing-bg); color: var(--color-preparing-fg); }
        .queue-high { background: var(--color-cancelled-bg); color: var(--color-cancelled-fg); font-weight: 800; }

        .action-group { display: flex; align-items: center; justify-content: flex-end; gap: 0.4rem; }
        .btn-ghost-action {
            background: rgba(var(--color-fg-rgb), 0.06); border: 1px solid var(--color-border-subtle); color: var(--color-body);
            padding: 0.32rem 0.78rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;
            cursor: pointer; transition: all 0.2s ease; text-decoration: none;
        }
        .btn-ghost-action:hover { color: var(--color-text); background: rgba(var(--color-fg-rgb), 0.12); }
        .btn-ghost-danger { color: var(--color-red-soft); border-color: var(--color-cancelled-line); }
        .btn-ghost-danger:hover { background: var(--color-cancelled-bg); color: var(--color-cancelled-fg); }
    </style>

    <!-- Page Header Section -->
    <x-admin.page-header
        eyebrow="STATION MANAGEMENT"
        title="Food Counters Station Control"
        description="Oversee kitchen dispatch stations, queue loads, ownership models, and assigned staff."
        tone="emerald"
        :pulse="true"
        scope="Station Network"
    >
        <x-slot:actions>
            <a href="{{ route('orders.pickup-board') }}" target="_blank" class="btn-ghost rounded-full text-xs">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span>TV Board</span>
            </a>
            <button type="button" onclick="openAdminDialog('createCounterDialog')" class="btn btn-glow-primary text-xs">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Add Counter</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Modern Carousel Section -->
    <div class="carousel-header">
        <div class="carousel-title-group">
            <h3 style="font-size:0.95rem; font-weight:800; color: var(--color-text); text-transform:uppercase; letter-spacing:0.04em;">Active Station Hubs</h3>
            <span class="carousel-count-badge" id="carouselIndicator">{{ $counters->count() }} Stations Configured</span>
        </div>
        
        <!-- Smooth Scroll Navigation Arrows -->
        <div class="carousel-nav-arrows">
            <button id="btnPrev" class="nav-arrow-btn" onclick="scrollCarousel(-1)" aria-label="Previous counters" title="Scroll left">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button id="btnNext" class="nav-arrow-btn" onclick="scrollCarousel(1)" aria-label="Next counters" title="Scroll right">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </div>

    <!-- Scrollable Carousel Container -->
    <div class="station-carousel-container">
        <div class="station-carousel" id="stationCarousel">
            @forelse($counters as $counter)
                @php
                    $activeQueue = $counter->active_orders_count ?? 0;
                    $staffCount = $counter->staff_count ?? $counter->users_count;
                    $nameLower = strtolower($counter->name . ' ' . $counter->slug);

                    if (str_contains($nameLower, 'asian') || str_contains($nameLower, 'rice') || str_contains($nameLower, 'wok')) {
                        $cardClass = 'card-amber'; $tagClass = 'tag-amber'; $iconClass = 'icon-amber'; $iconType = 'asian';
                    } elseif (str_contains($nameLower, 'dessert') || str_contains($nameLower, 'coffee') || str_contains($nameLower, 'cafe')) {
                        $cardClass = 'card-pink'; $tagClass = 'tag-pink'; $iconClass = 'icon-pink'; $iconType = 'coffee';
                    } elseif (str_contains($nameLower, 'salad') || str_contains($nameLower, 'fresh') || str_contains($nameLower, 'green') || str_contains($nameLower, 'veg')) {
                        $cardClass = 'card-emerald'; $tagClass = 'tag-emerald'; $iconClass = 'icon-emerald'; $iconType = 'salad';
                    } elseif (str_contains($nameLower, 'grill') || str_contains($nameLower, 'bbq') || str_contains($nameLower, 'hot') || str_contains($nameLower, 'steak')) {
                        $cardClass = 'card-crimson'; $tagClass = 'tag-crimson'; $iconClass = 'icon-crimson'; $iconType = 'grill';
                    } elseif (str_contains($nameLower, 'noodle') || str_contains($nameLower, 'kuy teav') || str_contains($nameLower, 'soup')) {
                        $cardClass = 'card-cyan'; $tagClass = 'tag-cyan'; $iconClass = 'icon-cyan'; $iconType = 'noodle';
                    } elseif (str_contains($nameLower, 'bakery') || str_contains($nameLower, 'pastry') || str_contains($nameLower, 'bread')) {
                        $cardClass = 'card-violet'; $tagClass = 'tag-violet'; $iconClass = 'icon-violet'; $iconType = 'bakery';
                    } elseif (str_contains($nameLower, 'smoothie') || str_contains($nameLower, 'juice') || str_contains($nameLower, 'drink') || str_contains($nameLower, 'beverage')) {
                        $cardClass = 'card-teal'; $tagClass = 'tag-teal'; $iconClass = 'icon-teal'; $iconType = 'juice';
                    } elseif (str_contains($nameLower, 'pizza') || str_contains($nameLower, 'pasta')) {
                        $cardClass = 'card-orange'; $tagClass = 'tag-orange'; $iconClass = 'icon-orange'; $iconType = 'pizza';
                    } elseif (str_contains($nameLower, 'halal') || str_contains($nameLower, 'shawarma')) {
                        $cardClass = 'card-green'; $tagClass = 'tag-green'; $iconClass = 'icon-green'; $iconType = 'halal';
                    } else {
                        $palettes = [
                            ['card-amber', 'tag-amber', 'icon-amber', 'asian'],
                            ['card-pink', 'tag-pink', 'icon-pink', 'coffee'],
                            ['card-emerald', 'tag-emerald', 'icon-emerald', 'salad'],
                            ['card-crimson', 'tag-crimson', 'icon-crimson', 'grill'],
                            ['card-cyan', 'tag-cyan', 'icon-cyan', 'noodle'],
                            ['card-violet', 'tag-violet', 'icon-violet', 'bakery'],
                            ['card-teal', 'tag-teal', 'icon-teal', 'juice'],
                            ['card-orange', 'tag-orange', 'icon-orange', 'pizza'],
                            ['card-green', 'tag-green', 'icon-green', 'halal'],
                        ];
                        $selected = $palettes[$counter->id % count($palettes)];
                        $cardClass = $selected[0]; $tagClass = $selected[1]; $iconClass = $selected[2]; $iconType = $selected[3];
                    }
                @endphp

                <div class="station-card {{ $cardClass }}" id="card-{{ $counter->slug }}">
                    <div>
                        <div class="station-card-top">
                            <span class="station-tag {{ $tagClass }}">
                                {{ $counter->name }}
                                @if($counter->status !== 'active')
                                    <span class="off-pill">Off</span>
                                @endif
                            </span>

                            <!-- Unique Station SVG Icon (No Emojis) -->
                            <div class="station-icon-wrap {{ $iconClass }}">
                                @if($iconType === 'asian')
                                    <!-- Wok / Asian Noodles Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v3m4-3v3M8 3v3m12 6a8 8 0 01-16 0h16zm-16 0v1a5 5 0 0010 0v-1m-10 1a7 7 0 0014 0v-1"/>
                                    </svg>
                                @elseif($iconType === 'coffee')
                                    <!-- Steaming Coffee Mug Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 2v3m4-3v3m4-3v3"/>
                                    </svg>
                                @elseif($iconType === 'salad')
                                    <!-- Fresh Salad / Healthy Leaf Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21a9 9 0 01-9-9c0-4.97 4.03-9 9-9 4.03 9 9 4.03 9 9 0 4.97-4.03 9-9 9zm0 0v-9m0 0l4-4m-4 4L8 8"/>
                                    </svg>
                                @elseif($iconType === 'grill')
                                    <!-- Flame BBQ / Grill Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                                    </svg>
                                @elseif($iconType === 'noodle')
                                    <!-- Noodle Express / Soup Bowl Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                @elseif($iconType === 'bakery')
                                    <!-- Bakery & Pastry Bread Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10c0-3.314 3.582-6 8-6s8 2.686 8 6c0 4.418-3.582 8-8 8s-8-3.582-8-8zm4-1v2m4-3v4m4-3v2"/>
                                    </svg>
                                @elseif($iconType === 'juice')
                                    <!-- Fresh Smoothie & Juice Cup Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                    </svg>
                                @elseif($iconType === 'pizza')
                                    <!-- Pizza & Pasta Pan Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l9 16H3l9-16zm0 5a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm-3 7a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm6 0a1.5 1.5 0 100 3 1.5 1.5 0 000-3z"/>
                                    </svg>
                                @elseif($iconType === 'halal')
                                    <!-- Halal Kitchen & Shawarma Crescent Icon -->
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                    </svg>
                                @else
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                    </svg>
                                @endif
                            </div>
                        </div>

                        <div class="station-metrics">
                            <div class="staff-count">{{ $staffCount }} <span>Staff</span></div>
                            <div class="queue-status-text">
                                Queue: <strong style="color: var(--color-text);">{{ $activeQueue }} {{ \Illuminate\Support\Str::plural('order', $activeQueue) }}</strong>
                                @if($counter->status !== 'active')
                                    (Closed)
                                @elseif($activeQueue >= 3)
                                    (High Volume)
                                @elseif($activeQueue > 0)
                                    (Est: {{ $activeQueue * 3 }} min)
                                @else
                                    (Clear)
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="station-footer">
                        @php
                            $cTone = $counter->status === 'active' ? 'emerald' : ($counter->status === 'maintenance' ? 'amber' : 'neutral');
                        @endphp
                        @can('update', $counter)
                            <div class="status-select-wrap">
                                <select
                                    id="card-counter-status-{{ $counter->id }}"
                                    data-current-status="{{ $counter->status }}"
                                    onchange="changeAdminCounterStatus({{ $counter->id }}, @js($counter->name), @js(route('admin.counters.status.update', $counter)), this)"
                                    aria-label="Operating status for {{ $counter->name }}"
                                    class="status-select status-tone-{{ $cTone }} {{ $counter->status !== 'inactive' ? 'status-badge--live' : '' }}"
                                >
                                    <option value="active" data-tone="emerald" data-live="1" @selected($counter->status === 'active')>Active</option>
                                    <option value="maintenance" data-tone="amber" data-live="1" @selected($counter->status === 'maintenance')>Maintenance</option>
                                    <option value="inactive" data-tone="neutral" data-live="0" @selected($counter->status === 'inactive')>Offline</option>
                                </select>
                            </div>
                        @else
                            @if($counter->status === 'active')
                                <span class="status-badge status-tone-emerald status-badge--live">Active</span>
                            @elseif($counter->status === 'maintenance')
                                <span class="status-badge status-tone-amber status-badge--live">Maintenance</span>
                            @else
                                <span class="status-badge status-tone-neutral">Offline</span>
                            @endif
                        @endcan

                        <a href="{{ route('admin.counters.show', $counter) }}" class="configure-link">
                            <span>Launch KDS</span>
                            <svg class="w-3.5 h-3.5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm w-full" style="color: var(--color-muted)">
                    No counters currently configured.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Rich Modern Filter Dock -->
    <div class="saas-filter-hub">
        <form method="GET" action="{{ route('admin.counters.index') }}" class="space-y-3">
            <div class="saas-filter-row">
                <div class="saas-search-wrap">
                    <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" class="saas-search-input" placeholder="Search counter station, slug, or campus hall...">
                </div>
                <div class="saas-select-wrap">
                    <select name="status" onchange="this.form.submit()" aria-label="Status" class="saas-select">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status')==='active')>Active Online</option>
                        <option value="maintenance" @selected(request('status')==='maintenance')>Maintenance</option>
                        <option value="inactive" @selected(request('status')==='inactive')>Inactive</option>
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div class="saas-select-wrap">
                    <select name="ownership" onchange="this.form.submit()" aria-label="Ownership Model" class="saas-select">
                        <option value="">All Ownership Models</option>
                        <option value="university_owned" @selected(request('ownership')==='university_owned')>University Owned</option>
                        <option value="vendor_operated" @selected(request('ownership')==='vendor_operated')>Vendor Operated</option>
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div class="saas-select-wrap">
                    <select name="sort" onchange="this.form.submit()" aria-label="Sort Counters" class="saas-select">
                        <option value="name" @selected(request('sort', 'name')==='name')>Sort: Name (A–Z)</option>
                        <option value="dishes" @selected(request('sort')==='dishes')>Most Menu Items</option>
                        <option value="orders" @selected(request('sort')==='orders')>Most Orders</option>
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <a href="{{ route('admin.counters.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </a>
            </div>

            <div class="saas-presets-row">
                <a href="{{ route('admin.counters.index') }}" class="saas-preset-pill {{ !request('status') && !request('ownership') ? 'is-active' : '' }}">All Stations</a>
                <a href="{{ route('admin.counters.index', ['status' => 'active']) }}" class="saas-preset-pill {{ request('status')==='active' ? 'is-active' : '' }}">Active Online</a>
                <a href="{{ route('admin.counters.index', ['status' => 'maintenance']) }}" class="saas-preset-pill {{ request('status')==='maintenance' ? 'is-active' : '' }}">In Maintenance</a>
                <a href="{{ route('admin.counters.index', ['status' => 'inactive']) }}" class="saas-preset-pill {{ request('status')==='inactive' ? 'is-active' : '' }}">Paused / Inactive</a>
                <a href="{{ route('admin.counters.index', ['ownership' => 'university_owned']) }}" class="saas-preset-pill {{ request('ownership')==='university_owned' ? 'is-active' : '' }}">University Owned</a>
                <a href="{{ route('admin.counters.index', ['ownership' => 'vendor_operated']) }}" class="saas-preset-pill {{ request('ownership')==='vendor_operated' ? 'is-active' : '' }}">Vendor Operated</a>
            </div>
        </form>
    </div>

    <!-- Lower Section: Registered Campus Counters Master Table -->
    <div class="table-card">
        <div class="table-top flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl border bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M4 10V7a1 1 0 011-1h14a1 1 0 011 1v3M5 10v9a1 1 0 001 1h12a1 1 0 001-1v-9M9 20v-5a1 1 0 011-1h4a1 1 0 011 1v5"/></svg>
                </span>
                <div class="table-top-title min-w-0">
                    <h3>Registered Campus Counters</h3>
                    <p>Master roster of {{ $counters->count() }} kitchen prep lines, capacity, and active staffing</p>
                </div>
            </div>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 tabular-nums shrink-0" style="color: var(--color-muted)">
                {{ $counters->total() }} {{ \Illuminate\Support\Str::plural('station', $counters->total()) }}
            </span>
        </div>

        @if($counters->isEmpty())
            <div class="p-12 text-center">
                <div class="mx-auto w-12 h-12 rounded-xl bg-white/5 flex items-center justify-center text-zinc-400 mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <p class="font-bold text-sm" style="color: var(--color-text)">No food counters found</p>
                <p class="text-xs mt-1" style="color: var(--color-muted)">Create your first food counter to start routing student orders.</p>
                <button type="button" onclick="openAdminDialog('createCounterDialog')" class="btn btn-glow-primary inline-flex mt-4 text-xs">+ Add Counter</button>
            </div>
        @else
            <div class="table-wrap cafe-table-scroll cafe-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Counter Station</th>
                            <th>Ownership</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Menu Items</th>
                            <th>Active Staff</th>
                            <th>Live Queue</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="counterTableBody">
                        @foreach($counters as $counter)
                            @php
                                $cQueue = $counter->active_orders_count ?? 0;
                                $cStaff = $counter->staff_count ?? $counter->users_count;
                                $cNameLower = strtolower($counter->name);
                                
                                $badgeStyle = match(true) {
                                    str_contains($cNameLower, 'asian') => 'background:rgba(245,158,11,0.14); color:#d97706; border-color:rgba(245,158,11,0.3);',
                                    str_contains($cNameLower, 'dessert') || str_contains($cNameLower, 'coffee') => 'background:rgba(236,72,153,0.14); color:#db2777; border-color:rgba(236,72,153,0.3);',
                                    str_contains($cNameLower, 'salad') => 'background:rgba(16,185,129,0.14); color:#059669; border-color:rgba(16,185,129,0.3);',
                                    str_contains($cNameLower, 'grill') => 'background:rgba(239,68,68,0.14); color:#dc2626; border-color:rgba(239,68,68,0.3);',
                                    str_contains($cNameLower, 'noodle') => 'background:rgba(6,182,212,0.14); color:#0891b2; border-color:rgba(6,182,212,0.35);',
                                    str_contains($cNameLower, 'bakery') => 'background:rgba(168,85,247,0.14); color:#9333ea; border-color:rgba(168,85,247,0.35);',
                                    str_contains($cNameLower, 'smoothie') || str_contains($cNameLower, 'juice') => 'background:rgba(20,184,166,0.14); color:#0d9488; border-color:rgba(20,184,166,0.35);',
                                    str_contains($cNameLower, 'pizza') => 'background:rgba(249,115,22,0.14); color:#ea580c; border-color:rgba(249,115,22,0.35);',
                                    default => 'background:rgba(34,197,94,0.14); color:#16a34a; border-color:rgba(34,197,94,0.35);'
                                };
                            @endphp
                            <tr data-status="{{ $counter->status }}">
                                <td>
                                    <div class="station-cell">
                                        <div class="station-initial-badge" style="{{ $badgeStyle }}">
                                            {{ strtoupper(substr($counter->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="station-name-text">{{ $counter->name }}</div>
                                            <div class="station-slug-text">{{ $counter->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($counter->isVendorOperated() && $counter->vendor)
                                        <a href="{{ route('admin.vendors.show', $counter->vendor) }}" class="status-badge status-tone-indigo hover:brightness-110 transition">
                                            {{ $counter->vendor->name }}
                                        </a>
                                    @else
                                        <span class="status-badge status-tone-emerald">
                                            University Owned
                                        </span>
                                    @endif
                                </td>
                                <td style="color: var(--color-muted);">{{ $counter->location ?? 'Main Cafeteria Hall' }}</td>
                                <td>
                                    @php
                                        $cRowTone = $counter->status === 'active' ? 'emerald' : ($counter->status === 'maintenance' ? 'amber' : 'neutral');
                                    @endphp
                                    @can('update', $counter)
                                        <div class="status-select-wrap">
                                            <select
                                                id="table-counter-status-{{ $counter->id }}"
                                                data-current-status="{{ $counter->status }}"
                                                onchange="changeAdminCounterStatus({{ $counter->id }}, @js($counter->name), @js(route('admin.counters.status.update', $counter)), this)"
                                                aria-label="Operating status for {{ $counter->name }}"
                                                class="status-select status-tone-{{ $cRowTone }} {{ $counter->status !== 'inactive' ? 'status-badge--live' : '' }}"
                                            >
                                                <option value="active" data-tone="emerald" data-live="1" @selected($counter->status === 'active')>Active</option>
                                                <option value="maintenance" data-tone="amber" data-live="1" @selected($counter->status === 'maintenance')>Maintenance</option>
                                                <option value="inactive" data-tone="neutral" data-live="0" @selected($counter->status === 'inactive')>Inactive</option>
                                            </select>
                                        </div>
                                    @else
                                        @if($counter->status==='active')
                                            <span class="status-badge status-tone-emerald">Active</span>
                                        @elseif($counter->status==='maintenance')
                                            <span class="status-badge status-tone-amber status-badge--live">Maintenance</span>
                                        @else
                                            <span class="status-badge status-tone-neutral">Inactive</span>
                                        @endif
                                    @endcan
                                </td>
                                <td><strong style="color: var(--color-text);">{{ $counter->menu_items_count }}</strong> <span style="font-size:0.75rem; color:var(--color-muted);">dishes</span></td>
                                <td><strong style="color: var(--color-text);">{{ $cStaff }}</strong></td>
                                <td>
                                    <span class="queue-pill {{ $cQueue >= 3 ? 'queue-high' : 'queue-low' }}">{{ $cQueue }}</span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="{{ route('admin.counters.show', $counter) }}" class="btn-ghost-action">View</a>
                                        <a href="{{ route('admin.counters.edit', $counter) }}" data-edit-drawer data-drawer-title="Edit Food Counter" data-drawer-subtitle="Update station details, location, and operating status for {{ $counter->name }}" title="Edit counter" aria-label="Edit {{ $counter->name }}" class="cafe-icon-btn cafe-icon-btn--edit">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.counters.destroy', $counter) }}" method="POST" class="inline"
                                              data-confirm-title="Delete Food Counter"
                                              data-confirm-item-label="Counter"
                                              data-confirm-item="{{ $counter->name }}"
                                              data-confirm-message="This permanently deletes the counter station and removes its kitchen routing from the cafeteria."
                                              data-confirm-impact="Staff assignments and active counter routing will be disconnected. This action cannot be undone."
                                              data-confirm-action="Delete Counter">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete counter" aria-label="Delete {{ $counter->name }}" class="cafe-icon-btn cafe-icon-btn--delete">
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

            <div class="cafe-table-footer cafe-pagination-sticky -mx-6 -mb-6 mt-3">
                {{ $counters->links() }}
            </div>
        @endif
    </div>

    <!-- Carousel Smooth Scroll Scripts -->
    <script>
        function scrollCarousel(direction) {
            const carousel = document.getElementById('stationCarousel');
            if (!carousel) return;
            const cardWidth = 300; // card flex width + gap
            carousel.scrollBy({
                left: direction * (cardWidth * 2),
                behavior: 'smooth'
            });
            setTimeout(updateArrowStates, 350);
        }

        function updateArrowStates() {
            const carousel = document.getElementById('stationCarousel');
            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            if (!carousel || !btnPrev || !btnNext) return;

            const atStart = carousel.scrollLeft <= 5;
            const atEnd = carousel.scrollLeft + carousel.clientWidth >= carousel.scrollWidth - 10;

            btnPrev.disabled = atStart;
            btnNext.disabled = atEnd;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const carousel = document.getElementById('stationCarousel');
            if (carousel) {
                carousel.addEventListener('scroll', updateArrowStates, { passive: true });
                updateArrowStates();
            }

            const nameInp = document.getElementById('counter-dialog-name');
            const slugInp = document.getElementById('counter-dialog-slug');
            if (nameInp && slugInp) {
                let manualSlug = slugInp.value.trim().length > 0;
                slugInp.addEventListener('input', () => {
                    manualSlug = slugInp.value.trim().length > 0;
                });
                nameInp.addEventListener('input', () => {
                    if (!manualSlug) {
                        slugInp.value = nameInp.value
                            .toLowerCase()
                            .trim()
                            .replace(/[^a-z0-9\s-]/g, '')
                            .replace(/\s+/g, '-')
                            .replace(/-+/g, '-');
                    }
                });
            }
        });
        function applyCounterStatusSelect(selectEl, status) {
            if (!selectEl) return;
            if (selectEl.value !== status) {
                selectEl.value = status;
            }
            selectEl.setAttribute('data-current-status', status);
            selectEl.classList.toggle('status-tone-emerald', status === 'active');
            selectEl.classList.toggle('status-tone-amber', status === 'maintenance');
            selectEl.classList.toggle('status-tone-neutral', status === 'inactive');
            selectEl.classList.toggle('status-badge--live', status !== 'inactive');
            selectEl.dispatchEvent(new Event('change', { bubbles: false }));
        }

        function changeAdminCounterStatus(counterId, counterName, url, triggerEl) {
            const nextStatus = triggerEl?.value;
            const prevStatus = triggerEl?.getAttribute('data-current-status') || 'active';
            if (!nextStatus || nextStatus === prevStatus) return;

            const cardSelect = document.getElementById(`card-counter-status-${counterId}`);
            const tableSelect = document.getElementById(`table-counter-status-${counterId}`);
            const row = tableSelect?.closest('tr');
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            applyCounterStatusSelect(cardSelect, nextStatus);
            applyCounterStatusSelect(tableSelect, nextStatus);
            if (row) row.setAttribute('data-status', nextStatus);

            fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: nextStatus })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'Status update rejected');
                }
                if (window.CafeteriaToast) {
                    window.CafeteriaToast.show(`${counterName} marked ${data.label || nextStatus}`, { variant: 'success', title: 'Station Updated' });
                }
            })
            .catch(err => {
                applyCounterStatusSelect(cardSelect, prevStatus);
                applyCounterStatusSelect(tableSelect, prevStatus);
                if (row) row.setAttribute('data-status', prevStatus);
                if (window.CafeteriaToast) {
                    window.CafeteriaToast.show(err.message || 'Could not update station status', { variant: 'error', title: 'Update Failed' });
                }
            });
        }
    </script>

    <x-admin.dialog
        id="createCounterDialog"
        eyebrow="Station Management"
        title="Create Counter"
        subtitle="Add a new kitchen counter station without leaving the operations panel."
        :open="request()->boolean('create') || $errors->hasAny(['name', 'slug', 'description', 'image_url', 'status', 'location'])"
        max-width="max-w-2xl"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2"/>
            </svg>
        </x-slot:icon>
        <form action="{{ route('admin.counters.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="counter-dialog-name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Counter Name *
                    </label>
                    <input
                        type="text"
                        id="counter-dialog-name"
                        name="name"
                        required
                        value="{{ old('name') }}"
                        placeholder="e.g. Noodle Express"
                        class="glass-input w-full px-3.5 py-2.5 text-sm"
                    >
                    @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="counter-dialog-slug" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Slug *
                    </label>
                    <input
                        type="text"
                        id="counter-dialog-slug"
                        name="slug"
                        required
                        value="{{ old('slug') }}"
                        placeholder="noodle-express"
                        class="glass-input w-full px-3.5 py-2.5 text-sm font-mono"
                    >
                    @error('slug')<p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="counter-dialog-desc" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                    Description
                </label>
                <textarea
                    id="counter-dialog-desc"
                    name="description"
                    rows="2"
                    placeholder="Freshly prepared dishes and station specialties..."
                    class="glass-input w-full px-3.5 py-2.5 text-sm"
                >{{ old('description') }}</textarea>
                @error('description')<p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <x-image-upload
                name="image"
                label="Counter Photo"
                hint="PNG, JPG, WebP up to 5MB"
                :compact="true"
            />

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="counter-dialog-status" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Status *
                    </label>
                    <select id="counter-dialog-status" name="status" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                        <option value="maintenance" @selected(old('status') === 'maintenance')>Maintenance</option>
                    </select>
                    @error('status')<p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="counter-dialog-location" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Location
                    </label>
                    <input
                        type="text"
                        id="counter-dialog-location"
                        name="location"
                        value="{{ old('location') }}"
                        placeholder="Building A, Floor 1"
                        class="glass-input w-full px-3.5 py-2.5 text-sm"
                    >
                    @error('location')<p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="admin-dialog-footer">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px]" style="color: var(--color-muted)">
                    <kbd class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/10 font-mono text-[10px]">Esc</kbd>
                    <span>to close</span>
                </span>
                <div class="flex items-center gap-2.5 ml-auto">
                    <button type="button" onclick="closeAdminDialog('createCounterDialog')" class="btn-ghost text-xs rounded-full px-4 py-2">Cancel</button>
                    <button type="submit" class="btn-cafe text-xs rounded-full px-5 py-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Create Counter</span>
                    </button>
                </div>
            </div>
        </form>
    </x-admin.dialog>
</x-admin.layouts.app>
