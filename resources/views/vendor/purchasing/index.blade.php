@use('App\Support\Money')
<x-vendor.layouts.app :vendor="$vendor" :title="$vendor->name . ' Purchasing'">
    <x-admin.page-header
        eyebrow="VENDOR PROCUREMENT & SUPPLIERS"
        :title="$vendor->name . ' Purchasing'"
        description="Manage tenant-isolated supplier directory, purchase orders, and station payables."
        tone="cyan"
        :scope="$vendor->name"
    >
        <x-slot:actions>
            <a href="{{ route('vendor.dashboard', $vendor) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Overview</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Suppliers</span><span class="kpi-caption">Private vendor directory</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['suppliers']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Isolated</span><span>{{ $vendor->name }}</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Pending Requests</span><span class="kpi-caption">Awaiting approval</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['pending_requests']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Queue</span><span>Accessible stations</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Open POs</span><span class="kpi-caption">Active orders</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['open_pos']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">In progress</span><span>Awaiting receipt</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Unpaid AP</span><span class="kpi-caption">Vendor payables</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['unpaid_ap_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Balance</span><span>Open invoices</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 space-y-5">
            @if($canManageSuppliers)
                <form method="POST" action="{{ route('vendor.purchasing.suppliers.store', $vendor) }}" class="cafe-card p-5 space-y-3">
                    @csrf
                    <h2 class="text-sm font-bold" style="color: var(--color-text)">Add Vendor Supplier</h2>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Supplier Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Mekong Beans Distributor" class="cafe-input w-full text-xs">
                            @error('name') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Code (optional)</label>
                            <input type="text" name="supplier_code" value="{{ old('supplier_code') }}" placeholder="Auto" class="cafe-input w-full text-xs uppercase font-mono">
                            @error('supplier_code') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Contact</label>
                            <input type="text" name="contact_name" value="{{ old('contact_name') }}" class="cafe-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" class="cafe-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Terms (Days)</label>
                            <input type="number" name="payment_terms_days" value="{{ old('payment_terms_days', 30) }}" min="0" class="cafe-input w-full text-xs">
                        </div>
                        <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full">Register</button>
                    </div>
                </form>
            @endif

            <x-table-card title="Vendor Suppliers" :subtitle="$suppliers->total() . ' profiles'" :badge="$vendor->name" accent="indigo">
                @if($suppliers->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No suppliers registered yet.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                    <th class="px-4 py-2.5 font-semibold">Supplier</th>
                                    <th class="px-4 py-2.5 font-semibold text-right">Terms</th>
                                    <th class="px-4 py-2.5 font-semibold">Status</th>
                                    @if($canManageSuppliers)
                                        <th class="px-4 py-2.5 font-semibold text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($suppliers as $supplier)
                                    <tr>
                                        <td class="px-4 py-2.5">
                                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $supplier->supplier_code }}</span>
                                            <span class="font-semibold ml-1" style="color: var(--color-text)">{{ $supplier->name }}</span>
                                            <span class="block text-[11px]" style="color: var(--color-muted)">{{ $supplier->contact_name ?? '' }} {{ $supplier->phone ? '· ' . $supplier->phone : '' }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right">Net {{ $supplier->payment_terms_days }}d</td>
                                        <td class="px-4 py-2.5">
                                            <span class="{{ $supplier->status->badgeClass() }}">{{ $supplier->status->label() }}</span>
                                        </td>
                                        @if($canManageSuppliers)
                                            <td class="px-4 py-2.5 text-right">
                                                <a href="{{ route('vendor.purchasing.suppliers.edit', [$vendor, $supplier]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Edit</a>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5 space-y-5">
            <x-table-card title="Station Purchasing &amp; AP" subtitle="Open station PRs, POs, receipts, &amp; invoices" :badge="$vendorCounters->count() . ' stations'" accent="emerald">
                @if($vendorCounters->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No counters assigned.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($vendorCounters as $vCounter)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold truncate" style="color: var(--color-text)">{{ $vCounter->name }}</span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('counter.purchasing.index', $vCounter) }}" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Purchasing</a>
                                    <a href="{{ route('counter.purchasing.invoices.index', $vCounter) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Invoices</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            @if($recentOrders->isNotEmpty())
                <x-table-card title="Recent Purchase Orders" subtitle="Across accessible vendor stations" :badge="$recentOrders->count() . ' recent'" accent="cyan">
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($recentOrders as $order)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <a href="{{ route('counter.purchasing.orders.show', [$order->counter, $order]) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $order->po_number }}</a>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">{{ $order->supplier?->name }} &middot; {{ $order->counter?->name }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-bold block">{{ $order->formatted_total }}</span>
                                    <span class="{{ $order->status->badgeClass() }} mt-1">{{ $order->status->label() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-table-card>
            @endif
        </div>
    </div>
</x-vendor.layouts.app>
