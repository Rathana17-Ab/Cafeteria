<x-vendor.layouts.app :vendor="$vendor" title="Concession Agreements">
    <x-admin.page-header
        eyebrow="CONCESSION CONTRACTS"
        title="Business Agreements"
        :description="'Approved and historical concession terms between ' . $vendor->name . ' and the university.'"
        tone="cyan"
        :scope="$vendor->name"
    >
        <x-slot:actions>
            <a href="{{ route('vendor.dashboard', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Back to Overview</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-table-card title="Contract History" subtitle="Read-only record of agreement terms and dates" :badge="$agreements->total() . ' contracts'" accent="indigo">
        @if($agreements->isEmpty())
            <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No business agreements recorded yet.</div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                            <th scope="col" class="px-4 py-3 font-semibold">Code &amp; Title</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Counter</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Dates</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Rent</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Commission</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($agreements as $agreement)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $agreement->agreement_code }}</span>
                                    <p class="font-semibold" style="color: var(--color-text)">{{ $agreement->title }}</p>
                                </td>
                                <td class="px-3 py-3" style="color: var(--color-text)">{{ $agreement->counter?->name }}</td>
                                <td class="px-3 py-3" style="color: var(--color-muted)">
                                    {{ $agreement->effective_from->format('M d, Y') }} &ndash; {{ $agreement->effective_to ? $agreement->effective_to->format('M d, Y') : 'Ongoing' }}
                                </td>
                                <td class="px-3 py-3" style="color: var(--color-text)">{{ $agreement->formatted_fixed_rent }} ({{ $agreement->rent_cycle->label() }})</td>
                                <td class="px-3 py-3" style="color: var(--color-muted)">{{ $agreement->commission_type->label() }} &middot; {{ $agreement->commissionPercentLabel() }}</td>
                                <td class="px-3 py-3">
                                    <span class="{{ $agreement->status->badgeClass() }}">{{ $agreement->status->label() }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('vendor.agreements.show', [$vendor, $agreement]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Inspect</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="cafe-table-footer cafe-pagination-sticky mt-2">
                {{ $agreements->links() }}
            </div>
        @endif
    </x-table-card>
</x-vendor.layouts.app>
