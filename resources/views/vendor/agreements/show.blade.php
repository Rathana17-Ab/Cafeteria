<x-vendor.layouts.app :vendor="$vendor" :title="$agreement->agreement_code">
    <x-admin.page-header
        :eyebrow="'CONCESSION CONTRACT · ' . $agreement->agreement_code"
        :title="$agreement->title"
        description="Read-only record of effective dates, fixed rent schedule, and commission terms."
        tone="cyan"
        :badge="$agreement->status->label()"
        badge-class="bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border-indigo-500/25"
    >
        <x-slot:meta>
            <span>Counter: {{ $agreement->counter?->name }}</span>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('vendor.agreements.index', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">All Agreements</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-7">
            <x-table-card title="Contract Terms" subtitle="Read-only concession terms" accent="indigo">
                <div class="p-5 grid sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Effective Dates</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">
                            {{ $agreement->effective_from->format('M d, Y') }} &ndash; {{ $agreement->effective_to ? $agreement->effective_to->format('M d, Y') : 'Ongoing' }}
                        </p>
                    </div>
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Fixed Rent</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">{{ $agreement->formatted_fixed_rent }} ({{ $agreement->rent_cycle->label() }})</p>
                    </div>
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Commission Model</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">
                            {{ $agreement->commission_type->label() }} &middot; {{ $agreement->commissionPercentLabel() }} + {{ $agreement->formatted_commission_fixed }}/order
                        </p>
                    </div>
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Orders Attributed</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">{{ number_format($ordersCount) }}</p>
                    </div>
                    @if($agreement->terms_summary)
                        <div class="sm:col-span-2 pt-3 border-t border-black/10 dark:border-white/10">
                            <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Terms Summary</span>
                            <p class="text-xs mt-1 whitespace-pre-line" style="color: var(--color-body)">{{ $agreement->terms_summary }}</p>
                        </div>
                    @endif
                </div>
            </x-table-card>
        </div>

        <div class="xl:col-span-5">
            <x-table-card title="Contract History" subtitle="Lifecycle events" :badge="$agreement->logs->count() . ' events'" accent="emerald">
                @if($agreement->logs->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No history logged.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($agreement->logs as $log)
                            <div class="px-4 py-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold uppercase tracking-wider text-[10.5px] text-indigo-600 dark:text-indigo-300">{{ str_replace('_', ' ', $log->action) }}</span>
                                    <span class="text-[10.5px]" style="color: var(--color-muted)">{{ $log->created_at?->format('M d, Y H:i') }}</span>
                                </div>
                                @if($log->notes)
                                    <p class="text-[11px] mt-1" style="color: var(--color-muted)">{{ $log->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-vendor.layouts.app>
