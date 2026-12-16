<x-admin.layouts.app :title="__('Vendors Directory')">
    <x-admin.page-header
        eyebrow="CONCESSION MANAGEMENT"
        title="Independent Vendors"
        description="Manage external concession operators, team rosters, assigned stalls, and active leases."
        tone="cyan"
        scope="Concession Directory"
    >
        <x-slot:actions>
            <a href="{{ route('admin.agreements.index') }}" class="btn-ghost rounded-full text-xs">Agreements</a>
            @can('create', \App\Models\Vendor::class)
                <a href="{{ route('admin.vendors.create') }}" class="btn btn-glow-primary text-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                    <span>Register Vendor</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header">
                <div class="kpi-title-wrap">
                    <span class="kpi-label">Registered Vendors</span>
                    <span class="kpi-caption">All concession entities</span>
                </div>
            </div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['total']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Directory</span><span>Platform total</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header">
                <div class="kpi-title-wrap">
                    <span class="kpi-label">Active Vendors</span>
                    <span class="kpi-caption">Eligible to operate counters</span>
                </div>
            </div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['active']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Active</span><span>Good standing</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header">
                <div class="kpi-title-wrap">
                    <span class="kpi-label">Suspended</span>
                    <span class="kpi-caption">Restricted from new stalls</span>
                </div>
            </div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['suspended']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Hold</span><span>Under review</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header">
                <div class="kpi-title-wrap">
                    <span class="kpi-label">Inactive</span>
                    <span class="kpi-caption">Archived or offboarded</span>
                </div>
            </div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['inactive']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Closed</span><span>Historical record</span></div>
        </div>
    </div>

    <div class="saas-filter-hub mb-5">
        <form method="GET" action="{{ route('admin.vendors.index') }}" class="space-y-3">
            <div class="saas-filter-row">
                <div class="saas-search-wrap">
                    <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" class="saas-search-input" placeholder="Search vendor name, slug, contact person, or email...">
                </div>
                <div class="saas-select-wrap">
                    <select name="status" onchange="this.form.submit()" aria-label="Vendor status" class="saas-select">
                        <option value="">All Statuses</option>
                        @foreach(\App\Enums\VendorStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected(request('status') === $statusCase->value)>{{ $statusCase->label() }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div class="saas-select-wrap">
                    <select name="sort" onchange="this.form.submit()" aria-label="Sort vendors" class="saas-select">
                        <option value="name" @selected(request('sort', 'name') === 'name')>Sort: Name (A–Z)</option>
                        <option value="counters" @selected(request('sort') === 'counters')>Most Counters</option>
                        <option value="recent" @selected(request('sort') === 'recent')>Newest First</option>
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <a href="{{ route('admin.vendors.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </a>
            </div>
        </form>
    </div>

    <x-table-card
        title="Registered Vendors"
        subtitle="External businesses operating counters inside CampusBite"
        :badge="$vendors->total() . ' total'"
        accent="indigo"
    >
        <x-slot:icon>
            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M4 10h16v11H4V10zm1-6h14l2 6H3l2-6z"/></svg>
        </x-slot:icon>

        @if($vendors->isEmpty())
            <div class="py-12 px-6 text-center">
                <p class="text-sm font-semibold" style="color: var(--color-text)">No vendors registered yet</p>
                <p class="text-xs mt-1" style="color: var(--color-muted)">Register independent cafeteria vendors to assign stalls and agreements.</p>
                @can('create', \App\Models\Vendor::class)
                    <a href="{{ route('admin.vendors.create') }}" class="btn btn-glow-primary inline-flex mt-4 text-xs">+ Register Vendor</a>
                @endcan
            </div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                            <th scope="col" class="px-4 py-3 font-semibold">Vendor</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Primary Contact</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Counters</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Active Contracts</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Team</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($vendors as $vendor)
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.03] transition-colors">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.vendors.show', $vendor) }}" class="font-bold text-sm text-indigo-600 dark:text-indigo-300 hover:underline">{{ $vendor->name }}</a>
                                    <div class="text-[11px] font-mono" style="color: var(--color-muted)">{{ $vendor->slug }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold" style="color: var(--color-text)">{{ $vendor->contact_name }}</p>
                                    <p class="text-[11px]" style="color: var(--color-muted)">{{ $vendor->contact_email ?: ($vendor->contact_phone ?: '—') }}</p>
                                </td>
                                <td class="px-3 py-3 font-semibold" style="color: var(--color-text)">{{ $vendor->counters_count }}</td>
                                <td class="px-3 py-3 font-semibold" style="color: var(--color-text)">{{ $vendor->active_agreements_count }}</td>
                                <td class="px-3 py-3 font-semibold" style="color: var(--color-text)">{{ $vendor->active_users_count }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="{{ $vendor->status->badgeClass() }}">
                                        {{ $vendor->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.vendors.show', $vendor) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Manage</a>
                                        @can('update', $vendor)
                                            <a href="{{ route('admin.vendors.edit', $vendor) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Edit</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="cafe-table-footer cafe-pagination-sticky mt-2">
                {{ $vendors->links() }}
            </div>
        @endif
    </x-table-card>
</x-admin.layouts.app>
