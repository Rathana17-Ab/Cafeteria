<x-admin.layouts.app :title="__('Create Category')">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <x-admin.page-header
            eyebrow="MENU TAXONOMY · NEW"
            title="Create Category"
            description="Add a storefront section name and cover artwork for student menu browsing."
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.categories.index') }}" class="btn-ghost text-xs rounded-full">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Categories</span>
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
            <div class="cafe-card p-6 lg:col-span-2">
                <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf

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
                            value="{{ old('name') }}"
                            placeholder="e.g. Rice &amp; Grilled, Beverages &amp; Cafe, Noodle Soups"
                            oninput="syncCategoryPreview()"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-image-upload
                        name="image"
                        label="Cover Image"
                        hint="Displayed on student menu headers and admin category cards · PNG, JPG, WebP up to 5MB"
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
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Create Category</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Live Card Preview -->
            <div class="cafe-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider mb-3" style="color: var(--color-muted)">Live Card Preview</p>
                <div class="flex items-center gap-3.5">
                    <div id="preview-fallback" class="w-13 h-13 rounded-2xl bg-indigo-500/12 border border-indigo-500/25 text-indigo-700 dark:text-indigo-300 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                    <img id="preview-img" src="{{ old('image_url') }}" alt="Cover preview" class="hidden w-13 h-13 rounded-2xl object-cover border border-black/10 dark:border-white/15 shrink-0">
                    <div class="min-w-0">
                        <span class="text-[10px] font-mono font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                            #CAT-NEW
                        </span>
                        <h3 id="preview-name" class="font-bold text-base truncate mt-1" style="color: var(--color-text)">
                            {{ old('name') ?: 'Category Name' }}
                        </h3>
                    </div>
                </div>
                <p class="text-[11px] mt-4 pt-3 border-t border-black/5 dark:border-white/5" style="color: var(--color-muted)">
                    Appears in the student menu filter pills and admin taxonomy directory once saved.
                </p>
            </div>
        </div>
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
