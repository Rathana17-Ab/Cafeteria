<x-counter.layouts.app :title="'Edit ' . $menuItem->name" :counter="$counter">
    <div class="max-w-5xl mx-auto">
        <!-- Header -->
        <x-admin.page-header
            eyebrow="CATALOGUE & STOCK · EDIT DISH"
            title="Edit Menu Item"
            :description="'Update pricing, artwork, and availability for ' . $menuItem->name . '.'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('counter.menu-items.index', $counter) }}" class="btn-ghost text-xs rounded-full">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Menu Items</span>
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        <div data-edit-drawer-content>
            @include('counter.menu-items._form', [
                'action' => route('counter.menu-items.update', [$counter, $menuItem]),
                'method' => 'PUT',
                'submitLabel' => 'Update Menu Item',
                'inDialog' => request()->boolean('drawer'),
            ])
        </div>
    </div>
</x-counter.layouts.app>
