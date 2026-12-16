@php
    $editing = isset($menuItem);
    $inDialog = (bool) ($inDialog ?? false);
    $selectedCategory = old('category_id', $editing ? $menuItem->category_id : null);
    $selectedCounter = old('counter_id', $editing ? $menuItem->counter_id : null);
    $currentName = old('name', $editing ? $menuItem->name : '');
    $currentDescription = old('description', $editing ? $menuItem->description : '');
    $currentPrice = old('price', $editing ? (int) $menuItem->price : 500);
    $currentImageUrl = old('image_url', $editing ? $menuItem->image_url : '');
    $currentAvailable = old('is_available', $editing ? $menuItem->is_available : true);
    $categoryLabel = $editing ? ($menuItem->category?->name ?? 'Category') : 'Category';
    $counterLabel = $editing ? ($menuItem->counter?->name ?? 'Main Station') : 'Main Station';
    $formattedUsd = $editing ? $menuItem->formatted_price : \App\Support\Money::format((int) $currentPrice);
    $formattedKhr = $editing ? \App\Support\Money::formatKhr($menuItem->price) : \App\Support\Money::formatKhr((int) $currentPrice);
@endphp

@if($inDialog)
    <div class="space-y-3.5">
        <!-- Compact Horizontal Live Preview Strip -->
        <div class="admin-dialog-preview flex items-center justify-between gap-3.5">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <div id="dish-preview-fallback" class="{{ $currentImageUrl ? 'hidden' : '' }} w-11 h-11 rounded-xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <img id="dish-preview-img" src="{{ $currentImageUrl }}" alt="Dish preview" class="{{ $currentImageUrl ? '' : 'hidden' }} w-11 h-11 rounded-xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <span id="dish-preview-cat" class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-black/5 dark:bg-white/10" style="color: var(--color-muted)">{{ $categoryLabel }}</span>
                        <span class="text-[10px]" style="color: var(--color-muted)">&middot;</span>
                        <span id="dish-preview-counter" class="text-[10px] font-medium truncate" style="color: var(--color-muted)">{{ $counterLabel }}</span>
                    </div>
                    <h3 id="dish-preview-name" class="font-bold text-sm truncate mt-0.5" style="color: var(--color-text)">{{ $currentName ?: 'Dish Name' }}</h3>
                    <p id="dish-preview-desc" class="text-[11px] truncate" style="color: var(--color-muted)">{{ $currentDescription ?: 'Freshly prepared campus dish' }}</p>
                </div>
            </div>

            <div class="text-right shrink-0 flex flex-col items-end gap-1">
                <div class="flex items-baseline gap-1.5">
                    <span id="dish-preview-usd" class="font-extrabold text-sm text-cyan-700 dark:text-sky-400 tabular-nums">{{ $formattedUsd }}</span>
                    <span id="dish-preview-khr" class="text-[10px] tabular-nums" style="color: var(--color-muted)">({{ $formattedKhr }})</span>
                </div>
                <span id="dish-preview-stock" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $currentAvailable ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30' : 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/30' }}">
                    {{ $currentAvailable ? 'In Stock' : 'Sold Out' }}
                </span>
            </div>
        </div>

        <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @if($method !== 'POST')
                @method($method)
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="category_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Category *
                    </label>
                    <select id="category_id" name="category_id" required class="glass-select w-full px-3.5 py-2 text-sm" onchange="syncMenuPreview()">
                        @unless($editing)
                            <option value="">Select Category</option>
                        @endunless
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedCategory == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="counter_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Station Counter
                    </label>
                    <select id="counter_id" name="counter_id" class="glass-select w-full px-3.5 py-2 text-sm" onchange="syncMenuPreview()">
                        <option value="">Main Station</option>
                        @foreach($counters as $counter)
                            <option value="{{ $counter->id }}" @selected($selectedCounter == $counter->id)>{{ $counter->name }}</option>
                        @endforeach
                    </select>
                    @error('counter_id')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                    Dish Name *
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                    class="glass-input w-full px-3.5 py-2 text-sm"
                    value="{{ $currentName }}"
                    placeholder="e.g. Grilled Chicken with Rice"
                    oninput="syncMenuPreview()"
                >
                @error('name')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                    Description
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="2"
                    class="glass-input w-full px-3.5 py-2 text-sm"
                    placeholder="Short description of ingredients, taste, or portion..."
                    oninput="syncMenuPreview()"
                >{{ $currentDescription }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="price" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Price (in cents) *
                    </label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        required
                        min="0"
                        step="1"
                        class="glass-input w-full px-3.5 py-2 text-sm tabular-nums"
                        value="{{ $currentPrice }}"
                        placeholder="e.g. 500 = $5.00"
                        oninput="syncMenuPreview()"
                    >
                    <span id="price-helper" class="text-[11px] font-medium mt-1 block text-cyan-700 dark:text-sky-400"></span>
                    @error('price')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-image-upload
                        name="image"
                        label="Dish Photo"
                        :current-url="$currentImageUrl"
                        hint="PNG, JPG, WebP up to 5MB"
                        preview-callback="syncMenuUploadedImage"
                        :compact="true"
                    />
                </div>
            </div>

            <div class="p-2.5 px-3.5 rounded-xl border border-black/10 dark:border-white/10 flex items-center justify-between gap-3" style="background: var(--color-surface-sunken)">
                <div>
                    <label for="is_available" class="text-xs font-semibold block" style="color: var(--color-text)">Available for ordering</label>
                    <span class="text-[11px]" style="color: var(--color-muted)">Students can order this dish right after saving</span>
                </div>
                <input type="hidden" name="is_available" value="0">
                <input
                    type="checkbox"
                    id="is_available"
                    name="is_available"
                    value="1"
                    @checked($currentAvailable)
                    onchange="syncMenuPreview()"
                    class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                >
            </div>

            <div class="admin-dialog-footer">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px]" style="color: var(--color-muted)">
                    <kbd class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/10 font-mono text-[10px]">Esc</kbd>
                    <span>to close</span>
                </span>
                <div class="flex items-center gap-2.5 ml-auto">
                    <button type="button" onclick="closeAdminDialog('{{ $dialogId }}')" class="btn-ghost text-xs rounded-full px-4 py-2">Cancel</button>
                    <button type="submit" class="btn-cafe text-xs rounded-full px-5 py-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>{{ $submitLabel }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@else
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
    <div class="cafe-card p-6 lg:col-span-2">
        <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @if($method !== 'POST')
                @method($method)
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category_id" class="block text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-muted)">
                        Category *
                    </label>
                    <select id="category_id" name="category_id" required class="glass-select w-full px-3.5 py-2.5 text-sm" onchange="syncMenuPreview()">
                        @unless($editing)
                            <option value="">Select Category</option>
                        @endunless
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedCategory == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="counter_id" class="block text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-muted)">
                        Station Counter
                    </label>
                    <select id="counter_id" name="counter_id" class="glass-select w-full px-3.5 py-2.5 text-sm" onchange="syncMenuPreview()">
                        <option value="">Main Station</option>
                        @foreach($counters as $counter)
                            <option value="{{ $counter->id }}" @selected($selectedCounter == $counter->id)>{{ $counter->name }}</option>
                        @endforeach
                    </select>
                    @error('counter_id')
                        <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-muted)">
                    Dish Name *
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                    class="glass-input w-full px-3.5 py-2.5 text-sm"
                    value="{{ $currentName }}"
                    placeholder="e.g. Grilled Chicken with Rice"
                    oninput="syncMenuPreview()"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-muted)">
                    Description
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="glass-input w-full px-3.5 py-2.5 text-sm"
                    placeholder="Short description of ingredients, taste, or portion..."
                    oninput="syncMenuPreview()"
                >{{ $currentDescription }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="price" class="block text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-muted)">
                        Price (in cents) *
                    </label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        required
                        min="0"
                        step="1"
                        class="glass-input w-full px-3.5 py-2.5 text-sm tabular-nums"
                        value="{{ $currentPrice }}"
                        placeholder="e.g. 500 = $5.00"
                        oninput="syncMenuPreview()"
                    >
                    <span id="price-helper" class="text-[11px] font-medium mt-1.5 block text-cyan-700 dark:text-sky-400"></span>
                    @error('price')
                        <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-image-upload
                        name="image"
                        label="Dish Photo"
                        :current-url="$currentImageUrl"
                        hint="PNG, JPG, WebP up to 5MB"
                        preview-callback="syncMenuUploadedImage"
                    />
                </div>
            </div>

            <div class="p-3.5 rounded-2xl border border-black/10 dark:border-white/10 flex items-center justify-between gap-3" style="background: var(--color-surface-sunken)">
                <div>
                    <label for="is_available" class="text-sm font-semibold block" style="color: var(--color-text)">Available for ordering</label>
                    <span class="text-[11px]" style="color: var(--color-muted)">{{ $editing ? 'Toggle off to pause orders while out of stock' : 'Students can immediately order this dish when enabled' }}</span>
                </div>
                <input type="hidden" name="is_available" value="0">
                <input
                    type="checkbox"
                    id="is_available"
                    name="is_available"
                    value="1"
                    @checked($currentAvailable)
                    onchange="syncMenuPreview()"
                    class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                >
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-black/10 dark:border-white/10">
                <a href="{{ route('admin.menu-items.index') }}" class="btn-ghost text-xs rounded-full">Cancel</a>
                <button type="submit" class="btn-cafe text-xs rounded-full">
                    @unless($editing)
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    @endunless
                    <span>{{ $submitLabel }}</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Live Dish Card Preview -->
    <div class="cafe-card p-5 space-y-4">
        <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--color-muted)">Live Dish Preview</p>

        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <div id="dish-preview-fallback" class="{{ $currentImageUrl ? 'hidden' : '' }} w-12 h-12 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <img id="dish-preview-img" src="{{ $currentImageUrl }}" alt="Dish preview" class="{{ $currentImageUrl ? '' : 'hidden' }} w-12 h-12 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                <div class="min-w-0 flex-1">
                    <span id="dish-preview-cat" class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">{{ $categoryLabel }}</span>
                    <h3 id="dish-preview-name" class="font-bold text-base truncate mt-1" style="color: var(--color-text)">{{ $currentName ?: 'Dish Name' }}</h3>
                </div>
            </div>
        </div>

        <p id="dish-preview-desc" class="text-xs line-clamp-2" style="color: var(--color-muted)">
            {{ $currentDescription ?: 'Freshly prepared campus dish' }}
        </p>

        <div class="pt-3 border-t border-black/5 dark:border-white/5 flex items-center justify-between gap-2">
            <div>
                <span id="dish-preview-usd" class="font-extrabold text-base text-cyan-700 dark:text-sky-400 tabular-nums block">{{ $formattedUsd }}</span>
                <span id="dish-preview-khr" class="text-[11px] tabular-nums" style="color: var(--color-muted)">{{ $formattedKhr }}</span>
            </div>
            <div class="text-right">
                <span id="dish-preview-stock" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $currentAvailable ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30' : 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/30' }}">
                    {{ $currentAvailable ? 'In Stock' : 'Sold Out' }}
                </span>
                <span id="dish-preview-counter" class="text-[11px] block mt-1" style="color: var(--color-muted)">{{ $counterLabel }}</span>
            </div>
        </div>
    </div>
