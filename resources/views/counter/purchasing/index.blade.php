@use('App\Enums\PurchaseRequestStatus')
@use('App\Support\Money')
<x-counter.layouts.app :title="__('Station Purchasing')" :counter="$counter">
    <x-admin.page-header
        :eyebrow="($counter->isVendorOperated() ? ($counter->vendor?->name ?? 'Vendor Counter') : 'University Counter') . ' · Procurement'"
        :title="$counter->name . ' Purchasing'"
        description="Submit purchase requests, track supplier purchase orders, receive goods, and manage AP."
        tone="cyan"
        scope="Station Procurement"
    >
        <x-slot:actions>
            <a href="{{ route('counter.purchasing.invoices.index', $counter) }}" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold">Supplier Invoices &amp; AP</a>
            <a href="{{ route('counter.inventory.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Stock Ledger</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">{{ session('error') }}</div>
    @endif

    <div class="kpi-grid !mb-5">
        <div class="kpi-card {{ $summary['pending_requests'] > 0 ? 'kpi-card-amber' : 'kpi-card-indigo' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Pending Requests</span><span class="kpi-caption">Awaiting approval</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['pending_requests']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip {{ $summary['pending_requests'] > 0 ? 'kpi-chip-amber' : 'kpi-chip-indigo' }}">Requests</span><span>PR queue</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Open Purchase Orders</span><span class="kpi-caption">Awaiting delivery/receipt</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['active_pos']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Orders</span><span>No stock until GRN</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Goods Receipts</span><span class="kpi-caption">Verified deliveries</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ number_format($summary['receipts_count']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Posted</span><span>Stock updated</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Unpaid AP Balance</span><span class="kpi-caption">Supplier invoices owed</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['unpaid_ap_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Payables</span><span>Station balance</span></div>
        </div>
    </div>

    <!-- Creation Panels -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
        @if($canCreateRequest)
            <form method="POST" action="{{ route('counter.purchasing.requests.store', $counter) }}" class="cafe-card p-5 space-y-3">
                @csrf
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">New Purchase Request</h3>
                        <p class="text-[11px]" style="color: var(--color-muted)">Request replenishment for manager approval (adds zero stock)</p>
                    </div>
                    <button type="button" data-add-line="pr-lines" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">+ Add Line</button>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Preferred Supplier (optional)</label>
                        <select name="supplier_id" class="cafe-input w-full text-xs">
                            <option value="">-- Any Approved Supplier --</option>
                            @foreach($activeSuppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->supplier_code }} &middot; {{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Needed By</label>
                        <input type="date" name="needed_by_date" class="cafe-input w-full text-xs">
                    </div>
                </div>

                <div id="pr-lines" class="space-y-2">
                    <div class="line-row grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-6">
                            <select name="lines[0][ingredient_id]" required class="cafe-input w-full text-xs">
                                <option value="">-- Ingredient --</option>
                                @foreach($ownerIngredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->sku }} &middot; {{ $ing->name }} ({{ $ing->base_unit->shortLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="lines[0][quantity_requested]" min="0.001" step="0.001" required placeholder="Qty" class="cafe-input w-full text-xs">
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="lines[0][estimated_unit_cost]" min="0" step="1" placeholder="Est. cents" class="cafe-input w-full text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 items-center justify-between pt-1">
                    <input type="text" name="justification" placeholder="Justification / note" class="cafe-input flex-1 w-full text-xs">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold shrink-0 cursor-pointer" style="color: var(--color-text)">
                        <input type="checkbox" name="submit_immediately" value="1" checked class="rounded border-gray-300 text-indigo-600">
                        <span>Submit Now</span>
                    </label>
                    <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold shrink-0">Save Request</button>
                </div>
            </form>
        @endif

        @if($canManagePurchasing)
            <form method="POST" action="{{ route('counter.purchasing.orders.store', $counter) }}" class="cafe-card p-5 space-y-3">
                @csrf
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold" style="color: var(--color-text)">Direct Purchase Order</h3>
                        <p class="text-[11px]" style="color: var(--color-muted)">Issue PO directly to an active supplier (stock waits for GRN)</p>
                    </div>
                    <button type="button" data-add-line="po-lines" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">+ Add Line</button>
                </div>

                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Supplier *</label>
                        <select name="supplier_id" required class="cafe-input w-full text-xs">
                            <option value="">-- Select Supplier --</option>
                            @foreach($activeSuppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->supplier_code }} &middot; {{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Tax (cents)</label>
                        <input type="number" name="tax_amount" value="0" min="0" step="1" class="cafe-input w-full text-xs">
                    </div>
                </div>

                <div id="po-lines" class="space-y-2">
                    <div class="line-row grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-6">
                            <select name="lines[0][ingredient_id]" required class="cafe-input w-full text-xs">
                                <option value="">-- Ingredient --</option>
                                @foreach($ownerIngredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->sku }} &middot; {{ $ing->name }} ({{ $ing->base_unit->shortLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="lines[0][quantity_ordered]" min="0.001" step="0.001" required placeholder="Qty" class="cafe-input w-full text-xs">
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="lines[0][unit_cost]" min="0" step="1" placeholder="Cost (cents)" class="cafe-input w-full text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 items-center justify-between pt-1">
                    <input type="date" name="expected_delivery_date" class="cafe-input w-full sm:w-40 text-xs">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold shrink-0 cursor-pointer" style="color: var(--color-text)">
                        <input type="checkbox" name="issue_immediately" value="1" checked class="rounded border-gray-300 text-indigo-600">
                        <span>Issue Immediately</span>
                    </label>
                    <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold shrink-0">Create PO</button>
                </div>
            </form>
        @endif
    </div>

    <!-- Purchase Requests Table -->
    <div class="mb-6">
        <x-table-card title="Purchase Requests" :subtitle="$purchaseRequests->count() . ' latest requests'" :badge="$summary['pending_requests'] . ' pending'" accent="amber">
            @if($purchaseRequests->isEmpty())
                <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No purchase requests yet.</div>
            @else
                <div class="cafe-table-scroll cafe-scroll">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                <th class="px-4 py-3 font-semibold">Code &amp; Requester</th>
                                <th class="px-4 py-3 font-semibold">Items</th>
                                <th class="px-4 py-3 font-semibold text-right">Est. Total</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Workflow Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6 dark:divide-white/8">
                            @foreach($purchaseRequests as $pr)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $pr->request_code }}</span>
                                        <span class="block text-[11px]" style="color: var(--color-muted)">{{ $pr->requester?->name ?? 'Staff' }} &middot; {{ $pr->supplier?->name ?? 'No supplier pinned' }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $pr->items->map(fn ($line) => ($line->ingredient?->name ?? 'Item') . ' (' . number_format((float) $line->quantity_requested, 1) . ')')->implode(', ') }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $pr->formatted_estimated_total }}</td>
                                    <td class="px-4 py-3">
                                        <span class="{{ $pr->status->badgeClass() }}">{{ $pr->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            @can('submit', $pr)
                                                <form method="POST" action="{{ route('counter.purchasing.requests.submit', [$counter, $pr]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Submit</button>
                                                </form>
                                            @endcan
                                            @can('approve', $pr)
                                                <form method="POST" action="{{ route('counter.purchasing.requests.approve', [$counter, $pr]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Approve</button>
                                                </form>
                                                <form method="POST" action="{{ route('counter.purchasing.requests.reject', [$counter, $pr]) }}" class="inline-flex items-center gap-1">
                                                    @csrf
                                                    <input type="text" name="reason" required placeholder="Reject reason" class="cafe-input w-28 text-[11px] py-1">
                                                    <button type="submit" class="btn-ghost rounded-full px-2.5 py-1 text-[11px] font-semibold text-rose-600">Reject</button>
                                                </form>
                                            @endcan
                                            @if($pr->status === PurchaseRequestStatus::Approved && $canManagePurchasing && $activeSuppliers->isNotEmpty())
                                                <form method="POST" action="{{ route('counter.purchasing.requests.convert', [$counter, $pr]) }}" class="inline-flex items-center gap-1">
                                                    @csrf
                                                    <select name="supplier_id" required class="cafe-input text-[11px] py-1">
                                                        @foreach($activeSuppliers as $supplier)
                                                            <option value="{{ $supplier->id }}" @selected($pr->supplier_id === $supplier->id)>{{ $supplier->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn-cafe rounded-full px-3 py-1 text-[11px] font-semibold">Convert to PO</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-table-card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-8">
            <x-table-card title="Purchase Orders" :subtitle="$purchaseOrders->total() . ' total orders'" :badge="$counter->name" accent="indigo">
                @if($purchaseOrders->isEmpty())
                    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No purchase orders created yet.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                    <th class="px-4 py-3 font-semibold">PO Number &amp; Supplier</th>
                                    <th class="px-4 py-3 font-semibold text-right">Lines / GRNs</th>
                                    <th class="px-4 py-3 font-semibold text-right">Total</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($purchaseOrders as $order)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('counter.purchasing.orders.show', [$counter, $order]) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $order->po_number }}</a>
                                            <span class="block text-[11px]" style="color: var(--color-muted)">{{ $order->supplier?->name }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono">{{ $order->items_count }} / {{ $order->goods_receipts_count }}</td>
                                        <td class="px-4 py-3 text-right font-bold">{{ $order->formatted_total }}</td>
                                        <td class="px-4 py-3">
                                            <span class="{{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('counter.purchasing.orders.show', [$counter, $order]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Manage / Receive</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($purchaseOrders->hasPages())
                        <div class="p-4 border-t border-black/10 dark:border-white/10">{{ $purchaseOrders->links() }}</div>
                    @endif
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-4">
            <x-table-card title="Recent Goods Receipts" subtitle="Posted physical deliveries" :badge="$recentReceipts->count() . ' recent'" accent="emerald">
                @if($recentReceipts->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No deliveries received yet.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($recentReceipts as $grn)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-mono font-bold text-emerald-600 dark:text-emerald-300">{{ $grn->receipt_code }}</span>
                                    <p class="font-semibold truncate" style="color: var(--color-text)">{{ $grn->purchaseOrder?->po_number }} &middot; {{ $grn->supplier?->name }}</p>
                                    <p class="text-[11px]" style="color: var(--color-muted)">By {{ $grn->receiver?->name ?? 'Staff' }} &middot; {{ $grn->received_at->format('M d, g:i A') }}</p>
                                </div>
                                <span class="font-bold shrink-0">{{ $grn->formatted_total_value }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-add-line]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-add-line');
                const container = document.getElementById(targetId);
                if (!container) return;
                const index = container.querySelectorAll('.line-row').length;
                const template = container.querySelector('.line-row');
                if (!template) return;
                const clone = template.cloneNode(true);
                clone.querySelectorAll('select, input').forEach((el) => {
                    el.name = el.name.replace(/lines\[\d+\]/, `lines[${index}]`);
                    if (el.tagName === 'SELECT') el.selectedIndex = 0;
                    else el.value = '';
                });
                container.appendChild(clone);
            });
        });
    </script>
</x-counter.layouts.app>
