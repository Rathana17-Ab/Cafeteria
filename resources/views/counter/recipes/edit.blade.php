@use('App\Support\Money')
<x-counter.layouts.app :title="'Recipe: ' . $menuItem->name" :counter="$counter">
    <div class="max-w-4xl mx-auto">
        <x-admin.page-header
            eyebrow="DISH BILL OF MATERIALS"
            :title="$menuItem->name . ' Recipe'"
            description="Configure ingredient quantities, yield servings, and automated stock deduction rules."
            tone="cyan"
        >
            <x-slot:meta>
                <span>Menu Price: {{ Money::format((int) $menuItem->price) }}</span>
                @if($recipe)
                    <span aria-hidden="true">&middot;</span>
                    <span>Est. Unit COGS: {{ Money::format($recipe->estimatedUnitCostCents()) }}</span>
                    @if($maxProducibleServings !== null)
                        <span aria-hidden="true">&middot;</span>
                        <span>Max Producible Now: <strong>{{ $maxProducibleServings }} servings</strong></span>
                    @endif
                @endif
            </x-slot:meta>
            <x-slot:actions>
                <a href="{{ route('counter.recipes.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Recipes</a>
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

        @php
            $existingRows = old('ingredients') ?? ($recipe?->ingredients->map(fn ($line) => [
                'ingredient_id' => $line->ingredient_id,
                'quantity_required' => $line->quantity_required,
                'notes' => $line->notes,
            ])->all() ?? [['ingredient_id' => '', 'quantity_required' => '', 'notes' => '']]);
        @endphp

        <form method="POST" action="{{ route('counter.recipes.upsert', [$counter, $menuItem]) }}" class="cafe-card p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid sm:grid-cols-3 gap-4 items-center">
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color: var(--color-text)">Batch Yield Quantity *</label>
                    <input type="number" name="yield_quantity" value="{{ old('yield_quantity', $recipe?->yield_quantity ?? 1) }}" min="0.001" step="0.001" required @disabled(! $canManageRecipes) class="cafe-input w-full text-xs">
                    <p class="text-[11px] mt-1" style="color: var(--color-muted)">Servings produced by this ingredient list</p>
                </div>
                <div class="sm:col-span-2 flex flex-wrap gap-4 pt-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer" style="color: var(--color-text)">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $recipe?->is_active ?? true)) @disabled(! $canManageRecipes) class="rounded border-gray-300 text-indigo-600">
                        <span>Active Deduction</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer" style="color: var(--color-text)">
                        <input type="checkbox" name="enforce_stock" value="1" @checked(old('enforce_stock', $recipe?->enforce_stock ?? false)) @disabled(! $canManageRecipes) class="rounded border-gray-300 text-indigo-600">
                        <span>Block Order if Insufficient Stock</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer" style="color: var(--color-text)">
                        <input type="checkbox" name="auto_disable_menu_item" value="1" @checked(old('auto_disable_menu_item', $recipe?->auto_disable_menu_item ?? false)) @disabled(! $canManageRecipes) class="rounded border-gray-300 text-indigo-600">
                        <span>Auto Sold-Out on Depletion</span>
                    </label>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider" style="color: var(--color-muted)">Recipe Ingredients</h3>
                    @if($canManageRecipes)
                        <button type="button" id="add-recipe-row" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">+ Add Ingredient Row</button>
                    @endif
                </div>

                <div id="recipe-rows" class="space-y-2.5">
                    @foreach($existingRows as $idx => $row)
                        <div class="recipe-row grid sm:grid-cols-12 gap-2 items-center">
                            <div class="sm:col-span-6">
                                <select name="ingredients[{{ $idx }}][ingredient_id]" required @disabled(! $canManageRecipes) class="cafe-input w-full text-xs">
                                    <option value="">-- Select Ingredient --</option>
                                    @foreach($ownerIngredients as $ing)
                                        <option value="{{ $ing->id }}" @selected((int) ($row['ingredient_id'] ?? 0) === $ing->id)>
                                            {{ $ing->sku }} &middot; {{ $ing->name }} ({{ $ing->base_unit->shortLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <input type="number" name="ingredients[{{ $idx }}][quantity_required]" value="{{ $row['quantity_required'] ?? '' }}" min="0.001" step="0.001" required @disabled(! $canManageRecipes) placeholder="Qty" class="cafe-input w-full text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="text" name="ingredients[{{ $idx }}][notes]" value="{{ $row['notes'] ?? '' }}" @disabled(! $canManageRecipes) placeholder="Note" class="cafe-input w-full text-xs">
                            </div>
                            <div class="sm:col-span-1 text-right">
                                @if($canManageRecipes)
                                    <button type="button" onclick="this.closest('.recipe-row').remove()" class="text-xs font-semibold text-rose-600 hover:underline px-2 py-1">&times;</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('ingredients') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1" style="color: var(--color-text)">Prep Notes</label>
                <textarea name="notes" rows="2" @disabled(! $canManageRecipes) class="cafe-input w-full text-xs">{{ old('notes', $recipe?->notes) }}</textarea>
            </div>

            @if($canManageRecipes)
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Recipe</button>
                </div>
            @endif
        </form>

        @if($recipe && $canManageRecipes)
            <form method="POST" action="{{ route('counter.recipes.destroy', [$counter, $menuItem]) }}" class="mt-4 flex justify-end">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">Remove Recipe</button>
            </form>
        @endif
    </div>

    @if($canManageRecipes)
        <script>
            document.getElementById('add-recipe-row')?.addEventListener('click', () => {
                const container = document.getElementById('recipe-rows');
                const index = container.querySelectorAll('.recipe-row').length;
                const template = container.querySelector('.recipe-row');
                if (!template) return;
                const clone = template.cloneNode(true);
                clone.querySelectorAll('select, input').forEach((el) => {
                    el.name = el.name.replace(/ingredients\[\d+\]/, `ingredients[${index}]`);
                    if (el.tagName === 'SELECT') el.selectedIndex = 0;
                    else el.value = '';
                });
                container.appendChild(clone);
            });
        </script>
    @endif
</x-counter.layouts.app>
