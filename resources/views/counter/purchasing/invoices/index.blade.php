@use('App\Support\Money')
<x-counter.layouts.app :title="__('Supplier Invoices & AP')" :counter="$counter">
    <x-admin.page-header
        eyebrow="ACCOUNTS PAYABLE"
        :title="$counter->name . ' Supplier Invoices'"
        description="Record vendor invoices, verify billed quantities, and settle outstanding payables."
        tone="cyan"
        :scope="'Outstanding AP · ' . Money::format($unpaidBalanceCents)"
    >
        <x-slot:actions>
            <a href="{{ route('counter.purchasing.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Purchasing</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">{{ session('error') }}</div>
    @endif

    @if($canCreateInvoice)
        <form method="POST" action="{{ route('counter.purchasing.invoices.store', $counter) }}" class="cafe-card p-5 mb-6 space-y-3">
            @csrf
            <h3 class="text-sm font-bold" style="color: var(--color-text)">Record Supplier Invoice</h3>
            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Supplier *</label>
                    <select name="supplier_id" required class="cafe-input w-full text-xs">
                        <option value="">-- Select Supplier --</option>
                        @foreach($activeSuppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->supplier_code }} &middot; {{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Purchase Order (optional)</label>
                    <select name="purchase_order_id" class="cafe-input w-full text-xs">
                        <option value="">-- None --</option>
                        @foreach($recentOrders as $orderOption)
                            <option value="{{ $orderOption->id }}">{{ $orderOption->po_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Vendor Invoice # *</label>
                    <input type="text" name="invoice_number" value="{{ old('invoice_number') }}" required placeholder="e.g. SUP-INV-2026-88" class="cafe-input w-full text-xs">
                    @error('invoice_number') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Invoice Date *</label>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', today()->toDateString()) }}" required class="cafe-input w-full text-xs">
                </div>
            </div>
            <div class="grid sm:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Subtotal (cents) *</label>
                    <input type="number" name="subtotal_amount" value="{{ old('subtotal_amount', 0) }}" min="0" step="1" required class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Tax (cents)</label>
                    <input type="number" name="tax_amount" value="{{ old('tax_amount', 0) }}" min="0" step="1" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Due Date (optional)</label>
                    <input type="date" name="due_date" value="{{ old('due_date') }}" class="cafe-input w-full text-xs">
                </div>
                <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full">Record Invoice</button>
            </div>
        </form>
    @endif

    <x-table-card title="Invoices Ledger" :subtitle="$invoices->total() . ' supplier invoices'" :badge="$counter->name" accent="indigo">
        @if($invoices->isEmpty())
            <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No supplier invoices recorded for this counter yet.</div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                            <th class="px-4 py-3 font-semibold">Internal / Invoice #</th>
                            <th class="px-4 py-3 font-semibold">Supplier</th>
                            <th class="px-4 py-3 font-semibold text-right">Total</th>
                            <th class="px-4 py-3 font-semibold text-right">Paid</th>
                            <th class="px-4 py-3 font-semibold text-right">Remaining</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($invoices as $invoice)
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('counter.purchasing.invoices.show', [$counter, $invoice]) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $invoice->internal_code }}</a>
                                    <span class="block text-[11px]" style="color: var(--color-muted)">#{{ $invoice->invoice_number }} &middot; Due {{ $invoice->due_date?->format('M d, Y') ?? '—' }}</span>
                                </td>
                                <td class="px-4 py-3">{{ $invoice->supplier?->name }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $invoice->formatted_total }}</td>
                                <td class="px-4 py-3 text-right text-emerald-600 dark:text-emerald-300 font-semibold">{{ $invoice->formatted_paid }}</td>
                                <td class="px-4 py-3 text-right font-bold">{{ Money::format($invoice->remainingBalanceCents()) }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('counter.purchasing.invoices.show', [$counter, $invoice]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Pay / Inspect</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($invoices->hasPages())
                <div class="p-4 border-t border-black/10 dark:border-white/10">{{ $invoices->links() }}</div>
            @endif
        @endif
    </x-table-card>
</x-counter.layouts.app>
