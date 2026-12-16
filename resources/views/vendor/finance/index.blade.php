@use('App\Support\Money')
<x-vendor.layouts.app :vendor="$vendor" :title="$vendor->name . ' — Finance'">
    <x-admin.page-header
        eyebrow="TENANT-ISOLATED P&L"
        :title="$vendor->name . ' Financials'"
        description="Track sales, COGS, operating expenses, university charges, and settlement balances."
        tone="emerald"
    >
        <x-slot:actions>
            <form method="GET" action="{{ route('vendor.finance.index', $vendor) }}" class="flex flex-wrap items-end gap-2 text-xs">
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="cafe-input text-xs">
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="cafe-input text-xs">
                <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Apply</button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="kpi-grid !mb-5">
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Vendor Net Sales</span><span class="kpi-caption">Selected period</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($vendorSummary['net_sales_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">COGS {{ Money::format($vendorSummary['cogs_cents']) }}</span><span>OpEx {{ Money::format($vendorSummary['operating_expenses_cents']) }}</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">University Charges</span><span class="kpi-caption">Rent + Commission</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($vendorSummary['commission_cents'] + $vendorSummary['fixed_rent_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Comm {{ Money::format($vendorSummary['commission_cents']) }}</span><span>Rent {{ Money::format($vendorSummary['fixed_rent_cents']) }}</span></div>
        </div>
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Remaining Business Income</span><span class="kpi-caption">After COGS, OpEx &amp; Uni fees</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($vendorSummary['remaining_business_income_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Vendor Net</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Open Settlement Balance</span><span class="kpi-caption">Finalized statements</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($outstandingBalances['payable_to_vendor_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Payable to You</span><span>Due to Uni {{ Money::format($outstandingBalances['receivable_from_vendor_cents']) }}</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 mb-5">
        <div class="xl:col-span-7 space-y-5">
            <x-table-card title="Counter P&amp;L Breakdown" :subtitle="count($vendorSummary['counters']) . ' vendor counters'" badge="By Station" accent="indigo">
                @if(empty($vendorSummary['counters']))
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No counters assigned to this vendor.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Counter</th>
                                    <th class="text-right">Net Sales</th>
                                    <th class="text-right">COGS + OpEx</th>
                                    <th class="text-right">Uni Charges</th>
                                    <th class="text-right">Vendor Income</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vendorSummary['counters'] as $row)
                                    <tr>
                                        <td class="font-semibold" style="color: var(--color-text)">{{ $row['counter_name'] }}</td>
                                        <td class="text-right">{{ Money::format($row['net_sales_cents']) }}</td>
                                        <td class="text-right">{{ Money::format($row['cogs_cents'] + $row['operating_expenses_cents']) }}</td>
                                        <td class="text-right">{{ Money::format($row['university_charges_cents']) }}</td>
                                        <td class="text-right font-bold">{{ Money::format($row['vendor_remaining_income_cents']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>

            <x-table-card title="Settlement Statements" :subtitle="$settlements->count() . ' statements'" badge="Statements" accent="emerald">
                @if($settlements->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No settlement statements generated for {{ $vendor->name }} yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Statement</th>
                                    <th>Period</th>
                                    <th class="text-right">Net Settlement</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($settlements as $settlement)
                                    <tr>
                                        <td>
                                            <a href="{{ route('vendor.finance.settlements.show', [$vendor, $settlement]) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">{{ $settlement->settlement_code }}</a>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $settlement->counter?->name }}</div>
                                        </td>
                                        <td>{{ $settlement->period_start->toDateString() }} → {{ $settlement->period_end->toDateString() }}</td>
                                        <td class="text-right font-bold">{{ Money::format(abs($settlement->net_settlement_amount)) }}</td>
                                        <td><span class="{{ $settlement->status->badgeClass() }}">{{ $settlement->status->label() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5 space-y-5">
            <div class="cafe-card p-5">
                <h2 class="text-sm font-bold mb-3" style="color: var(--color-text)">Record Vendor Operating Expense</h2>
                <form method="POST" action="{{ route('vendor.finance.expenses.store', $vendor) }}" class="space-y-3 text-xs" data-expense-form>
                    @csrf
                    <input type="hidden" name="ownership_type" value="vendor_operated">
                    <input type="hidden" name="vendor_id" value="{{ $vendor->id }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Allocation</label>
                            <select name="allocation_method" class="cafe-input w-full text-xs" data-alloc-mode>
                                @foreach($allocationMethods as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Category</label>
                            <select name="expense_category_id" class="cafe-input w-full text-xs" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div data-alloc-direct>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Counter *</label>
                        <select name="counter_id" class="cafe-input w-full text-xs">
                            <option value="">Select counter...</option>
                            @foreach($vendorCounters as $counterOption)
                                <option value="{{ $counterOption->id }}">{{ $counterOption->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($vendorCounters->count() > 1)
                        <div data-alloc-split class="hidden">
                            <label class="block text-[11px] font-semibold mb-1.5" style="color: var(--color-muted)">Counters for Equal Split *</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach($vendorCounters as $counterOption)
                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-black/10 dark:border-white/10 cursor-pointer hover:bg-black/5 dark:hover:bg-white/5">
                                        <input type="checkbox" name="counter_ids[]" value="{{ $counterOption->id }}">
                                        <span>{{ $counterOption->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Description</label>
                        <input type="text" name="title" required class="cafe-input w-full text-xs" placeholder="e.g. Monthly Packaging Supplies">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-semibold" style="color: var(--color-muted)">Amount (cents)</label>
                                <span class="text-[10.5px] font-semibold text-indigo-600 dark:text-indigo-400 tabular-nums" data-usd-preview></span>
                            </div>
                            <input type="number" name="amount" min="1" required class="cafe-input w-full text-xs tabular-nums" placeholder="e.g. 2500" data-cents-input>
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
                            @foreach($vendorSuppliers as $supplierOption)
                                <option value="{{ $supplierOption->id }}">{{ $supplierOption->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Record Expense</button>
                </form>
            </div>

            <div class="cafe-card p-5">
                <h2 class="text-sm font-bold mb-3" style="color: var(--color-text)">Add Vendor Expense Category</h2>
                <form method="POST" action="{{ route('vendor.finance.categories.store', $vendor) }}" class="grid grid-cols-3 gap-2 text-xs items-end">
                    @csrf
                    <input type="text" name="code" required class="cafe-input text-xs" placeholder="CODE">
                    <input type="text" name="name" required class="cafe-input text-xs" placeholder="Category Name">
                    <button type="submit" class="btn-ghost rounded-full px-3 py-2 text-xs font-semibold">Add</button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-6">
            <x-table-card title="Recent Vendor Expenses" :subtitle="$recentExpenses->count() . ' expenses'" badge="OpEx" accent="amber">
                @if($recentExpenses->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No expenses recorded yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Expense</th>
                                    <th class="text-right">Amount</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentExpenses as $expense)
                                    <tr>
                                        <td>
                                            <div class="font-semibold">{{ $expense->title }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $expense->expense_code }} · {{ $expense->counter?->name ?? 'Allocated' }}</div>
                                        </td>
                                        <td class="text-right font-bold tabular-nums">{{ Money::format($expense->amount) }}</td>
                                        <td><span class="{{ $expense->status->badgeClass() }}">{{ $expense->status->label() }}</span></td>
                                        <td class="text-right">
                                            @if($expense->status !== \App\Enums\ExpenseStatus::Void)
                                                <form method="POST" action="{{ route('vendor.finance.expenses.void', [$vendor, $expense]) }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="reason" value="Voided by vendor owner">
                                                    <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 hover:bg-rose-500/20 transition-colors cursor-pointer">Void</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-6">
            <x-table-card title="Vendor Ledger History" :subtitle="$recentTransactions->count() . ' transactions'" badge="Audit" accent="cyan">
                @if($recentTransactions->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No financial transactions posted in this period.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Transaction</th>
                                    <th>Category</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentTransactions as $tx)
                                    <tr>
                                        <td>
                                            <div class="font-semibold">{{ $tx->transaction_code }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $tx->description }}</div>
                                        </td>
                                        <td>{{ $tx->category->label() }}</td>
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
            document.querySelectorAll('[data-expense-form]').forEach((form) => {
                const modeSelect = form.querySelector('[data-alloc-mode]');
                const directWrap = form.querySelector('[data-alloc-direct]');
                const splitWrap = form.querySelector('[data-alloc-split]');
                const syncAlloc = () => {
                    if (!modeSelect) return;
                    const isDirect = modeSelect.value === 'direct';
                    if (directWrap) directWrap.classList.toggle('hidden', !isDirect);
                    if (splitWrap) splitWrap.classList.toggle('hidden', isDirect);
                };
                if (modeSelect) {
                    modeSelect.addEventListener('change', syncAlloc);
                    syncAlloc();
                }

                const centsInp = form.querySelector('[data-cents-input]');
                const preview = form.querySelector('[data-usd-preview]');
                const syncUsd = () => {
                    if (!centsInp || !preview) return;
                    const val = parseInt(centsInp.value || '0', 10);
                    preview.textContent = val > 0 ? ('$' + (val / 100).toFixed(2)) : '';
                };
                if (centsInp) {
                    centsInp.addEventListener('input', syncUsd);
                    syncUsd();
                }
            });
        })();
    </script>
</x-vendor.layouts.app>
