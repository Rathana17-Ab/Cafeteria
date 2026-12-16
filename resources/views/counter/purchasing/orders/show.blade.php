@use('App\Support\Money')
<x-counter.layouts.app :title="$purchaseOrder->po_number" :counter="$counter">
    <x-admin.page-header
        :eyebrow="'PURCHASE ORDER · ' . $purchaseOrder->po_number"
        title="Purchase Order & Receiving"
        description="Inspect ordered quantities, confirm supplier deliveries, and post goods receipts."
        tone="cyan"
        :badge="$purchaseOrder->status->label()"
        :badge-class="$purchaseOrder->status->badgeClass()"
    >
        <x-slot:meta>
            <span>Supplier: <strong>{{ $purchaseOrder->supplier?->name }}</strong></span>
            @if($purchaseOrder->purchaseRequest)
                <span aria-hidden="true">&middot;</span>
                <span>From {{ $purchaseOrder->purchaseRequest->request_code }}</span>
            @endif
            @if($purchaseOrder->delivery_reference)
                <span aria-hidden="true">&middot;</span>
                <span>Tracking: <span class="font-mono">{{ $purchaseOrder->delivery_reference }}</span></span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('counter.purchasing.invoices.index', $counter) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Invoices</a>
            <a href="{{ route('counter.purchasing.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Purchasing</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">{{ session('error') }}</div>
    @endif

    <!-- Workflow Transitions -->
    <div class="flex flex-wrap items-center gap-3 mb-6">
        @can('issue', $purchaseOrder)
            <form method="POST" action="{{ route('counter.purchasing.orders.issue', [$counter, $purchaseOrder]) }}">
                @csrf
                <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Issue PO to Supplier</button>
            </form>
        @endcan

        @can('markInDelivery', $purchaseOrder)
            <form method="POST" action="{{ route('counter.purchasing.orders.in-delivery', [$counter, $purchaseOrder]) }}" class="flex items-center gap-2">
                @csrf
                <input type="text" name="delivery_reference" placeholder="Dispatch / tracking ref" class="cafe-input text-xs py-1.5">
                <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Mark In Delivery</button>
            </form>
        @endcan

        @can('cancel', $purchaseOrder)
            <form method="POST" action="{{ route('counter.purchasing.orders.cancel', [$counter, $purchaseOrder]) }}">
                @csrf
                <button type="submit" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400">Cancel PO</button>
            </form>
        @endcan
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 space-y-5">
            <x-table-card title="Ordered Line Items" :subtitle="'Subtotal ' . Money::format($purchaseOrder->subtotal_amount) . ' + Tax ' . Money::format($purchaseOrder->tax_amount)" :badge="'Total ' . $purchaseOrder->formatted_total" accent="indigo">
                <div class="cafe-table-scroll cafe-scroll">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                <th class="px-4 py-3 font-semibold">Ingredient</th>
                                <th class="px-4 py-3 font-semibold text-right">Ordered</th>
                                <th class="px-4 py-3 font-semibold text-right">Received</th>
                                <th class="px-4 py-3 font-semibold text-right">Remaining</th>
                                <th class="px-4 py-3 font-semibold text-right">Unit Cost</th>
                                <th class="px-4 py-3 font-semibold text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($purchaseOrder->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $item->ingredient?->sku }}</span>
                                        <span class="block font-semibold" style="color: var(--color-text)">{{ $item->ingredient?->name }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $item->quantity_ordered, 3) }} {{ $item->ingredient?->base_unit->shortLabel() }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-300">{{ number_format((float) $item->quantity_received, 3) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format($item->remainingQuantity(), 3) }}</td>
                                    <td class="px-4 py-3 text-right">{{ $item->formatted_unit_cost }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $item->formatted_line_total }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-table-card>

            @can('receiveGoods', $purchaseOrder)
                @php
                    $openItems = $purchaseOrder->items->filter(fn ($line) => $line->remainingQuantity() > 0)->values();
                @endphp
                @if($openItems->isNotEmpty())
                    <form method="POST" action="{{ route('counter.purchasing.orders.receive', [$counter, $purchaseOrder]) }}" class="cafe-card p-5 space-y-4">
                        @csrf
                        <div>
                            <h3 class="text-sm font-bold" style="color: var(--color-text)">Post Physical Goods Receipt</h3>
                            <p class="text-[11px]" style="color: var(--color-muted)">Stock balances and weighted-average unit costs update immediately upon posting</p>
                        </div>

                        <div class="space-y-3">
                            @foreach($openItems as $idx => $openLine)
                                <input type="hidden" name="lines[{{ $idx }}][purchase_order_item_id]" value="{{ $openLine->id }}">
                                <div class="grid sm:grid-cols-12 gap-2.5 items-center p-3 rounded-xl bg-black/3 dark:bg-white/4">
                                    <div class="sm:col-span-5">
                                        <p class="font-bold text-xs" style="color: var(--color-text)">{{ $openLine->ingredient?->name }}</p>
                                        <p class="text-[11px]" style="color: var(--color-muted)">Remaining: {{ number_format($openLine->remainingQuantity(), 3) }} {{ $openLine->ingredient?->base_unit->shortLabel() }}</p>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--color-muted)">Qty Received</label>
                                        <input type="number" name="lines[{{ $idx }}][quantity_received]" value="{{ $openLine->remainingQuantity() }}" min="0" max="{{ $openLine->remainingQuantity() }}" step="0.001" required class="cafe-input w-full text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--color-muted)">Rejected</label>
                                        <input type="number" name="lines[{{ $idx }}][quantity_rejected]" value="0" min="0" step="0.001" class="cafe-input w-full text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--color-muted)">Cost (c)</label>
                                        <input type="number" name="lines[{{ $idx }}][unit_cost]" value="{{ $openLine->unit_cost }}" min="0" step="1" class="cafe-input w-full text-xs">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <input type="text" name="delivery_note_number" placeholder="Supplier delivery note #" class="cafe-input w-full text-xs">
                            <input type="text" name="notes" placeholder="Inspection / condition notes" class="cafe-input w-full text-xs">
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Post Goods Receipt to Stock</button>
                        </div>
                    </form>
                @endif
            @endcan
        </div>

        <div class="xl:col-span-5 space-y-5">
            <x-table-card title="Goods Receipts History" :subtitle="$purchaseOrder->goodsReceipts->count() . ' deliveries posted'" badge="Audit Trail" accent="emerald">
                @if($purchaseOrder->goodsReceipts->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No goods received against this PO yet. Stock has not been increased.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($purchaseOrder->goodsReceipts as $receipt)
                            <div class="p-4 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-bold text-emerald-600 dark:text-emerald-300">{{ $receipt->receipt_code }}</span>
                                    <span class="font-bold">{{ $receipt->formatted_total_value }}</span>
                                </div>
                                <p class="text-[11px]" style="color: var(--color-muted)">
                                    Received by {{ $receipt->receiver?->name ?? 'Staff' }} on {{ $receipt->received_at->format('M d, Y g:i A') }}
                                    @if($receipt->delivery_note_number)
                                        &middot; DN: {{ $receipt->delivery_note_number }}
                                    @endif
                                </p>
                                <div class="text-[11px]" style="color: var(--color-body)">
                                    {{ $receipt->items->map(fn ($gi) => ($gi->ingredient?->name ?? 'Item') . ': +' . number_format((float) $gi->quantity_received, 2) . ' ' . ($gi->ingredient?->base_unit->shortLabel() ?? ''))->implode(' · ') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>

            <x-table-card title="Linked Supplier Invoices" :subtitle="$purchaseOrder->invoices->count() . ' invoices'" badge="AP" accent="cyan">
                @if($purchaseOrder->invoices->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No invoices recorded for this PO yet.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($purchaseOrder->invoices as $inv)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <a href="{{ route('counter.purchasing.invoices.show', [$counter, $inv]) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $inv->internal_code }} ({{ $inv->invoice_number }})</a>
                                    <span class="mt-1 inline-flex items-center gap-1.5 flex-wrap">
                                        <span class="{{ $inv->status->badgeClass() }}">{{ $inv->status->label() }}</span>
                                        <span class="text-[11px]" style="color: var(--color-muted)">Paid {{ $inv->formatted_paid }} / {{ $inv->formatted_total }}</span>
                                    </span>
                                </div>
                                <a href="{{ route('counter.purchasing.invoices.show', [$counter, $inv]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Open</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-counter.layouts.app>
