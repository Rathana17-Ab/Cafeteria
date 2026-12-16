@use('App\Support\Money')
<x-counter.layouts.app :counter="$counter" :title="$counter->name . ' — Finance'">
    <x-admin.page-header
        :eyebrow="($summary['ownership_type'] === \App\Enums\CounterOwnershipType::VendorOperated) ? 'Vendor-Operated Counter P&L' : 'University-Owned Counter P&L'"
        :title="$counter->name . ' Financials'"
        description="Track net sales, payment channels, COGS, operating expenses, and station financial ledger."
        tone="emerald"
    >
        <x-slot:actions>
            <form method="GET" action="{{ route('counter.finance.index', $counter) }}" class="flex flex-wrap items-end gap-2 text-xs">
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="cafe-input text-xs">
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="cafe-input text-xs">
                <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Apply</button>
            </form>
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

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Net Sales</span><span class="kpi-caption">{{ $summary['orders_count'] }} active paid orders</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['net_sales_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Gross {{ Money::format($summary['gross_sales_cents']) }}</span><span>Refunds {{ Money::format($summary['refunds_cents']) }}</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">COGS &amp; Expenses</span><span class="kpi-caption">Inventory &amp; operating spend</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['cogs_cents'] + $summary['operating_expenses_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">COGS {{ Money::format($summary['cogs_cents']) }}</span><span>OpEx {{ Money::format($summary['operating_expenses_cents']) }}</span></div>
        </div>
        <div class="kpi-card {{ $summary['operating_profit_cents'] >= 0 ? 'kpi-card-emerald' : 'kpi-card-amber' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Counter Operating Profit</span><span class="kpi-caption">Before agreement charges</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['operating_profit_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Margin</span><span>Waste {{ Money::format($summary['inventory_loss_cents']) }}</span></div>
        </div>
        @if($summary['ownership_type'] === \App\Enums\CounterOwnershipType::VendorOperated)
            <div class="kpi-card kpi-card-cyan">
                <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Vendor Remaining Income</span><span class="kpi-caption">After rent &amp; commission</span></div></div>
                <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['vendor_remaining_income_cents']) }}</div></div>
                <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Uni Fees {{ Money::format($summary['university_charges_cents']) }}</span></div>
            </div>
        @else
            <div class="kpi-card kpi-card-cyan">
                <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Real KHQR + Wallet</span><span class="kpi-caption">Digital collections</span></div></div>
                <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($summary['khqr_real_collected_cents'] + $summary['wallet_collected_cents']) }}</div></div>
                <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Sandbox {{ Money::format($summary['khqr_sandbox_collected_cents']) }}</span><span>Cash {{ Money::format($summary['cash_collected_cents']) }}</span></div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 mb-5">
        <div class="xl:col-span-7">
            <x-table-card title="Counter Expenses" :subtitle="$expenses->total() . ' expenses in period'" badge="OpEx" accent="amber">
                @if($expenses->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No expenses recorded for this period.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Expense</th>
                                    <th class="text-right">Amount</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($expenses as $expense)
                                    <tr>
                                        <td>
                                            <div class="font-semibold">{{ $expense->title }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $expense->expense_code }} · {{ $expense->category?->name }} · {{ $expense->incurred_on->toDateString() }}</div>
                                        </td>
                                        <td class="text-right font-bold tabular-nums">{{ Money::format($expense->amount) }}</td>
                                        <td><span class="{{ $expense->status->badgeClass() }}">{{ $expense->status->label() }}</span></td>
                                        <td class="text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                @can('approve', $expense)
                                                    @if($expense->status === \App\Enums\ExpenseStatus::Recorded)
                                                        <form method="POST" action="{{ route('counter.finance.expenses.approve', [$counter, $expense]) }}" class="inline">
                                                            @csrf
                                                            <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 hover:bg-emerald-500/20 transition-colors cursor-pointer">Approve</button>
                                                        </form>
                                                    @endif
                                                @endcan
                                                @can('void', $expense)
                                                    @if($expense->status !== \App\Enums\ExpenseStatus::Void)
                                                        <form method="POST" action="{{ route('counter.finance.expenses.void', [$counter, $expense]) }}" class="inline">
                                                            @csrf
                                                            <input type="hidden" name="reason" value="Voided from counter hub">
                                                            <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 hover:bg-rose-500/20 transition-colors cursor-pointer">Void</button>
                                                        </form>
                                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-black/8 dark:border-white/10">
                        {{ $expenses->links() }}
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5 space-y-5">
            @if($canManageExpenses)
                <div class="cafe-card p-5">
                    <h2 class="text-sm font-bold mb-3" style="color: var(--color-text)">Record Direct Counter Expense</h2>
                    <form method="POST" action="{{ route('counter.finance.expenses.store', $counter) }}" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Category</label>
                            <select name="expense_category_id" class="cafe-input w-full text-xs" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Description</label>
                            <input type="text" name="title" required class="cafe-input w-full text-xs">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-[11px] font-semibold" style="color: var(--color-muted)">Amount (cents)</label>
                                    <span class="text-[10.5px] font-semibold text-indigo-600 dark:text-indigo-400 tabular-nums" data-counter-usd-preview></span>
                                </div>
                                <input type="number" name="amount" min="1" required class="cafe-input w-full text-xs tabular-nums" placeholder="e.g. 1500" data-counter-cents-input>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Date</label>
                                <input type="date" name="incurred_on" value="{{ now()->toDateString() }}" required class="cafe-input w-full text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Method</label>
                                <select name="payment_method" class="cafe-input w-full text-xs">
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank</option>
                                    <option value="khqr">KHQR</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Supplier (optional)</label>
                            <select name="supplier_id" class="cafe-input w-full text-xs">
                                <option value="">None</option>
                                @foreach($ownerSuppliers as $supplierOption)
                                    <option value="{{ $supplierOption->id }}">{{ $supplierOption->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Record Expense</button>
                    </form>
                </div>
            @endif

            <x-table-card title="Counter Financial Ledger" :subtitle="$transactions->count() . ' posted entries'" badge="Audit" accent="cyan">
                @if($transactions->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No ledger transactions in this period.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Entry</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transactions as $tx)
                                    <tr>
                                        <td>
                                            <div class="font-semibold">{{ $tx->transaction_code }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $tx->category->label() }}</div>
                                        </td>
                                        <td class="text-right font-bold">{{ $tx->direction === \App\Enums\FinancialDirection::Outflow ? '−' : '+' }}{{ Money::format($tx->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>

    <script>
        (function () {
            const centsInp = document.querySelector('[data-counter-cents-input]');
            const preview = document.querySelector('[data-counter-usd-preview]');
            if (centsInp && preview) {
                const syncUsd = () => {
                    const val = parseInt(centsInp.value || '0', 10);
                    preview.textContent = val > 0 ? ('$' + (val / 100).toFixed(2)) : '';
                };
                centsInp.addEventListener('input', syncUsd);
                syncUsd();
            }
        })();
    </script>
</x-counter.layouts.app>
