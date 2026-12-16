@use('App\Support\Money')
<x-admin.layouts.app :title="__('Purchasing & Suppliers')">
    <x-admin.page-header
        eyebrow="PROCUREMENT & ACCOUNTS PAYABLE"
        :title="$showVendorScope ? 'Vendor Suppliers Registry (Admin Audit)' : 'University Suppliers & Purchasing'"
        description="Manage approved suppliers, purchase requests, issued orders, and AP balances."
        tone="cyan"
        :scope="$showVendorScope ? 'Vendor Audit Scope' : 'University AP'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.purchasing.suppliers.create') }}" class="btn btn-glow-primary text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>New Supplier</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">University Suppliers</span><span class="kpi-caption">Approved procurement partners</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['suppliers']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">{{ $summary['active_suppliers'] }} active</span><span>University owned</span></div>
        </div>
        <div class="kpi-card {{ $summary['pending_requests'] > 0 ? 'kpi-card-amber' : 'kpi-card-emerald' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Pending Requests</span><span class="kpi-caption">Awaiting manager review</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['pending_requests']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip {{ $summary['pending_requests'] > 0 ? 'kpi-chip-amber' : 'kpi-chip-emerald' }}">Workflow</span><span>University counters</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Open Purchase Orders</span><span class="kpi-caption">Issued or awaiting delivery</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['open_pos']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Active</span><span>Pending full receipt</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Unpaid Invoices (AP)</span><span class="kpi-caption">University payable balance</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['unpaid_ap_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Payables</span><span>University counters</span></div>
        </div>
    </div>

    <div class="cafe-card p-4 mb-5">
        <form method="GET" action="{{ route('admin.purchasing.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Search Supplier / Code / Contact</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. SUP-2026 or Wholesale" class="cafe-input w-full text-xs">
            </div>

            @if(auth()->user()?->isSuperAdmin())
                <div class="w-44">
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Ownership Scope</label>
                    <select name="ownership" class="cafe-input w-full text-xs">
                        <option value="university_owned" @selected(! $showVendorScope)>University Owned</option>
                        <option value="vendor_operated" @selected($showVendorScope)>Vendor Operated</option>
                    </select>
                </div>

                @if($showVendorScope)
                    <div class="w-48">
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Vendor</label>
                        <select name="vendor_id" class="cafe-input w-full text-xs">
                            <option value="">All Vendors</option>
                            @foreach($vendors as $vendorOption)
                                <option value="{{ $vendorOption->id }}" @selected((int) $selectedVendorId === $vendorOption->id)>{{ $vendorOption->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            @endif

            <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Apply</button>
            <a href="{{ route('admin.purchasing.index') }}" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">Reset</a>
        </form>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-8">
            <x-table-card title="Suppliers Directory" :subtitle="$suppliers->total() . ' registered suppliers'" :badge="$showVendorScope ? 'Vendor Scope' : 'University Scope'" accent="indigo">
                @if($suppliers->isEmpty())
                    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No suppliers registered yet for this scope.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                    <th class="px-4 py-3 font-semibold">Code &amp; Supplier</th>
                                    <th class="px-4 py-3 font-semibold">Contact</th>
                                    <th class="px-4 py-3 font-semibold text-right">Terms</th>
                                    <th class="px-4 py-3 font-semibold text-right">POs / Inv.</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($suppliers as $supplier)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $supplier->supplier_code }}</span>
                                            <span class="block font-semibold" style="color: var(--color-text)">{{ $supplier->name }}</span>
                                            @if($supplier->vendor)
                                                <span class="text-[11px]" style="color: var(--color-muted)">{{ $supplier->vendor->name }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <span style="color: var(--color-text)">{{ $supplier->contact_name ?? '—' }}</span>
                                            <span class="block text-[11px]" style="color: var(--color-muted)">{{ $supplier->phone ?? $supplier->email ?? '' }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">Net {{ $supplier->payment_terms_days }}d</td>
                                        <td class="px-4 py-3 text-right font-mono">{{ $supplier->purchase_orders_count }} / {{ $supplier->invoices_count }}</td>
                                        <td class="px-4 py-3">
                                            <span class="{{ $supplier->status->badgeClass() }}">{{ $supplier->status->label() }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('admin.purchasing.suppliers.edit', $supplier) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Edit</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($suppliers->hasPages())
                        <div class="p-4 border-t border-black/10 dark:border-white/10">{{ $suppliers->links() }}</div>
                    @endif
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-4 space-y-5">
            <x-table-card title="University Station Purchasing" subtitle="Manage PRs, POs, GRNs, &amp; AP invoices" :badge="$universityCounters->count() . ' counters'" accent="emerald">
                @if($universityCounters->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No university counters available.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($universityCounters as $uCounter)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold truncate" style="color: var(--color-text)">{{ $uCounter->name }}</span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('counter.purchasing.index', $uCounter) }}" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Purchasing</a>
                                    <a href="{{ route('counter.purchasing.invoices.index', $uCounter) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">AP</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            @if($pendingRequests->isNotEmpty())
                <x-table-card title="Submitted Requests" subtitle="Awaiting manager decision" :badge="$pendingRequests->count() . ' queued'" accent="amber">
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($pendingRequests as $pr)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $pr->request_code }}</span>
                                    <p class="font-semibold truncate" style="color: var(--color-text)">{{ $pr->counter?->name }}</p>
                                    <p class="text-[11px]" style="color: var(--color-muted)">{{ $pr->requester?->name }} &middot; Est. {{ $pr->formatted_estimated_total }}</p>
                                </div>
                                <a href="{{ route('counter.purchasing.index', $pr->counter) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold shrink-0">Review</a>
                            </div>
                        @endforeach
                    </div>
                </x-table-card>
            @endif
        </div>
    </div>
</x-admin.layouts.app>
