<x-admin.layouts.app title="Search">
    <x-admin.page-header
        eyebrow="GLOBAL WORKSPACE INDEX"
        title="Global Admin Search"
        description="Locate menu dishes, order references, and student or staff accounts from one search."
        tone="cyan"
        scope="Workspace Index"
    >
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Back to Dashboard</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="cafe-card p-5 animate-in">
        <form method="GET" action="{{ route('admin.search') }}" class="flex flex-col sm:flex-row gap-2.5 mb-4">
            <input type="search"
                   name="q"
                   value="{{ $term }}"
                   placeholder="Search menu items, orders and students…"
                   class="glass-input flex-1 px-4 py-2.5 text-sm"
                   autofocus>
            <button type="submit" class="btn-cafe rounded-full px-5 py-2.5 text-xs font-semibold">Search</button>
        </form>

        @if ($term === '')
            <p class="text-body-secondary mb-0">Type something to search across the menu, orders and students.</p>
        @else
            @php
                $sections = [
                    'Menu items' => $menuItems,
                    'Orders' => $orders,
                    'Students' => $users,
                ];
                $total = $menuItems->count() + $orders->count() + $users->count();
            @endphp

            <p class="text-body-secondary">
                {{ $total }} {{ Str::plural('result', $total) }} for <strong>{{ $term }}</strong>
            </p>

            @if ($total === 0)
                <div class="alert alert-warning mb-0" role="alert">
                    Nothing matched. Try a shorter term, or an order reference like <code>ORD-</code>.
                </div>
            @endif

            @foreach ($sections as $heading => $rows)
                @if ($rows->isNotEmpty())
                    <section class="mb-4">
                        <h2 class="section-heading mb-2">{{ $heading }}</h2>
                        <ul class="list-unstyled mb-0">
                            @foreach ($rows as $row)
                                <li class="py-2 border-bottom border-secondary">
                                    @if ($heading === 'Menu items')
                                        <a href="{{ route('admin.menu-items.edit', $row) }}">{{ $row->name }}</a>
                                        <span class="text-body-secondary small">
                                            {{ $row->category?->name }} · {{ $row->formatted_price }}
                                        </span>
                                    @elseif ($heading === 'Orders')
                                        <a href="{{ route('admin.orders.show', $row) }}">
                                            <span class="font-monospace">{{ $row->reference_no }}</span>
                                        </a>
                                        <span class="text-body-secondary small">
                                            {{ $row->user?->name }} · {{ $row->formatted_total }}
                                        </span>
                                        @include('partials.order-status-badge', ['order' => $row])
                                    @else
                                        <a href="{{ route('admin.users.show', $row) }}">{{ $row->name }}</a>
                                        <span class="text-body-secondary small">{{ $row->email }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endforeach
        @endif
    </div>
</x-admin.layouts.app>
