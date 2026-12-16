<x-admin.layouts.app :title="__('Edit Counter')">
    <div class="max-w-2xl mx-auto">
        <x-admin.page-header
            eyebrow="STATION MANAGEMENT · EDIT"
            title="Edit Food Counter"
            :description="'Update operating status, ownership assignment, location, and photo for ' . $counter->name . '.'"
            tone="emerald"
        >
            <x-slot:actions>
                <a href="{{ route('admin.counters.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                    <span>Back to Counters</span>
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-zinc-200 dark:border-zinc-800 p-6 sm:p-8">
            <div data-edit-drawer-content>
                <form action="{{ route('admin.counters.update', $counter) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf @method('PUT')
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Name *</label>
                        <input type="text" name="name" required value="{{ old('name', $counter->name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Slug *</label>
                        <input type="text" name="slug" required value="{{ old('slug', $counter->slug) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('slug')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Description</label>
                    <textarea name="description" rows="2" class="glass-input w-full px-3.5 py-2.5 text-sm">{{ old('description', $counter->description) }}</textarea>
                    @error('description')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <x-image-upload
                    name="image"
                    label="Counter Photo"
                    :current-url="$counter->image_url"
                    hint="Choose a photo from your computer · PNG, JPG, WebP up to 5MB"
                    :compact="true"
                />

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Status *</label>
                        <select name="status" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                            <option value="active" @selected(old('status', $counter->status)==='active')>Active</option>
                            <option value="inactive" @selected(old('status', $counter->status)==='inactive')>Inactive</option>
                            <option value="maintenance" @selected(old('status', $counter->status)==='maintenance')>Maintenance</option>
                        </select>
                        @error('status')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Location</label>
                        <input type="text" name="location" value="{{ old('location', $counter->location) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('location')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                @can('manageOwnership', $counter)
                    <div class="grid sm:grid-cols-2 gap-4 pt-3 border-t border-black/10 dark:border-white/10">
                        <div>
                            <label for="edit_ownership_type" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Ownership Model</label>
                            <select id="edit_ownership_type" name="ownership_type" class="glass-select w-full px-3.5 py-2.5 text-sm">
                                @php($selectedOwnership = old('ownership_type', $counter->ownership_type?->value ?? 'university_owned'))
                                <option value="university_owned" @selected($selectedOwnership === 'university_owned')>University Owned</option>
                                <option value="vendor_operated" @selected($selectedOwnership === 'vendor_operated')>Vendor Operated</option>
                            </select>
                            @error('ownership_type')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="edit_vendor_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Operating Vendor</label>
                            <select id="edit_vendor_id" name="vendor_id" class="glass-select w-full px-3.5 py-2.5 text-sm">
                                <option value="">None (University Owned)</option>
                                @foreach(($vendors ?? collect()) as $vendor)
                                    <option value="{{ $vendor->id }}" @selected((int) old('vendor_id', $counter->vendor_id) === $vendor->id)>{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                            @error('vendor_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endcan

                <div class="flex justify-end gap-2.5 pt-3 border-t border-black/10 dark:border-white/10">
                    <a href="{{ route('admin.counters.index') }}" data-drawer-cancel class="btn-ghost text-xs rounded-full">Cancel</a>
                    <button type="submit" class="btn-cafe text-xs rounded-full">Update Counter</button>
                </div>
                </form>
            </div>
        </div>
    </div>
</x-admin.layouts.app>
