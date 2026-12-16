@use('App\Support\Money')
<x-counter.layouts.app :title="__('Dish Recipes & BOM')" :counter="$counter">
    <x-admin.page-header
        eyebrow="BILL OF MATERIALS & STOCK DEDUCTION"
        :title="$counter->name . ' Dish Recipes'"
        description="Link dishes to base ingredients for automated order deductions and COGS tracking."
        tone="cyan"
        scope="Recipe BOM"
    >
        <x-slot:actions>
            <a href="{{ route('counter.inventory.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Station Stock Ledger</a>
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
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Menu Dishes</span><span class="kpi-caption">Station offerings</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($recipeStats['dishes']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Menu</span><span>Total dishes</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Active Recipes</span><span class="kpi-caption">Deduct ingredients on order</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($recipeStats['with_recipe']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">BOM</span><span>Configured recipes</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Strict Stock Gate</span><span class="kpi-caption">Blocks overselling</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($recipeStats['stock_enforced']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Enforced</span><span>Auto-protects stock</span></div>
        </div>
    </div>

    <x-table-card title="Menu Item Bill of Materials" :subtitle="$menuItems->total() . ' dishes'" :badge="$counter->name" accent="emerald">
        @if($menuItems->isEmpty())
            <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No menu items exist at this counter yet.</div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold">Dish</th>
                            <th class="px-4 py-3 font-semibold text-right">Menu Price</th>
                            <th class="px-4 py-3 font-semibold">Ingredients</th>
                            <th class="px-4 py-3 font-semibold text-right">Est. Unit COGS</th>
                            <th class="px-4 py-3 font-semibold">Rules</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($menuItems as $dish)
                            @php $recipe = $dish->recipe; @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-bold" style="color: var(--color-text)">{{ $dish->name }}</span>
                                    <span class="block text-[11px]" style="color: var(--color-muted)">{{ $dish->category?->name ?? 'Uncategorized' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">{{ Money::format((int) $dish->price) }}</td>
                                <td class="px-4 py-3">
                                    @if($recipe)
                                        <span class="font-semibold" style="color: var(--color-text)">{{ $recipe->ingredients->count() }} ingredients</span>
                                        <span class="block text-[11px] truncate max-w-xs" style="color: var(--color-muted)">
                                            {{ $recipe->ingredients->map(fn ($line) => ($line->ingredient?->name ?? 'Item') . ' (' . number_format((float) $line->quantity_required, 2) . ' ' . ($line->ingredient?->base_unit->shortLabel() ?? '') . ')')->implode(', ') }}
                                        </span>
                                    @else
                                        <span style="color: var(--color-muted)">No recipe linked</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    {{ $recipe ? Money::format($recipe->estimatedUnitCostCents()) : '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($recipe && $recipe->is_active)
                                        <span class="status-badge status-tone-emerald">Active</span>
                                        @if($recipe->enforce_stock)
                                            <span class="status-badge status-tone-indigo ml-1">Enforced</span>
                                        @endif
                                    @elseif($recipe)
                                        <span class="status-badge status-tone-neutral">Paused</span>
                                    @else
                                        <span class="status-badge status-tone-neutral">Manual</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('counter.recipes.edit', [$counter, $dish]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">
                                        {{ $canManageRecipes ? ($recipe ? 'Edit Recipe' : 'Add Recipe') : 'View Recipe' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($menuItems->hasPages())
                <div class="p-4 border-t border-black/10 dark:border-white/10">
                    {{ $menuItems->links() }}
                </div>
            @endif
        @endif
    </x-table-card>
</x-counter.layouts.app>
