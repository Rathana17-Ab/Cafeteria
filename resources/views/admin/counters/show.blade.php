@php
    use App\Support\Money;

    $statusBadge = match ($counter->status) {
        'active' => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
        'maintenance' => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/25',
        default => 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/25',
    };

    $statusDot = match ($counter->status) {
        'active' => 'bg-emerald-500',
        'maintenance' => 'bg-amber-500',
        default => 'bg-rose-500',
    };
@endphp

<x-admin.layouts.app :title="$counter->name">
    <x-admin.page-header
        eyebrow="STATION CONTROL & AUDIT"
        :title="$counter->name"
        description="Inspect station menu items, staff roster, queue velocity, and operational configuration."
        tone="emerald"
        :pulse="$counter->status === 'active'"
        :badge="ucfirst($counter->status)"
        :badge-class="$statusBadge"
        :scope="$counter->location ?: 'Main Cafeteria Hall'"
    >
        <x-slot:titleExtra>
            <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                {{ $counter->slug }}
            </span>
        </x-slot:titleExtra>
        <x-slot:actions>
            <a href="{{ route('admin.counters.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">All Counters</a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Station Profile Header & Quick Actions -->
    <div class="cafe-card p-4 mb-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            @if($counter->image_url)
                <img src="{{ $counter->image_url }}" alt="{{ $counter->name }}" class="w-14 h-14 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0 shadow-sm">
            @else
                <div class="w-14 h-14 rounded-2xl bg-indigo-500/14 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-extrabold text-base shrink-0">
                    {{ strtoupper(substr($counter->name, 0, 2)) }}
                </div>
            @endif

            <div class="min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-lg font-bold tracking-tight truncate" style="color: var(--color-text)">{{ $counter->name }}</h2>
                    @can('update', $counter)
                        <form action="{{ route('admin.counters.status.update', $counter) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <div class="status-select-wrap">
                                <select
                                    name="status"
                                    onchange="this.form.submit()"
                                    aria-label="Counter operating status"
                                    class="status-select {{ $counter->status === 'active' ? 'status-tone-emerald status-badge--live' : ($counter->status === 'maintenance' ? 'status-tone-amber status-badge--live' : 'status-tone-neutral') }}"
                                >
                                    <option value="active" data-tone="emerald" data-live="1" @selected($counter->status === 'active')>Active</option>
                                    <option value="maintenance" data-tone="amber" data-live="1" @selected($counter->status === 'maintenance')>Maintenance</option>
                                    <option value="inactive" data-tone="neutral" data-live="0" @selected($counter->status === 'inactive')>Inactive</option>
                                </select>
                            </div>
                        </form>
                    @else
                        <span class="status-badge capitalize {{ $counter->status === 'active' ? 'status-tone-emerald status-badge--live' : ($counter->status === 'maintenance' ? 'status-tone-amber status-badge--live' : 'status-tone-neutral') }}">
                            {{ $counter->status }}
                        </span>
                    @endcan
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                        {{ $counter->slug }}
                    </span>
                </div>

                <div class="flex items-center gap-3 flex-wrap mt-1 text-xs" style="color: var(--color-muted)">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>{{ $counter->location ?: 'Main Cafeteria Hall' }}</span>
                    </span>
                    @if($counter->description)
                        <span aria-hidden="true">&middot;</span>
                        <span class="truncate max-w-xl" style="color: var(--color-body)">{{ $counter->description }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <a href="{{ route('counter.dashboard', $counter) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Counter Portal</span>
            </a>

            <a href="{{ route('orders.pickup-board', ['counter' => $counter->id]) }}" target="_blank" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span>Pickup Board</span>
            </a>

            <a href="{{ route('admin.counters.edit', $counter) }}"
               data-edit-drawer
               data-drawer-title="Edit Food Counter"
               data-drawer-subtitle="Update station details, location, and operating status for {{ $counter->name }}"
               title="Edit counter"
               aria-label="Edit {{ $counter->name }}"
               class="cafe-icon-btn cafe-icon-btn--edit">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                <span class="sr-only">Edit</span>
            </a>

            <a href="{{ route('admin.counters.index') }}" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold">All Counters</a>
        </div>
    </div>

    <!-- 4 Executive Station KPI Cards -->
    <div class="kpi-grid !mb-4">
        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Station Revenue</span>
                        <span class="kpi-caption">Completed orders settled</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">$</div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ Money::format($revenueCents) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-emerald">Settled</span>
                <span class="tabular-nums">{{ Money::formatKhr($revenueCents) }}</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Orders &amp; Queue</span>
                        <span class="kpi-caption">{{ $activeQueueCount }} active in kitchen right now</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($counter->orders_count) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-cyan">{{ $activeQueueCount }} Active</span>
                <span>Lifetime orders</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Menu Catalog</span>
                        <span class="kpi-caption">Dishes assigned to this counter</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($counter->menu_items_count) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-indigo">{{ $availableItemsCount }} Available</span>
                <span>Live on menu</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Assigned Staff</span>
                        <span class="kpi-caption">Authorized counter operators</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($counter->users_count) }}</div>
                </div>
            </div>
            <div class="kpi-sub">
                <span class="kpi-pill-chip kpi-chip-amber capitalize">{{ $counter->status }}</span>
                <span>Station roster</span>
            </div>
        </div>
    </div>

    <!-- Ownership & Concession Contract Summary -->
    <div class="cafe-card p-4 mb-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl border inline-flex items-center justify-center shrink-0 {{ $counter->isVendorOperated() ? 'bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300' : 'bg-emerald-500/12 border-emerald-500/20 text-emerald-600 dark:text-emerald-300' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M4 10h16v11H4V10zm1-6h14l2 6H3l2-6z"/></svg>
            </span>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-bold uppercase tracking-wider" style="color: var(--color-muted)">Business Ownership</span>
                    <span class="status-badge {{ $counter->isVendorOperated() ? 'status-tone-indigo' : 'status-tone-emerald' }}">
                        {{ $counter->isVendorOperated() ? 'Vendor Operated' : 'University Owned' }}
                    </span>
                </div>
                @if($counter->isVendorOperated() && $counter->vendor)
                    <p class="text-sm font-bold mt-1" style="color: var(--color-text)">
                        Operated by
                        <a href="{{ route('admin.vendors.show', $counter->vendor) }}" class="text-indigo-600 dark:text-indigo-300 hover:underline">{{ $counter->vendor->name }}</a>
                        <span class="text-xs font-normal" style="color: var(--color-muted)">&middot; Contact: {{ $counter->vendor->contact_name }}</span>
                    </p>
                    @if($activeAgreement)
                        <p class="text-xs mt-0.5" style="color: var(--color-muted)">
                            Active Agreement:
                            <a href="{{ route('admin.agreements.show', $activeAgreement) }}" class="font-mono font-semibold text-emerald-700 dark:text-emerald-300 hover:underline">{{ $activeAgreement->agreement_code }}</a>
                            &middot; Rent {{ $activeAgreement->formatted_fixed_rent }} ({{ $activeAgreement->rent_cycle->label() }})
                            &middot; Commission {{ $activeAgreement->commission_type->label() }}
                        </p>
                    @else
                        <p class="text-xs mt-0.5 text-amber-700 dark:text-amber-300">No currently active business agreement on record for today.</p>
                    @endif
                @else
                    <p class="text-xs mt-1" style="color: var(--color-muted)">Directly operated by the university cafeteria. Revenue, expenses, and operating profit accrue to the university.</p>
                @endif
            </div>
        </div>

        @if($counter->isVendorOperated() && $counter->vendor)
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.vendors.show', $counter->vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">View Vendor</a>
                <a href="{{ route('admin.agreements.create', ['counter_id' => $counter->id, 'vendor_id' => $counter->vendor_id]) }}" class="btn-cafe rounded-full px-3.5 py-1.5 text-xs font-semibold">New Agreement</a>
            </div>
        @endif
    </div>

    <!-- Main 12-Column Operations Workspace -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <!-- Left 8 Cols: Recent Station Orders -->
        <div class="xl:col-span-8">
            <x-table-card
                title="Recent Station Orders"
                subtitle="Latest student tickets routed to {{ $counter->name }}"
                :badge="$recentOrders->count() . ' shown'"
                accent="cyan"
            >
                <x-slot:icon>
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </x-slot:icon>
                <x-slot:actions>
                    <a href="{{ route('admin.orders.index', ['counter' => $counter->id]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">
                        View All Orders
                    </a>
                </x-slot:actions>

                @if($recentOrders->isEmpty())
                    <div class="py-12 px-6 text-center">
                        <p class="text-sm font-semibold" style="color: var(--color-text)">No orders yet</p>
                        <p class="text-xs mt-1" style="color: var(--color-muted)">Orders placed for {{ $counter->name }} will appear here in real time.</p>
                    </div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                    <th class="px-4 py-3 font-semibold">Order Ref</th>
                                    <th class="px-3 py-3 font-semibold">Student</th>
                                    <th class="px-3 py-3 font-semibold">Items</th>
                                    <th class="px-3 py-3 font-semibold">Status</th>
                                    <th class="px-3 py-3 font-semibold text-right">Total</th>
                                    <th class="px-4 py-3 font-semibold text-right">Placed</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($recentOrders as $order)
                                    <tr class="hover:bg-black/[0.025] dark:hover:bg-white/[0.03] transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">
                                                {{ $order->reference_no }}
                                            </a>
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-semibold truncate max-w-[140px]" style="color: var(--color-text)">{{ $order->user?->name ?? 'Guest' }}</p>
                                            <p class="text-[10.5px] truncate max-w-[140px]" style="color: var(--color-muted)">{{ $order->user?->email ?? '' }}</p>
                                        </td>
                                        <td class="px-3 py-3 max-w-[200px]">
                                            <p class="truncate" style="color: var(--color-body)">
                                                {{ $order->items->map(fn ($i) => "{$i->quantity}x {$i->menuItem?->name}")->implode(', ') ?: '—' }}
                                            </p>
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            @include('partials.order-status-badge', ['order' => $order])
                                        </td>
                                        <td class="px-3 py-3 text-right tabular-nums whitespace-nowrap">
                                            <span class="font-bold text-cyan-700 dark:text-cyan-400">{{ Money::format($order->total_amount) }}</span>
                                            <span class="text-[10px] block" style="color: var(--color-muted)">{{ Money::formatKhr($order->total_amount) }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap text-[11px]" style="color: var(--color-muted)">
                                            {{ $order->created_at?->diffForHumans() }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>

        <!-- Right 4 Cols: Counter Menu & Assigned Staff -->
        <div class="xl:col-span-4 flex flex-col gap-4">
            <!-- Counter Menu Items -->
            <x-table-card
                title="Station Menu"
                subtitle="Dishes served at this counter"
                :badge="$counter->menu_items_count . ' total'"
                accent="emerald"
            >
                <x-slot:icon>
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </x-slot:icon>
                <x-slot:actions>
                    <a href="{{ route('admin.menu-items.index') }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">
                        Manage
                    </a>
                </x-slot:actions>

                @if($menuItems->isEmpty())
                    <div class="p-6 text-center">
                        <p class="text-xs font-semibold" style="color: var(--color-muted)">No menu items assigned to this counter yet.</p>
                        <a href="{{ route('admin.menu-items.index', ['create' => 1]) }}" class="btn-ghost rounded-full px-3 py-1 text-xs font-semibold inline-flex mt-3">
                            + Add Dish
                        </a>
                    </div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($menuItems as $dish)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" style="color: var(--color-text)">{{ $dish->name }}</p>
                                    <p class="text-[10.5px] truncate" style="color: var(--color-muted)">
                                        {{ $dish->category?->name ?? 'Uncategorized' }} &middot; {{ Money::format($dish->price) }}
                                    </p>
                                </div>
                                <span class="status-badge shrink-0 {{ $dish->is_available ? 'status-tone-emerald status-badge--live' : 'status-tone-rose' }}">
                                    {{ $dish->is_available ? 'Available' : 'Sold Out' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            <!-- Assigned Staff -->
            <x-table-card
                title="Assigned Users"
                subtitle="Staff with counter portal access"
                :badge="$counter->users->count() . ' ' . \Illuminate\Support\Str::plural('member', $counter->users->count())"
                accent="indigo"
            >
                <x-slot:icon>
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </x-slot:icon>

                @if($counter->users->isEmpty())
                    <div class="p-6 text-center">
                        <p class="text-xs font-semibold" style="color: var(--color-muted)">No users assigned to this counter.</p>
                        <a href="{{ route('admin.users.index') }}" class="btn-ghost rounded-full px-3 py-1 text-xs font-semibold inline-flex mt-3">
                            Manage Users
                        </a>
                    </div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($counter->users as $user)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ $user->initials() }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold truncate" style="color: var(--color-text)">{{ $user->name }}</p>
                                        <p class="text-[10.5px] truncate" style="color: var(--color-muted)">{{ $user->email }}</p>
                                    </div>
                                </div>
                                <span class="text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full capitalize shrink-0 {{ $user->pivot->role === 'admin' ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'bg-black/5 dark:bg-white/10 text-slate-600 dark:text-zinc-300' }}">
                                    {{ $user->pivot->role }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-admin.layouts.app>
