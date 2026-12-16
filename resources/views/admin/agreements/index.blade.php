<x-admin.layouts.app :title="__('Business Agreements')">
    <x-admin.page-header
        eyebrow="CONCESSION CONTRACTS"
        title="Business Agreements"
        description="Control fixed rentals, commission rules, effective dates, and approval audit logs."
        tone="cyan"
        scope="Concession Contracts"
    >
        <x-slot:actions>
            <a href="{{ route('admin.vendors.index') }}" class="btn-ghost rounded-full text-xs">Vendors</a>
            @can('create', \App\Models\BusinessAgreement::class)
                <a href="{{ route('admin.agreements.create') }}" class="btn btn-glow-primary text-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                    <span>New Agreement</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Active Contracts</span><span class="kpi-caption">Governing live stalls</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['active']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Active</span><span>In effect</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Pending Approval</span><span class="kpi-caption">Awaiting Super Admin sign-off</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['pending']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Queue</span><span>Submitted contracts</span></div>
        </div>
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Drafts</span><span class="kpi-caption">Editable proposals</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['draft']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Draft</span><span>Not yet active</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Ended / Historical</span><span class="kpi-caption">Terminated or expired</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['terminated']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Archive</span><span>Preserved for audit</span></div>
        </div>
    </div>

    <div class="saas-filter-hub mb-5">
        <form method="GET" action="{{ route('admin.agreements.index') }}" class="space-y-3">
            <div class="saas-filter-row">
                <div class="saas-search-wrap">
                    <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" class="saas-search-input" placeholder="Search code (AGR-...), title, vendor, or counter...">
                </div>
                <div class="saas-select-wrap">
                    <select name="status" onchange="this.form.submit()" aria-label="Agreement status" class="saas-select">
                        <option value="">All Statuses</option>
                        @foreach(\App\Enums\AgreementStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected(request('status') === $statusCase->value)>{{ $statusCase->label() }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div class="saas-select-wrap">
                    <select name="vendor_id" onchange="this.form.submit()" aria-label="Vendor filter" class="saas-select">
                        <option value="">All Vendors</option>
                        @foreach($vendors as $vendorOption)
                            <option value="{{ $vendorOption->id }}" @selected((int) request('vendor_id') === $vendorOption->id)>{{ $vendorOption->name }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <a href="{{ route('admin.agreements.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </a>
            </div>
        </form>
    </div>

    <x-table-card title="Concession Agreements" subtitle="Historical &amp; active terms preserving financial traceability" :badge="$agreements->total() . ' records'" accent="indigo">
        @if($agreements->isEmpty())
            <div class="py-12 px-6 text-center">
                <p class="text-sm font-semibold" style="color: var(--color-text)">No business agreements found</p>
                <p class="text-xs mt-1" style="color: var(--color-muted)">Assign a counter to a vendor first, then draft its concession agreement.</p>
            </div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                            <th scope="col" class="px-4 py-3 font-semibold">Agreement</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vendor &amp; Counter</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Effective Window</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Fixed Rent</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Commission</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($agreements as $agreement)
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.03] transition-colors">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.agreements.show', $agreement) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $agreement->agreement_code }}</a>
                                    <p class="text-[11px] font-semibold truncate max-w-[200px]" style="color: var(--color-text)">{{ $agreement->title }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('admin.vendors.show', $agreement->vendor) }}" class="font-semibold hover:underline" style="color: var(--color-text)">{{ $agreement->vendor?->name }}</a>
                                    <p class="text-[11px]" style="color: var(--color-muted)">{{ $agreement->counter?->name }}</p>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap" style="color: var(--color-muted)">
                                    {{ $agreement->effective_from->format('M d, Y') }}
                                    &ndash;
                                    {{ $agreement->effective_to ? $agreement->effective_to->format('M d, Y') : 'Ongoing' }}
                                </td>
                                <td class="px-3 py-3">
                                    <span class="font-bold" style="color: var(--color-text)">{{ $agreement->formatted_fixed_rent }}</span>
                                    <span class="text-[10.5px] block" style="color: var(--color-muted)">{{ $agreement->rent_cycle->label() }}</span>
                                </td>
                                <td class="px-3 py-3" style="color: var(--color-body)">
                                    <span class="font-semibold">{{ $agreement->commission_type->label() }}</span>
                                    <span class="text-[10.5px] block" style="color: var(--color-muted)">
                                        {{ $agreement->commissionPercentLabel() }} / {{ $agreement->formatted_commission_fixed }} per order
                                    </span>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="{{ $agreement->status->badgeClass() }}">
                                        {{ $agreement->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.agreements.show', $agreement) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Inspect</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="cafe-table-footer cafe-pagination-sticky mt-2">
                {{ $agreements->links() }}
            </div>
        @endif
    </x-table-card>
</x-admin.layouts.app>
