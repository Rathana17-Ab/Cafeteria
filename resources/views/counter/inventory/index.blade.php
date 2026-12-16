@use('App\Support\Money')
<x-counter.layouts.app :title="__('Station Inventory')" :counter="$counter">
    <x-admin.page-header
        :eyebrow="($counter->isVendorOperated() ? ($counter->vendor?->name ?? 'Vendor Counter') : 'University Counter') . ' · Stock Ledger'"
        :title="$counter->name . ' Inventory'"
        description="Manage on-hand balances, receiving, wastage write-offs, transfers, and weighted-average cost."
        :tone="$summary['low_stock_count'] > 0 ? 'amber' : 'cyan'"
        :scope="$counter->name"
    >
        <x-slot:actions>
            <a href="{{ route('counter.inventory.counts.index', $counter) }}" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold">Physical Counts</a>
            <a href="{{ route('counter.recipes.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Dish Recipes</a>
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
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Tracked SKUs</span><span class="kpi-caption">Ingredients stocked here</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['tracked_items']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Catalogue</span><span>{{ $ownerIngredients->count() }} owner SKUs available</span></div>
        </div>
        <div class="kpi-card {{ $summary['low_stock_count'] > 0 ? 'kpi-card-amber' : 'kpi-card-emerald' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Low-Stock Alerts</span><span class="kpi-caption">At or below reorder level</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['low_stock_count']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip {{ $summary['low_stock_count'] > 0 ? 'kpi-chip-amber' : 'kpi-chip-emerald' }}">Threshold</span><span>Monitor before prep</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Stock Valuation</span><span class="kpi-caption">Weighted average cost</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['stock_value_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">COGS Basis</span><span>Current on-hand value</span></div>
        </div>
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Open Count Sheets</span><span class="kpi-caption">Awaiting approval</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['open_counts']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Reconciliation</span><span>Physical verification</span></div>
        </div>
    </div>

    <!-- Action Cards Row (strictly permission-gated) -->
    @if($canReceive || $canRecordLoss || $canTransfer)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
            @if($canReceive)
                <form method="POST" action="{{ route('counter.inventory.receive', $counter) }}" class="cafe-card p-5 space-y-3">
                    @csrf
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">Receive Stock</h3>
                        <p class="text-[11px]" style="color: var(--color-muted)">Updates on-hand quantity &amp; weighted-average cost</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Ingredient *</label>
                        <select name="ingredient_id" required class="cafe-input w-full text-xs">
                            <option value="">-- Select Ingredient --</option>
                            @foreach($ownerIngredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->sku }} &middot; {{ $ing->name }} ({{ $ing->base_unit->shortLabel() }})</option>
                            @endforeach
                        </select>
                        @error('ingredient_id') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Quantity *</label>
                            <input type="number" name="quantity" min="0.001" step="0.001" required placeholder="e.g. 500" class="cafe-input w-full text-xs">
                            @error('quantity') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Unit Cost (cents)</label>
                            <input type="number" name="unit_cost" min="0" step="1" placeholder="Default std." class="cafe-input w-full text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reference</label>
                            <input type="text" name="reference" placeholder="Delivery note" class="cafe-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reason</label>
                            <input type="text" name="reason" placeholder="Stock delivery" class="cafe-input w-full text-xs">
                        </div>
                    </div>
                    <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full">Post Receipt</button>
                </form>
            @endif

            @if($canRecordLoss)
                <form method="POST" action="{{ route('counter.inventory.adjust', $counter) }}" class="cafe-card p-5 space-y-3">
                    @csrf
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">
                            {{ $canAdjust ? 'Adjustments & Wastage' : 'Report Wastage / Spoilage' }}
                        </h3>
                        <p class="text-[11px]" style="color: var(--color-muted)">Requires an audit reason for every write-off or adjustment</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Movement Type *</label>
                            <select name="type" required class="cafe-input w-full text-xs">
                                @foreach($adjustmentTypes as $movementType)
                                    <option value="{{ $movementType->value }}">{{ $movementType->label() }}</option>
                                @endforeach
                            </select>
                            @error('type') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Quantity *</label>
                            <input type="number" name="quantity" min="0.001" step="0.001" required placeholder="e.g. 25" class="cafe-input w-full text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Ingredient *</label>
                        <select name="ingredient_id" required class="cafe-input w-full text-xs">
                            <option value="">-- Select Ingredient --</option>
                            @foreach($ownerIngredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->sku }} &middot; {{ $ing->name }} ({{ $ing->base_unit->shortLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reason *</label>
                        <input type="text" name="reason" required placeholder="e.g. Spoiled, damaged packaging, recount" class="cafe-input w-full text-xs">
                        @error('reason') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold w-full border border-amber-500/35 text-amber-700 dark:text-amber-300">
                        Record Movement
                    </button>
                </form>
            @endif

            @if($canTransfer)
                <form method="POST" action="{{ route('counter.inventory.transfer', $counter) }}" class="cafe-card p-5 space-y-3">
                    @csrf
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">Same-Owner Stock Transfer</h3>
                        <p class="text-[11px]" style="color: var(--color-muted)">Move stock to another counter sharing ownership</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Destination Counter *</label>
                        <select name="to_counter_id" required class="cafe-input w-full text-xs">
                            <option value="">-- Select Destination --</option>
                            @foreach($transferTargets as $target)
                                <option value="{{ $target->id }}">{{ $target->name }}</option>
                            @endforeach
                        </select>
                        @error('to_counter_id') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Ingredient *</label>
                            <select name="ingredient_id" required class="cafe-input w-full text-xs">
                                <option value="">-- Ingredient --</option>
                                @foreach($ownerIngredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->sku }} &middot; {{ $ing->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Quantity *</label>
                            <input type="number" name="quantity" min="0.001" step="0.001" required placeholder="e.g. 100" class="cafe-input w-full text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Transfer Reason *</label>
                        <input type="text" name="reason" required placeholder="e.g. Morning prep rebalance" class="cafe-input w-full text-xs">
                    </div>
                    <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full">Execute Transfer</button>
                </form>
            @endif
        </div>
    @endif

    <!-- Search Stock Table -->
    <div class="cafe-card p-4 mb-5">
        <form method="GET" action="{{ route('counter.inventory.index', $counter) }}" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Filter balances by SKU, name, or category..." class="cafe-input flex-1 min-w-[220px] text-xs">
            <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer" style="color: var(--color-text)">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock')) class="rounded border-gray-300 text-indigo-600">
                <span>Low Stock Only</span>
            </label>
            <button type="submit" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold">Filter</button>
            <a href="{{ route('counter.inventory.index', $counter) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Reset</a>
        </form>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7">
            <x-table-card title="On-Hand Stock Balances" :subtitle="$inventoryItems->total() . ' tracked items at ' . $counter->name" :badge="$summary['low_stock_count'] . ' low'" accent="indigo">
                @if($inventoryItems->isEmpty())
                    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No stock balances recorded at this counter yet.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                    <th class="px-4 py-3 font-semibold">Ingredient</th>
                                    <th class="px-4 py-3 font-semibold text-right">On Hand</th>
                                    <th class="px-4 py-3 font-semibold text-right">Reorder</th>
                                    <th class="px-4 py-3 font-semibold text-right">Avg Cost</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($inventoryItems as $item)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $item->ingredient?->sku }}</span>
                                            <span class="block font-semibold" style="color: var(--color-text)">{{ $item->ingredient?->name }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold">
                                            {{ number_format((float) $item->quantity_on_hand, 3) }} {{ $item->ingredient?->base_unit->shortLabel() }}
                                        </td>
                                        <td class="px-4 py-3 text-right" style="color: var(--color-muted)">
                                            {{ number_format((float) $item->reorder_level, 2) }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold">
                                            {{ Money::format((int) round((float) $item->average_unit_cost)) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="status-badge {{ $item->is_low_stock ? 'status-tone-amber status-badge--live' : 'status-tone-emerald' }}">
                                                {{ $item->is_low_stock ? 'Low Stock' : 'Healthy' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($inventoryItems->hasPages())
                        <div class="p-4 border-t border-black/10 dark:border-white/10">
                            {{ $inventoryItems->links() }}
                        </div>
                    @endif
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5 space-y-5">
            <x-table-card title="Recent Stock Movements" subtitle="Immutable audit ledger" :badge="$recentMovements->count() . ' latest'" accent="emerald">
                @if($recentMovements->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No stock movements logged yet.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($recentMovements as $movement)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold truncate" style="color: var(--color-text)">
                                        {{ $movement->ingredient?->name }} &middot; <span class="font-normal">{{ $movement->type->label() }}</span>
                                    </p>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">
                                        {{ $movement->reason }} &middot; {{ $movement->recorder?->name ?? 'System' }}
                                    </p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-mono font-bold {{ (float) $movement->quantity_delta >= 0 ? 'text-emerald-600 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-300' }}">
                                        {{ (float) $movement->quantity_delta >= 0 ? '+' : '' }}{{ number_format((float) $movement->quantity_delta, 2) }} {{ $movement->ingredient?->base_unit->shortLabel() }}
                                    </span>
                                    <span class="block text-[10.5px]" style="color: var(--color-muted)">Bal: {{ number_format((float) $movement->quantity_after, 2) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            @if($recentTransfers->isNotEmpty())
                <x-table-card title="Recent Transfers" subtitle="Same-owner counter movements" :badge="$recentTransfers->count() . ' transfers'" accent="cyan">
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($recentTransfers as $transfer)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $transfer->transfer_code }}</span>
                                    <p class="font-semibold truncate" style="color: var(--color-text)">{{ $transfer->ingredient?->name }}</p>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">{{ $transfer->fromCounter?->name }} &rarr; {{ $transfer->toCounter?->name }}</p>
                                </div>
                                <span class="font-mono font-bold shrink-0">
                                    {{ number_format((float) $transfer->quantity, 2) }} {{ $transfer->ingredient?->base_unit->shortLabel() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </x-table-card>
            @endif
        </div>
    </div>
</x-counter.layouts.app>
