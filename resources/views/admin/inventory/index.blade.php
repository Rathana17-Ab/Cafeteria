@use('App\Support\Money')
<x-admin.layouts.app :title="__('Inventory Management')">
    <x-admin.page-header
        eyebrow="UNIVERSITY STOCK & CATALOGUE"
        :title="$showVendorScope ? 'Vendor Ingredient Registry (Admin Audit)' : 'University Inventory Catalog'"
        description="Track ingredient SKUs, unit costs, and reorder levels with strict ownership isolation."
        tone="cyan"
        :scope="$showVendorScope ? 'Vendor Audit Scope' : 'University Stock'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.inventory.ingredients.create') }}" class="btn btn-glow-primary text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>New Ingredient</span>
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

    <!-- KPI Strip -->
    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">University SKUs</span><span class="kpi-caption">Master ingredient catalog</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['ingredients']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">{{ $summary['active_ingredients'] }} active</span><span>University owned</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">University Counters</span><span class="kpi-caption">Directly managed stations</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['university_counters']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Stations</span><span>Stock &amp; recipe enabled</span></div>
        </div>
        <div class="kpi-card {{ $summary['low_stock_count'] > 0 ? 'kpi-card-amber' : 'kpi-card-cyan' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Low Stock Alerts</span><span class="kpi-caption">At or below reorder point</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['low_stock_count']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip {{ $summary['low_stock_count'] > 0 ? 'kpi-chip-amber' : 'kpi-chip-cyan' }}">Threshold</span><span>University counters</span></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="cafe-card p-4 mb-5">
        <form method="GET" action="{{ route('admin.inventory.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Search SKU / Name / Category</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. MILK-1L or Arabica" class="cafe-input w-full text-xs">
            </div>

            <div class="w-44">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Category</label>
                <select name="category" class="cafe-input w-full text-xs">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ ucfirst($category) }}</option>
                    @endforeach
                </select>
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

            <label class="inline-flex items-center gap-2 text-xs font-semibold px-2 py-2 cursor-pointer" style="color: var(--color-text)">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock')) class="rounded border-gray-300 text-indigo-600">
                <span>Low Stock Only</span>
            </label>

            <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Apply</button>
            <a href="{{ route('admin.inventory.index') }}" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">Reset</a>
        </form>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-8">
            <x-table-card title="Ingredient Catalogue" :subtitle="$ingredients->total() . ' registered ingredients'" :badge="$showVendorScope ? 'Vendor Scope' : 'University Scope'" accent="indigo">
                @if($ingredients->isEmpty())
                    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No ingredients matched your filter criteria.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase tracking-wider" style="color: var(--color-muted)">
                                    <th class="px-4 py-3 font-semibold">SKU &amp; Ingredient</th>
                                    <th class="px-4 py-3 font-semibold">Unit</th>
                                    <th class="px-4 py-3 font-semibold text-right">Std. Cost</th>
                                    <th class="px-4 py-3 font-semibold text-right">On Hand (All Stations)</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($ingredients as $ingredient)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $ingredient->sku }}</div>
                                            <div class="font-semibold" style="color: var(--color-text)">{{ $ingredient->name }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">
                                                {{ $ingredient->category ? ucfirst($ingredient->category) : 'Uncategorized' }}
                                                @if($ingredient->vendor)
                                                    &middot; {{ $ingredient->vendor->name }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 font-mono">{{ $ingredient->base_unit->shortLabel() }}</td>
                                        <td class="px-4 py-3 text-right font-semibold">{{ Money::format((int) round((float) $ingredient->standard_unit_cost)) }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <span class="font-bold">{{ number_format((float) ($ingredient->total_on_hand ?? 0), 2) }}</span>
                                            <span class="text-[11px]" style="color: var(--color-muted)">{{ $ingredient->base_unit->shortLabel() }}</span>
                                            @if((int) ($ingredient->low_stock_stations ?? 0) > 0)
                                                <span class="block text-[10.5px] font-semibold text-amber-600 dark:text-amber-300">
                                                    {{ $ingredient->low_stock_stations }} low station(s)
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="status-badge {{ $ingredient->is_active ? 'status-tone-emerald' : 'status-tone-neutral' }}">
                                                {{ $ingredient->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('admin.inventory.ingredients.edit', $ingredient) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Edit</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($ingredients->hasPages())
                        <div class="p-4 border-t border-black/10 dark:border-white/10">
                            {{ $ingredients->links() }}
                        </div>
                    @endif
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-4 space-y-5">
            <x-table-card title="University Station Stock" subtitle="Open counter stock &amp; recipes directly" :badge="$universityCounters->count() . ' counters'" accent="emerald">
                @if($universityCounters->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No university-owned counters configured.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($universityCounters as $uCounter)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold truncate" style="color: var(--color-text)">{{ $uCounter->name }}</p>
                                    <p class="text-[11px] capitalize" style="color: var(--color-muted)">{{ $uCounter->status }}</p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('counter.inventory.index', $uCounter) }}" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Stock</a>
                                    <a href="{{ route('counter.recipes.index', $uCounter) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Recipes</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            <x-table-card title="Low-Stock Alerts" subtitle="Stations at or below reorder threshold" :badge="$lowStockAlerts->count() . ' flagged'" accent="amber">
                @if($lowStockAlerts->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">All stocked stations are above reorder levels.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($lowStockAlerts as $alertItem)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold truncate" style="color: var(--color-text)">{{ $alertItem->ingredient?->name }}</p>
                                    <p class="text-[11px]" style="color: var(--color-muted)">{{ $alertItem->counter?->name }} &middot; Reorder &le; {{ number_format((float) $alertItem->reorder_level, 2) }} {{ $alertItem->ingredient?->base_unit->shortLabel() }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 shrink-0">
                                    {{ number_format((float) $alertItem->quantity_on_hand, 2) }} {{ $alertItem->ingredient?->base_unit->shortLabel() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-admin.layouts.app>
