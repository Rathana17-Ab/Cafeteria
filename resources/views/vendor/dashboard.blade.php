@php
    use App\Support\Money;
@endphp

<x-vendor.layouts.app :vendor="$vendor" :title="$vendor->name . ' Dashboard'">
    <x-admin.page-header
        :eyebrow="$vendorRole ? $vendorRole->label() . ' Workspace' : 'Vendor Administration'"
        :title="$vendor->name"
        :description="'Tenant-isolated operations for counters operated by ' . $vendor->name . '.'"
        tone="cyan"
        scope="Vendor Portal"
    >
        <x-slot:actions>
            <a href="{{ route('vendor.inventory.index', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Inventory Catalog</a>
            <a href="{{ route('vendor.purchasing.index', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Suppliers &amp; Purchasing</a>
            @can('viewFinancials', $vendor)
                <a href="{{ route('vendor.finance.index', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Finance &amp; Settlements</a>
                <a href="{{ route('vendor.agreements.index', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">View Agreements</a>
            @endcan
            @can('manageUsers', $vendor)
                <a href="{{ route('vendor.users.index', $vendor) }}" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold">Manage Team</a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Your Counters</span><span class="kpi-caption">Accessible stations</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ $counters->count() }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Stations</span><span>Vendor scoped</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Active Queue</span><span class="kpi-caption">Pending, prep &amp; ready</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($activeQueueCount) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Live</span><span>{{ number_format($todayOrdersCount) }} orders today</span></div>
        </div>
        @if($canViewFinancials)
            <div class="kpi-card kpi-card-emerald">
                <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Today Completed Sales</span><span class="kpi-caption">Gross vendor sales</span></div></div>
                <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($todaySalesCents) }}</div></div>
                <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Today</span><span>Before university charges</span></div>
            </div>
            <div class="kpi-card kpi-card-cyan">
                <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">30-Day Completed Sales</span><span class="kpi-caption">Vendor rolling gross</span></div></div>
                <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($monthSalesCents) }}</div></div>
                <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">{{ $teamCount }} Team</span><span>{{ $activeAgreements->count() }} active contracts</span></div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-7 flex flex-col gap-4">
            <x-table-card title="Operated Counters" subtitle="Open counter portal to manage dishes and live orders" :badge="$counters->count() . ' stations'" accent="indigo">
                @if($counters->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No counters are assigned to your account yet.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($counters as $counter)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold truncate" style="color: var(--color-text)">{{ $counter->name }}</p>
                                    <p class="text-[11px]" style="color: var(--color-muted)">
                                        {{ $counter->menu_items_count }} dishes &middot; {{ $counter->active_orders_count }} active orders &middot; Status: {{ ucfirst($counter->status) }}
                                    </p>
                                </div>
                                <a href="{{ route('counter.dashboard', $counter) }}" class="btn-cafe rounded-full px-3.5 py-1.5 text-xs font-semibold shrink-0">Open Counter</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            @if($canViewFinancials)
                <x-table-card title="Active Business Agreements" subtitle="Governing concession terms for your stalls" :badge="$activeAgreements->count() . ' active'" accent="emerald">
                    @if($activeAgreements->isEmpty())
                        <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No currently active business agreements.</div>
                    @else
                        <div class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($activeAgreements as $agreement)
                                <div class="px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <a href="{{ route('vendor.agreements.show', [$vendor, $agreement]) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $agreement->agreement_code }}</a>
                                        <span class="font-semibold ml-1" style="color: var(--color-text)">{{ $agreement->counter?->name }}</span>
                                        <p class="text-[11px] mt-0.5" style="color: var(--color-muted)">
                                            Rent: {{ $agreement->formatted_fixed_rent }} ({{ $agreement->rent_cycle->label() }}) &middot; Commission: {{ $agreement->commission_type->label() }} ({{ $agreement->commissionPercentLabel() }})
                                        </p>
                                    </div>
                                    <a href="{{ route('vendor.agreements.show', [$vendor, $agreement]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold shrink-0">View Terms</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-table-card>
            @endif
        </div>

        <div class="xl:col-span-5">
            <x-table-card title="Recent Counter Orders" subtitle="Latest orders across your assigned counters" :badge="$recentOrders->count() . ' shown'" accent="cyan">
                @if($recentOrders->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No orders yet.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($recentOrders as $order)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <p class="font-mono font-bold" style="color: var(--color-text)">{{ $order->reference_no }}</p>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">{{ $order->counter?->name }} &middot; {{ $order->user?->name ?? 'Student' }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    @if($canViewFinancials)
                                        <span class="font-bold" style="color: var(--color-text)">{{ Money::format($order->total_amount) }}</span>
                                    @endif
                                    <span class="block text-[10.5px] capitalize" style="color: var(--color-muted)">{{ $order->status->value }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-vendor.layouts.app>
