@use('App\Enums\StockCountStatus')
@use('App\Support\Money')
<x-counter.layouts.app :title="$stockCount->count_code" :counter="$counter">
    @php
        $badgeClass = $stockCount->status->badgeClass();
    @endphp

    <x-admin.page-header
        :eyebrow="'COUNT SHEET · ' . $stockCount->count_code"
        title="Physical Stock Count Sheet"
        description="Record counted ingredient quantities, verify stock variances, and submit for approval."
        tone="cyan"
        :badge="$stockCount->status->label()"
        :badge-class="$badgeClass"
    >
        <x-slot:meta>
            <span>Counted by {{ $stockCount->counterStaff?->name ?? 'Staff' }}</span>
            @if($stockCount->approved_at && $stockCount->approver)
                <span aria-hidden="true">&middot;</span>
                <span>Approved by {{ $stockCount->approver->name }} on {{ $stockCount->approved_at->format('M d, Y g:i A') }}</span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('counter.inventory.counts.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">All Count Sheets</a>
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

    <x-table-card title="Counted Items &amp; Variance" :subtitle="$stockCount->items->count() . ' ingredients on sheet'" :badge="$stockCount->isApproved() ? 'Locked' : 'Editable'" accent="indigo">
        @can('recordCounts', $stockCount)
            <form method="POST" action="{{ route('counter.inventory.counts.update', [$counter, $stockCount]) }}">
                @csrf
                @method('PUT')
                <div class="cafe-table-scroll cafe-scroll">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                <th class="px-4 py-3 font-semibold">Ingredient</th>
                                <th class="px-4 py-3 font-semibold text-right">System Qty</th>
                                <th class="px-4 py-3 font-semibold text-right">Counted Qty</th>
                                <th class="px-4 py-3 font-semibold text-right">Variance</th>
                                <th class="px-4 py-3 font-semibold text-right">Variance Cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($stockCount->items as $line)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $line->ingredient?->sku }}</span>
                                        <span class="block font-semibold" style="color: var(--color-text)">{{ $line->ingredient?->name }} ({{ $line->ingredient?->base_unit->shortLabel() }})</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $line->system_quantity, 3) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <input type="number" name="quantities[{{ $line->inventory_item_id }}]" value="{{ old('quantities.' . $line->inventory_item_id, $line->counted_quantity) }}" min="0" step="0.001" required class="cafe-input w-28 text-right text-xs font-mono">
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono {{ (float) $line->variance_quantity < 0 ? 'text-rose-600 dark:text-rose-300' : 'text-emerald-600 dark:text-emerald-300' }}">
                                        {{ (float) $line->variance_quantity >= 0 ? '+' : '' }}{{ number_format((float) $line->variance_quantity, 3) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ Money::format((int) round((float) $line->variance_cost)) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-black/10 dark:border-white/10 flex flex-col sm:flex-row gap-3 items-end justify-between">
                    <div class="flex-1 w-full">
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Count Notes</label>
                        <input type="text" name="notes" value="{{ old('notes', $stockCount->notes) }}" class="cafe-input w-full text-xs" placeholder="Explain any variances observed">
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer mr-2" style="color: var(--color-text)">
                            <input type="checkbox" name="mark_completed" value="1" checked class="rounded border-gray-300 text-indigo-600">
                            <span>Mark Ready for Approval</span>
                        </label>
                        <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Counts</button>
                    </div>
                </div>
            </form>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold">Ingredient</th>
                            <th class="px-4 py-3 font-semibold text-right">System Qty</th>
                            <th class="px-4 py-3 font-semibold text-right">Counted Qty</th>
                            <th class="px-4 py-3 font-semibold text-right">Variance</th>
                            <th class="px-4 py-3 font-semibold text-right">Variance Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($stockCount->items as $line)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $line->ingredient?->sku }}</span>
                                    <span class="block font-semibold" style="color: var(--color-text)">{{ $line->ingredient?->name }} ({{ $line->ingredient?->base_unit->shortLabel() }})</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $line->system_quantity, 3) }}</td>
                                <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format((float) $line->counted_quantity, 3) }}</td>
                                <td class="px-4 py-3 text-right font-mono {{ (float) $line->variance_quantity < 0 ? 'text-rose-600 dark:text-rose-300' : 'text-emerald-600 dark:text-emerald-300' }}">
                                    {{ (float) $line->variance_quantity >= 0 ? '+' : '' }}{{ number_format((float) $line->variance_quantity, 3) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">{{ Money::format((int) round((float) $line->variance_cost)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endcan
    </x-table-card>

    @can('approve', $stockCount)
        <form method="POST" action="{{ route('counter.inventory.counts.approve', [$counter, $stockCount]) }}" class="cafe-card p-5 mt-5 flex flex-col sm:flex-row gap-3 items-end justify-between border-emerald-500/30">
            @csrf
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold mb-1" style="color: var(--color-text)">Manager Approval &amp; Post Variances</label>
                <p class="text-[11px] mb-2" style="color: var(--color-muted)">Approving locks this count sheet permanently and posts any differences to the stock ledger.</p>
                <input type="text" name="notes" placeholder="Optional approval note" class="cafe-input w-full text-xs">
            </div>
            <button type="submit" class="btn-cafe rounded-full px-5 py-2.5 text-xs font-semibold shrink-0">Approve &amp; Post Variances</button>
        </form>
    @endcan
</x-counter.layouts.app>
