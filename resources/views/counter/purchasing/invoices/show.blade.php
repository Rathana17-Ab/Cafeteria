@use('App\Support\Money')
<x-counter.layouts.app :title="$supplierInvoice->internal_code" :counter="$counter">
    <x-admin.page-header
        :eyebrow="'SUPPLIER INVOICE · ' . $supplierInvoice->internal_code"
        :title="'Invoice #' . $supplierInvoice->invoice_number"
        description="Verify billed subtotal, tax, and record supplier payment settlements."
        tone="cyan"
        :badge="$supplierInvoice->status->label()"
        :badge-class="$supplierInvoice->status->badgeClass()"
    >
        <x-slot:meta>
            <span>Supplier: <strong>{{ $supplierInvoice->supplier?->name }}</strong></span>
            <span aria-hidden="true">&middot;</span>
            <span>Date: {{ $supplierInvoice->invoice_date->format('M d, Y') }}</span>
            @if($supplierInvoice->due_date)
                <span aria-hidden="true">&middot;</span>
                <span>Due: {{ $supplierInvoice->due_date->format('M d, Y') }}</span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('counter.purchasing.invoices.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">All Invoices</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">{{ session('error') }}</div>
    @endif

    <div class="kpi-grid !mb-6">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Invoice Total</span><span class="kpi-caption">Subtotal + tax</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ $supplierInvoice->formatted_total }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Gross</span><span>Tax {{ Money::format($supplierInvoice->tax_amount) }}</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Amount Paid</span><span class="kpi-caption">Settled to date</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ $supplierInvoice->formatted_paid }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Payments</span><span>{{ $supplierInvoice->payments->count() }} transactions</span></div>
        </div>
        <div class="kpi-card {{ $supplierInvoice->remainingBalanceCents() > 0 ? 'kpi-card-amber' : 'kpi-card-cyan' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Remaining Balance</span><span class="kpi-caption">Payable amount</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($supplierInvoice->remainingBalanceCents()) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip {{ $supplierInvoice->remainingBalanceCents() > 0 ? 'kpi-chip-amber' : 'kpi-chip-cyan' }}">Balance</span><span>{{ $supplierInvoice->status->label() }}</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-5">
            @can('recordPayment', $supplierInvoice)
                <form method="POST" action="{{ route('counter.purchasing.invoices.pay', [$counter, $supplierInvoice]) }}" class="cafe-card p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold" style="color: var(--color-text)">Record Payment</h3>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Payment Amount (cents) *</label>
                        <input type="number" name="amount" value="{{ old('amount', $supplierInvoice->remainingBalanceCents()) }}" min="1" max="{{ $supplierInvoice->remainingBalanceCents() }}" required class="cafe-input w-full text-xs">
                        @error('amount') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Method *</label>
                        <select name="payment_method" required class="cafe-input w-full text-xs">
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reference / Transfer ID</label>
                        <input type="text" name="reference_no" value="{{ old('reference_no') }}" placeholder="e.g. WIRE-9921" class="cafe-input w-full text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Notes</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" class="cafe-input w-full text-xs">
                    </div>
                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold w-full">Post Payment</button>
                </form>
            @else
                <div class="cafe-card p-5 text-xs" style="color: var(--color-muted)">
                    No further payments can be posted on this invoice, or manager approval is required.
                </div>
            @endcan
        </div>

        <div class="xl:col-span-7">
            <x-table-card title="Immutable Payment History" :subtitle="$supplierInvoice->payments->count() . ' recorded payments'" badge="Audit Ledger" accent="emerald">
                @if($supplierInvoice->payments->isEmpty())
                    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No payments recorded yet.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 text-[11px] uppercase" style="color: var(--color-muted)">
                                    <th class="px-4 py-3 font-semibold">Payment Code</th>
                                    <th class="px-4 py-3 font-semibold">Method &amp; Ref</th>
                                    <th class="px-4 py-3 font-semibold">Recorded By</th>
                                    <th class="px-4 py-3 font-semibold text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($supplierInvoice->payments as $payment)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-300">{{ $payment->payment_code }}</span>
                                            <span class="block text-[11px]" style="color: var(--color-muted)">{{ $payment->paid_at->format('M d, Y g:i A') }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="font-semibold">{{ $payment->payment_method->label() }}</span>
                                            @if($payment->reference_no)
                                                <span class="block font-mono text-[11px]" style="color: var(--color-muted)">{{ $payment->reference_no }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">{{ $payment->recorder?->name ?? 'Manager' }}</td>
                                        <td class="px-4 py-3 text-right font-bold">{{ $payment->formatted_amount }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-counter.layouts.app>
