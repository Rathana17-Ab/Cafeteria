<x-admin.layouts.app :title="'Edit ' . $category->name">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <x-admin.page-header
            eyebrow="MENU TAXONOMY · EDIT"
            title="Edit Category"
            :description="'Update storefront label, slug, and cover artwork for ' . $category->name . '.'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.categories.index') }}" class="btn-ghost text-xs rounded-full">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Categories</span>
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        @if(request()->boolean('drawer'))
            <div data-edit-drawer-content class="space-y-4">
                <!-- Compact Horizontal Live Preview Strip -->
                <div class="admin-dialog-preview flex items-center justify-between gap-3.5">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div id="edit-cat-preview-fallback" class="{{ old('image_url', $category->image_url) ? 'hidden' : '' }} w-11 h-11 rounded-xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                            </svg>
                        </div>
                        <img id="edit-cat-preview-img" src="{{ old('image_url', $category->image_url) }}" alt="Current cover" class="{{ old('image_url', $category->image_url) ? '' : 'hidden' }} w-11 h-11 rounded-xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-mono font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10" style="color: var(--color-muted)">
                                    #CAT-{{ str_pad($category->id, 3, '0', STR_PAD_LEFT) }}
                                </span>
                                <span class="text-[11px]" style="color: var(--color-muted)">Created {{ $category->created_at?->format('M d, Y') }}</span>
                            </div>
                            <h4 id="edit-cat-preview-name" class="font-bold text-sm truncate mt-1" style="color: var(--color-text)">
                                {{ old('name', $category->name) }}
                            </h4>
                        </div>
                    </div>
                    <a href="{{ route('admin.menu-items.index', ['category' => $category->id]) }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:underline shrink-0">
                        View Dishes &rarr;
                    </a>
                </div>

                <form action="{{ route('admin.categories.update', $category) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit_cat_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                            Category Name *
                        </label>
                        <input
                            type="text"
                            id="edit_cat_name"
                            name="name"
                            required
                            class="glass-input w-full px-3.5 py-2.5 text-sm"
                            value="{{ old('name', $category->name) }}"
                            oninput="syncEditCategoryDialogPreview()"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-image-upload
                        name="image"
                        label="Cover Image"
                        :current-url="$category->image_url"
                        hint="Leave empty to keep the current cover or click × to remove · PNG, JPG, WebP up to 5MB"
                        preview-callback="syncEditCategoryDialogImage"
                        :compact="true"
                    />

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-black/10 dark:border-white/10">
                        <a href="{{ route('admin.categories.index') }}" data-drawer-cancel class="btn-ghost text-xs rounded-full">
                            <span>Cancel</span>
                        </a>
                        <button type="submit" class="btn-cafe text-xs rounded-full">
                            <span>Update Category</span>
                        </button>
                    </div>
                </form>

                <script>
                    function syncEditCategoryDialogPreview() {
                        const nameInput = document.getElementById('edit_cat_name');
                        const previewName = document.getElementById('edit-cat-preview-name');
                        if (previewName && nameInput) {
                            previewName.textContent = nameInput.value.trim() || 'Category Name';
                        }
                    }
                    window.syncEditCategoryDialogImage = function (url) {
                        const previewImg = document.getElementById('edit-cat-preview-img');
                        const previewFallback = document.getElementById('edit-cat-preview-fallback');
                        if (!previewImg || !previewFallback) return;
                        if (url) {
                            previewImg.src = url;
                            previewImg.classList.remove('hidden');
                            previewFallback.classList.add('hidden');
                        } else {
                            previewImg.classList.add('hidden');
                            previewFallback.classList.remove('hidden');
                        }
                    };
                </script>
            </div>
        @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
            <div class="cafe-card p-6 lg:col-span-2">
                <form action="{{ route('admin.categories.update', $category) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-muted)">
                            Category Name *
                        </label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            required
                            class="glass-input w-full px-3.5 py-2.5 text-sm"
                            value="{{ old('name', $category->name) }}"
                            oninput="syncCategoryPreview()"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-image-upload
                        name="image"
                        label="Cover Image"
                        :current-url="$category->image_url"
                        hint="Choose a photo from your computer · PNG, JPG, WebP up to 5MB"
                        preview-callback="syncCategoryUploadedImage"
                    />
                    <script>
                        window.syncCategoryUploadedImage = function (url) {
                            const previewImg = document.getElementById('preview-img');
                            const previewFallback = document.getElementById('preview-fallback');
                            if (!previewImg || !previewFallback) return;
                            if (url) {
                                previewImg.src = url;
                                previewImg.classList.remove('hidden');
                                previewFallback.classList.add('hidden');
                            } else {
                                previewImg.classList.add('hidden');
                                previewFallback.classList.remove('hidden');
                            }
                        };
                    </script>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-black/10 dark:border-white/10">
                        <a href="{{ route('admin.categories.index') }}" class="btn-ghost text-xs rounded-full">
                            <span>Cancel</span>
                        </a>
                        <button type="submit" class="btn-cafe text-xs rounded-full">
                            <span>Update Category</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Live Card Preview -->
            <div class="cafe-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider mb-3" style="color: var(--color-muted)">Live Card Preview</p>
                <div class="flex items-center gap-3.5">
                    <div id="preview-fallback" class="{{ old('image_url', $category->image_url) ? 'hidden' : '' }} w-13 h-13 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                    <img id="preview-img" src="{{ old('image_url', $category->image_url) }}" alt="Current cover" class="{{ old('image_url', $category->image_url) ? '' : 'hidden' }} w-13 h-13 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                    <div class="min-w-0">
                        <span class="text-[10px] font-mono font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                            #CAT-{{ str_pad($category->id, 3, '0', STR_PAD_LEFT) }}
                        </span>
                        <h3 id="preview-name" class="font-bold text-base truncate mt-1" style="color: var(--color-text)">
                            {{ old('name', $category->name) }}
                        </h3>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-black/5 dark:border-white/5 flex items-center justify-between text-[11px]" style="color: var(--color-muted)">
                    <span>Created {{ $category->created_at?->format('M d, Y') }}</span>
                    <a href="{{ route('admin.menu-items.index', ['category' => $category->id]) }}" class="font-semibold text-indigo-600 dark:text-indigo-300 hover:underline">
                        View Dishes
                    </a>
                </div>
            </div>
        </div>
        @endif
    </div>

    <script>
        function syncCategoryPreview() {
            const nameInput = document.getElementById('name');
            const urlInput = document.getElementById('image_url');
            const previewName = document.getElementById('preview-name');
            const previewImg = document.getElementById('preview-img');
            const previewFallback = document.getElementById('preview-fallback');

            if (previewName && nameInput) {
                previewName.textContent = nameInput.value.trim() || 'Category Name';
            }

            if (previewImg && previewFallback && urlInput) {
                const url = urlInput.value.trim();
                if (/^https?:\/\//i.test(url)) {
                    previewImg.src = url;
                    previewImg.classList.remove('hidden');
                    previewFallback.classList.add('hidden');
                    previewImg.onerror = function () {
                        previewImg.classList.add('hidden');
                        previewFallback.classList.remove('hidden');
                    };
                } else {
                    previewImg.classList.add('hidden');
                    previewFallback.classList.remove('hidden');
                }
            }
        }
        document.addEventListener('DOMContentLoaded', syncCategoryPreview);
    </script>
</x-admin.layouts.app>
