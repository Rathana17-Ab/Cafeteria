<x-admin.layouts.app :title="__('Create Counter')">
    <div class="max-w-2xl mx-auto">
        <x-admin.page-header
            eyebrow="STATION MANAGEMENT · NEW"
            title="Create Food Counter"
            description="Configure a kitchen station with its slug, ownership model, status, and photo."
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
            <form action="{{ route('admin.counters.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Name *</label>
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Main Counter" class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900 dark:focus:ring-white">
                        @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Slug *</label>
                        <input type="text" name="slug" required value="{{ old('slug') }}" placeholder="main-counter" class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900">
                        @error('slug')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Description</label>
                    <textarea name="description" rows="3" placeholder="Short description..." class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900">{{ old('description') }}</textarea>
                    @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <x-image-upload
                    name="image"
                    label="Counter Photo"
                    hint="PNG, JPG, WebP up to 5MB"
                />

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Status *</label>
                        <select name="status" required class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm">
                            <option value="active" @selected(old('status','active')==='active')>Active</option>
                            <option value="inactive" @selected(old('status')==='inactive')>Inactive</option>
                            <option value="maintenance" @selected(old('status')==='maintenance')>Maintenance</option>
                        </select>
                        @error('status')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Location</label>
                        <input type="text" name="location" value="{{ old('location') }}" placeholder="Building A, Floor 1" class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm">
                        @error('location')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if(auth()->user()?->isSuperAdmin())
                    <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                        <div>
                            <label for="create_ownership_type" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Ownership Model</label>
                            <select id="create_ownership_type" name="ownership_type" class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm">
                                <option value="university_owned" @selected(old('ownership_type', 'university_owned') === 'university_owned')>University Owned</option>
                                <option value="vendor_operated" @selected(old('ownership_type') === 'vendor_operated')>Vendor Operated</option>
                            </select>
                            @error('ownership_type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="create_vendor_id" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Assigned Vendor</label>
                            <select id="create_vendor_id" name="vendor_id" class="w-full px-4 py-2.5 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl text-sm">
                                <option value="">None (University Owned)</option>
                                @foreach(($vendors ?? collect()) as $vendor)
                                    <option value="{{ $vendor->id }}" @selected((int) old('vendor_id') === $vendor->id)>{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                            @error('vendor_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endif

                <div class="flex justify-end gap-3 pt-2">
                    <a href="{{ route('admin.counters.index') }}" class="px-5 py-2.5 border border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-300 rounded-full text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">Cancel</a>
                    <button type="submit" class="px-6 py-2.5 bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 rounded-full text-sm font-medium hover:bg-zinc-800 shadow-sm">Create Counter</button>
                </div>
            </form>
        </div>
    </div>
</x-admin.layouts.app>