</div>
@endif

<script>
    function syncMenuPreview() {
        const nameEl = document.getElementById('name');
        const descEl = document.getElementById('description');
        const priceEl = document.getElementById('price');
        const catEl = document.getElementById('category_id');
        const counterEl = document.getElementById('counter_id');
        const urlEl = document.getElementById('image_url');
        const availEl = document.getElementById('is_available');

        const cents = Math.max(0, parseInt(priceEl?.value || '0', 10) || 0);
        const usd = (cents / 100).toFixed(2);
        const khr = Math.round((cents / 100) * 4100).toLocaleString();

        const helper = document.getElementById('price-helper');
        if (helper) helper.textContent = `Student price: $${usd} (${khr} KHR)`;

        const pName = document.getElementById('dish-preview-name');
        const pDesc = document.getElementById('dish-preview-desc');
        const pUsd = document.getElementById('dish-preview-usd');
        const pKhr = document.getElementById('dish-preview-khr');
        const pCat = document.getElementById('dish-preview-cat');
        const pCounter = document.getElementById('dish-preview-counter');
        const pStock = document.getElementById('dish-preview-stock');
        const pImg = document.getElementById('dish-preview-img');
        const pFallback = document.getElementById('dish-preview-fallback');

        if (pName) pName.textContent = nameEl?.value.trim() || 'Dish Name';
        if (pDesc) pDesc.textContent = descEl?.value.trim() || 'Freshly prepared campus dish';
        if (pUsd) pUsd.textContent = `$${usd}`;
        if (pKhr) pKhr.textContent = `${khr} KHR`;
        if (pCat && catEl) pCat.textContent = catEl.value ? catEl.options[catEl.selectedIndex].text : 'Category';
        if (pCounter && counterEl) pCounter.textContent = counterEl.value ? counterEl.options[counterEl.selectedIndex].text : 'Main Station';

        if (pStock && availEl) {
            const ok = availEl.checked;
            pStock.textContent = ok ? 'In Stock' : 'Sold Out';
            pStock.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border ' + (ok
                ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30'
                : 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/30');
        }

        if (pImg && pFallback && urlEl) {
            const url = urlEl.value.trim();
            if (/^https?:\/\//i.test(url)) {
                pImg.src = url;
                pImg.classList.remove('hidden');
                pFallback.classList.add('hidden');
                pImg.onerror = function () {
                    pImg.classList.add('hidden');
                    pFallback.classList.remove('hidden');
                };
            } else {
                pImg.classList.add('hidden');
                pFallback.classList.remove('hidden');
            }
        }
    }

    window.syncMenuUploadedImage = function (url) {
        const pImg = document.getElementById('dish-preview-img');
        const pFallback = document.getElementById('dish-preview-fallback');
        if (!pImg || !pFallback) return;
        if (url) {
            pImg.src = url;
            pImg.classList.remove('hidden');
            pFallback.classList.add('hidden');
        } else {
            pImg.classList.add('hidden');
            pFallback.classList.remove('hidden');
        }
    };

    document.addEventListener('DOMContentLoaded', syncMenuPreview);
</script>
