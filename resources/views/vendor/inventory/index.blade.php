@use('App\Support\Money')
<x-vendor.layouts.app :vendor="$vendor" :title="$vendor->name . ' Inventory'">
    <x-admin.page-header
        eyebrow="VENDOR-ISOLATED STOCK & INGREDIENTS"
        :title="$vendor->name . ' Inventory'"
        description="Manage private ingredient SKUs and open accessible station stock ledgers."
        tone="cyan"
        :scope="$vendor->name"
    >
        <x-slot:actions>
            <a href="{{ route('vendor.dashboard', $vendor) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Overview</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Vendor SKUs</span><span class="kpi-caption">Private ingredient catalog</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['ingredients']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Isolated</span><span>{{ $vendor->name }} only</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Accessible Counters</span><span class="kpi-caption">Stock &amp; recipe stations</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['accessible_counters']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Stations</span><span>Role-scoped</span></div>
        </div>
        <div class="kpi-card {{ $summary['low_stock_count'] > 0 ? 'kpi-card-amber' : 'kpi-card-cyan' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Low Stock Alerts</span><span class="kpi-caption">Needs replenishment</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['low_stock_count']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip {{ $summary['low_stock_count'] > 0 ? 'kpi-chip-amber' : 'kpi-chip-cyan' }}">Today</span><span>{{ $summary['movements_today'] }} movements</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 space-y-5">
            @if($canManageCatalog)
                <form method="POST" action="{{ route('vendor.inventory.ingredients.store', $vendor) }}" class="cafe-card p-5 space-y-3">
                    @csrf
                    <h2 class="text-sm font-bold" style="color: var(--color-text)">Add Vendor Ingredient</h2>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">SKU *</label>
                            <input type="text" name="sku" value="{{ old('sku') }}" required placeholder="e.g. OAT-MILK" class="cafe-input w-full text-xs uppercase font-mono">
                            @error('sku') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Barista Oat Milk" class="cafe-input w-full text-xs">
                            @error('name') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Unit *</label>
                            <select name="base_unit" class="cafe-input w-full text-xs">
                                @foreach($units as $unit)
                                    <option value="{{ $unit->value }}" @selected(old('base_unit', 'g') === $unit->value)>{{ $unit->shortLabel() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Std. Cost (cents) *</label>
                            <input type="number" name="standard_unit_cost" value="{{ old('standard_unit_cost', 0) }}" min="0" step="1" required class="cafe-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Default Reorder *</label>
                            <input type="number" name="default_reorder_level" value="{{ old('default_reorder_level', 0) }}" min="0" step="0.001" required class="cafe-input w-full text-xs">
                        </div>
                        <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full">Add SKU</button>
                    </div>
                </form>
            @endif

            <x-table-card title="Vendor Ingredient Catalog" :subtitle="$ingredients->total() . ' SKUs'" :badge="$vendor->name" accent="indigo">
                @if($ingredients->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No vendor ingredients registered yet.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                    <th class="px-4 py-2.5 font-semibold">SKU &amp; Item</th>
                                    <th class="px-4 py-2.5 font-semibold text-right">Std. Cost</th>
                                    <th class="px-4 py-2.5 font-semibold text-right">On Hand</th>
                                    @if($canManageCatalog)
                                        <th class="px-4 py-2.5 font-semibold text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($ingredients as $ingredient)
                                    <tr>
                                        <td class="px-4 py-2.5">
                                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $ingredient->sku }}</span>
                                            <span class="font-semibold ml-1.5" style="color: var(--color-text)">{{ $ingredient->name }}</span>
                                            <span class="block text-[11px]" style="color: var(--color-muted)">Unit: {{ $ingredient->base_unit->shortLabel() }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-semibold">{{ Money::format((int) round((float) $ingredient->standard_unit_cost)) }}</td>
                                        <td class="px-4 py-2.5 text-right">
                                            <span class="font-bold">{{ number_format((float) ($ingredient->total_on_hand ?? 0), 2) }}</span>
                                            <span class="text-[11px]" style="color: var(--color-muted)">{{ $ingredient->base_unit->shortLabel() }}</span>
                                        </td>
                                        @if($canManageCatalog)
                                            <td class="px-4 py-2.5 text-right">
                                                <a href="{{ route('vendor.inventory.ingredients.edit', [$vendor, $ingredient]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Edit</a>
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
            <x-table-card title="Station Inventory &amp; Recipes" subtitle="Open counter stock ledgers" :badge="$vendorCounters->count() . ' stations'" accent="emerald">
                @if($vendorCounters->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No counters assigned.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($vendorCounters as $vCounter)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold truncate" style="color: var(--color-text)">{{ $vCounter->name }}</span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('counter.inventory.index', $vCounter) }}" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Stock</a>
                                    <a href="{{ route('counter.recipes.index', $vCounter) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Recipes</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            <x-table-card title="Low-Stock Alerts" subtitle="Stations below reorder level" :badge="$lowStockItems->count() . ' flagged'" accent="amber">
                @if($lowStockItems->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">All accessible stations are healthy.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($lowStockItems as $alert)
                            <div class="px-4 py-2.5 flex items-center justify-between text-xs">
                                <div>
                                    <p class="font-bold" style="color: var(--color-text)">{{ $alert->ingredient?->name }}</p>
                                    <p class="text-[11px]" style="color: var(--color-muted)">{{ $alert->counter?->name }}</p>
                                </div>
                                <span class="status-badge status-tone-amber tabular-nums">
                                    {{ number_format((float) $alert->quantity_on_hand, 2) }} {{ $alert->ingredient?->base_unit->shortLabel() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-vendor.layouts.app>
