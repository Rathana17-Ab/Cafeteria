<x-admin.layouts.app :title="'Edit ' . $ingredient->sku">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="STOCK & CATALOGUE · EDIT SKU"
            :title="'Edit Ingredient · ' . $ingredient->sku"
            :description="'Update unit, standard cost, and reorder threshold (' . ($ingredient->isVendorOwned() ? ($ingredient->vendor?->name ?? 'Vendor') : 'University Owned') . ').'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.inventory.index') }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Catalog</a>
            </x-slot:actions>
        </x-admin.page-header>

        @if(session('error'))
            <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.inventory.ingredients.update', $ingredient) }}" class="cafe-card p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Ingredient SKU *</label>
                    <input type="text" name="sku" value="{{ old('sku', $ingredient->sku) }}" required class="cafe-input w-full text-xs uppercase font-mono">
                    @error('sku') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $ingredient->name) }}" required class="cafe-input w-full text-xs">
                    @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Category</label>
                    <input type="text" name="category" value="{{ old('category', $ingredient->category) }}" class="cafe-input w-full text-xs">
                    @error('category') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Base Measurement Unit *</label>
                    <select name="base_unit" required class="cafe-input w-full text-xs">
                        @foreach($units as $unit)
                            <option value="{{ $unit->value }}" @selected(old('base_unit', $ingredient->base_unit->value) === $unit->value)>{{ $unit->label() }}</option>
                        @endforeach
                    </select>
                    @error('base_unit') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Standard Unit Cost (cents) *</label>
                    <input type="number" name="standard_unit_cost" value="{{ old('standard_unit_cost', (int) round((float) $ingredient->standard_unit_cost)) }}" min="0" step="1" required class="cafe-input w-full text-xs">
                    @error('standard_unit_cost') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Default Reorder Level *</label>
                    <input type="number" name="default_reorder_level" value="{{ old('default_reorder_level', $ingredient->default_reorder_level) }}" min="0" step="0.001" required class="cafe-input w-full text-xs">
                    @error('default_reorder_level') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Notes</label>
                <textarea name="notes" rows="2" class="cafe-input w-full text-xs">{{ old('notes', $ingredient->notes) }}</textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer" style="color: var(--color-text)">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ingredient->is_active)) class="rounded border-gray-300 text-indigo-600">
                <span>Active for counter receiving and recipes</span>
            </label>

            <div class="pt-3 flex items-center justify-end gap-2">
                <a href="{{ route('admin.inventory.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</x-admin.layouts.app>
