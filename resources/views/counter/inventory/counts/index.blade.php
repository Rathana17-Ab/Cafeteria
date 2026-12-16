@use('App\Enums\StockCountStatus')
<x-counter.layouts.app :title="__('Physical Stock Counts')" :counter="$counter">
    <x-admin.page-header
        eyebrow="STOCK RECONCILIATION"
        :title="$counter->name . ' Physical Counts'"
        description="Count actual stock on hand, review variances, and lock sheets via manager approval."
        tone="cyan"
        scope="Physical Inventory"
    >
        <x-slot:actions>
            <a href="{{ route('counter.inventory.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Stock Ledger</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    @can('create', [\App\Models\StockCount::class, $counter])
        <form method="POST" action="{{ route('counter.inventory.counts.store', $counter) }}" class="cafe-card p-5 mb-6 flex flex-col sm:flex-row gap-3 items-end">
            @csrf
            <div class="flex-1 w-full">
                <label class="block text-xs font-semibold mb-1" style="color: var(--color-text)">Start New Physical Count Sheet</label>
                <input type="text" name="notes" placeholder="Optional shift or audit note (e.g. Friday evening closing count)" class="cafe-input w-full text-xs">
            </div>
            <button type="submit" @disabled(! $hasInventoryItems) class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold shrink-0 disabled:opacity-50">
                Initialize Count Sheet
            </button>
        </form>
    @endcan

    <x-table-card title="Count Sheet History" :subtitle="$counts->total() . ' physical counts recorded'" :badge="$counter->name" accent="indigo">
        @if($counts->isEmpty())
            <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No physical stock count sheets have been created yet.</div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold">Code</th>
                            <th class="px-4 py-3 font-semibold">Items</th>
                            <th class="px-4 py-3 font-semibold">Counted By</th>
                            <th class="px-4 py-3 font-semibold">Approved By</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($counts as $sheet)
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $sheet->count_code }}</td>
                                <td class="px-4 py-3">{{ $sheet->items_count }} lines</td>
                                <td class="px-4 py-3">{{ $sheet->counterStaff?->name ?? 'Staff' }}</td>
                                <td class="px-4 py-3">{{ $sheet->approver?->name ?? 'Pending' }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ $sheet->status->badgeClass() }}">
                                        {{ $sheet->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('counter.inventory.counts.show', [$counter, $sheet]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">
                                        {{ $sheet->isApproved() ? 'Inspect' : 'Count / Review' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($counts->hasPages())
                <div class="p-4 border-t border-black/10 dark:border-white/10">
                    {{ $counts->links() }}
                </div>
            @endif
        @endif
    </x-table-card>
</x-counter.layouts.app>
