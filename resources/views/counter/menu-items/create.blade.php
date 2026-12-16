<x-counter.layouts.app :title="__('Create Menu Item')" :counter="$counter">
    <div class="max-w-5xl mx-auto">
        <!-- Header -->
        <x-admin.page-header
            eyebrow="CATALOGUE & STOCK · NEW DISH"
            title="Create Menu Item"
            :description="'Set dish pricing, photo, and storefront preview for ' . $counter->name . '.'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('counter.menu-items.index', $counter) }}" class="btn-ghost text-xs rounded-full">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Menu Items</span>
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        @include('counter.menu-items._form', [
            'action' => route('counter.menu-items.store', $counter),
            'method' => 'POST',
            'submitLabel' => 'Create Menu Item',
        ])
    </div>
</x-counter.layouts.app>
