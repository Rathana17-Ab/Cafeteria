@use('App\Support\Money')
<x-admin.layouts.app :title="__('Financial Management')">
    <x-admin.page-header
        eyebrow="UNIVERSITY ACCOUNTING & SETTLEMENTS"
        title="Financial Overview & P&L"
        description="Review university counter P&L, channel collections, expenses, and vendor rent or commissions."
        tone="emerald"
        scope="University Ledger"
    >
        <x-slot:actions>
            <a href="{{ route('admin.finance.settlements.index') }}" class="btn-glow-primary text-xs">
                <span>Vendor Settlements</span>
            </a>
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
    @if($errors->any())
        <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="cafe-card p-4 mb-5">
        <form method="GET" action="{{ route('admin.finance.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">From</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="cafe-input text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">To</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="cafe-input text-xs">
            </div>
            @if(auth()->user()?->isSuperAdmin())
                <div>
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Ledger Scope</label>
                    <select name="scope" class="cafe-input text-xs">
                        <option value="university" @selected(request('scope') !== 'all')>University Transactions</option>
                        <option value="all" @selected(request('scope') === 'all')>All Platform (Audit)</option>
                    </select>
                </div>
            @endif
            <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Apply Period</button>
            <a href="{{ route('admin.finance.index') }}" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">Reset</a>
        </form>
    </div>

    <div class="kpi-grid !mb-5">
        <div class="kpi-card {{ $platformSummary['university_total_operating_profit_cents'] >= 0 ? 'kpi-card-emerald' : 'kpi-card-amber' }}">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">University Total Operating Profit</span><span class="kpi-caption">Owned counters + rent &amp; commission</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($platformSummary['university_total_operating_profit_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Owned Net Sales {{ Money::format($platformSummary['university_net_sales_cents']) }}</span></div>
        </div>

        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">University Vendor Income</span><span class="kpi-caption">Agreement rent + commission</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($platformSummary['university_commission_income_cents'] + $platformSummary['university_rent_income_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Comm {{ Money::format($platformSummary['university_commission_income_cents']) }}</span><span>Rent {{ Money::format($platformSummary['university_rent_income_cents']) }}</span></div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Vendor Net Sales (Not Uni Revenue)</span><span class="kpi-caption">Vendor-owned counter volume</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($platformSummary['vendor_net_sales_cents']) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Vendor Income {{ Money::format($platformSummary['vendor_remaining_income_cents']) }}</span></div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Open Vendor Settlements</span><span class="kpi-caption">Finalized unpaid obligations</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($openSettlementPayables) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Payable</span><span>Receivable {{ Money::format($openSettlementReceivables) }}</span></div>
        </div>
    </div>

    <div class="cafe-card p-5 mb-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-bold" style="color: var(--color-text)">Collections by Payment Channel ({{ $from->toDateString() }} to {{ $to->toDateString() }})</h2>
                <p class="text-[11px]" style="color: var(--color-muted)">Sandbox KHQR test checkouts are isolated from real Bakong KHQR bank confirmations.</p>
            </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl p-3 border border-black/8 dark:border-white/10">
                <div class="text-[11px] font-semibold" style="color: var(--color-muted)">Campus Wallet</div>
                <div class="text-base font-extrabold mt-0.5" style="color: var(--color-text)">{{ Money::format($platformSummary['wallet_collected_cents']) }}</div>
            </div>
            <div class="rounded-xl p-3 border border-emerald-500/25 bg-emerald-500/5">
                <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Real Bakong KHQR</div>
                <div class="text-base font-extrabold mt-0.5 text-emerald-700 dark:text-emerald-300">{{ Money::format($platformSummary['real_khqr_collected_cents']) }}</div>
            </div>
            <div class="rounded-xl p-3 border border-amber-500/25 bg-amber-500/5">
                <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-300">Sandbox KHQR (Simulated)</div>
                <div class="text-base font-extrabold mt-0.5 text-amber-700 dark:text-amber-300">{{ Money::format($platformSummary['sandbox_khqr_collected_cents']) }}</div>
            </div>
            <div class="rounded-xl p-3 border border-black/8 dark:border-white/10">
                <div class="text-[11px] font-semibold" style="color: var(--color-muted)">Counter Cash</div>
                <div class="text-base font-extrabold mt-0.5" style="color: var(--color-text)">{{ Money::format($platformSummary['cash_collected_cents']) }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 mb-5">
        <div class="xl:col-span-7 space-y-5">
            <x-table-card title="University-Owned Counters P&amp;L" subtitle="Net Sales − COGS − Operating Expenses" badge="University" accent="emerald">
                @if(empty($platformSummary['university_counters']))
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No university-owned counters found.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Counter</th>
                                    <th class="text-right">Net Sales</th>
                                    <th class="text-right">COGS</th>
                                    <th class="text-right">Expenses</th>
                                    <th class="text-right">Operating Profit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($platformSummary['university_counters'] as $row)
                                    <tr>
                                        <td class="font-semibold" style="color: var(--color-text)">
                                            <a href="{{ route('counter.finance.index', $row['counter_id']) }}" class="hover:underline">{{ $row['counter_name'] }}</a>
                                        </td>
                                        <td class="text-right">{{ Money::format($row['net_sales_cents']) }}</td>
                                        <td class="text-right">{{ Money::format($row['cogs_cents']) }}</td>
                                        <td class="text-right">{{ Money::format($row['operating_expenses_cents']) }}</td>
                                        <td class="text-right font-bold">{{ Money::format($row['operating_profit_cents']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>

            <x-table-card title="Vendor-Operated Counters Performance" subtitle="Vendor revenue kept separate; university recognizes rent &amp; commission" badge="Vendor Model" accent="indigo">
                @if(empty($platformSummary['vendor_counters']))
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No vendor-operated counters found.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Counter / Vendor</th>
                                    <th class="text-right">Vendor Net Sales</th>
                                    <th class="text-right">Commission</th>
                                    <th class="text-right">Fixed Rent</th>
                                    <th class="text-right">Vendor Net Income</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($platformSummary['vendor_counters'] as $row)
                                    <tr>
                                        <td>
                                            <div class="font-semibold" style="color: var(--color-text)">{{ $row['counter_name'] }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $row['vendor_name'] ?? 'Vendor' }}</div>
                                        </td>
                                        <td class="text-right">{{ Money::format($row['net_sales_cents']) }}</td>
                                        <td class="text-right">{{ Money::format($row['commission_cents']) }}</td>
                                        <td class="text-right">{{ Money::format($row['fixed_rent_cents']) }}</td>
                                        <td class="text-right font-bold">{{ Money::format($row['vendor_remaining_income_cents']) }}</td>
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
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h2 class="text-sm font-bold" style="color: var(--color-text)">Record University Expense</h2>
                        <p class="text-[11px]" style="color: var(--color-muted)">Post direct counter expenses or split shared costs evenly across stations.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.finance.expenses.store') }}" class="space-y-3 text-xs" data-expense-form>
                    @csrf
                    <input type="hidden" name="ownership_type" value="university_owned">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Allocation Mode</label>
                            <select name="allocation_method" class="cafe-input w-full text-xs" data-alloc-mode>
                                @foreach($allocationMethods as $method)
                                    <option value="{{ $method->value }}" @selected(old('allocation_method', 'direct') === $method->value)>{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Category</label>
                            <select name="expense_category_id" class="cafe-input w-full text-xs" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('expense_category_id') === $category->id)>{{ $category->name }} ({{ $category->code }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div data-alloc-direct>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Counter *</label>
                        <select name="counter_id" class="cafe-input w-full text-xs">
                            <option value="">Select university counter...</option>
                            @foreach($universityCounters as $counterOption)
                                <option value="{{ $counterOption->id }}" @selected((int) old('counter_id') === $counterOption->id)>{{ $counterOption->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($universityCounters->isNotEmpty())
                        <div data-alloc-split class="hidden">
                            <label class="block text-[11px] font-semibold mb-1.5" style="color: var(--color-muted)">Counters for Equal Split *</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach($universityCounters as $counterOption)
                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-black/10 dark:border-white/10 cursor-pointer hover:bg-black/5 dark:hover:bg-white/5">
                                        <input type="checkbox" name="counter_ids[]" value="{{ $counterOption->id }}" @checked(in_array($counterOption->id, array_map('intval', old('counter_ids', [])), true))>
                                        <span>{{ $counterOption->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Description / Title</label>
                        <input type="text" name="title" value="{{ old('title') }}" required class="cafe-input w-full text-xs" placeholder="e.g. Monthly Kitchen Utilities">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-semibold" style="color: var(--color-muted)">Amount (cents)</label>
                                <span class="text-[10.5px] font-semibold text-indigo-600 dark:text-indigo-400 tabular-nums" data-usd-preview></span>
                            </div>
                            <input type="number" name="amount" min="1" value="{{ old('amount') }}" required class="cafe-input w-full text-xs tabular-nums" placeholder="e.g. 5000 ($50)" data-cents-input>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Incurred On</label>
                            <input type="date" name="incurred_on" value="{{ old('incurred_on', now()->toDateString()) }}" required class="cafe-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Method</label>
                            <select name="payment_method" class="cafe-input w-full text-xs">
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash</option>
                                <option value="khqr">KHQR</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Supplier (optional)</label>
                            <select name="supplier_id" class="cafe-input w-full text-xs">
                                <option value="">None</option>
                                @foreach($universitySuppliers as $supplierOption)
                                    <option value="{{ $supplierOption->id }}">{{ $supplierOption->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reference No.</label>
                            <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="cafe-input w-full text-xs" placeholder="Optional">
                        </div>
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Record Expense</button>
                    </div>
                </form>
            </div>

            <div class="cafe-card p-5">
                <h2 class="text-sm font-bold mb-3" style="color: var(--color-text)">Add University Expense Category</h2>
                <form method="POST" action="{{ route('admin.finance.categories.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs items-end">
                    @csrf
                    <input type="hidden" name="ownership_type" value="university_owned">
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Code</label>
                        <input type="text" name="code" required class="cafe-input w-full text-xs" placeholder="UTIL_GAS">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Name</label>
                        <input type="text" name="name" required class="cafe-input w-full text-xs" placeholder="Cooking Gas">
                    </div>
                    <button type="submit" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">Add Category</button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-6">
            <x-table-card title="Recent University Expenses" :subtitle="$recentExpenses->count() . ' latest entries'" badge="Expenses" accent="amber">
                @if($recentExpenses->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No university expenses recorded yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Expense</th>
                                    <th>Counter / Scope</th>
                                    <th class="text-right">Amount</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentExpenses as $expense)
                                    <tr>
                                        <td>
                                            <div class="font-semibold" style="color: var(--color-text)">{{ $expense->title }}</div>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $expense->expense_code }} · {{ $expense->category?->name }} · {{ $expense->incurred_on->toDateString() }}</div>
                                        </td>
                                        <td>
                                            @if($expense->counter)
                                                {{ $expense->counter->name }}
                                            @elseif($expense->allocations->isNotEmpty())
                                                Split ({{ $expense->allocations->count() }} counters)
                                            @else
                                                Shared / Unallocated
                                            @endif
                                        </td>
                                        <td class="text-right font-bold tabular-nums">{{ Money::format($expense->amount) }}</td>
                                        <td><span class="{{ $expense->status->badgeClass() }}">{{ $expense->status->label() }}</span></td>
                                        <td class="text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                @if($expense->status === \App\Enums\ExpenseStatus::Recorded)
                                                    <form method="POST" action="{{ route('admin.finance.expenses.approve', $expense) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 hover:bg-emerald-500/20 transition-colors cursor-pointer">Approve</button>
                                                    </form>
                                                @endif
                                                @if($expense->status !== \App\Enums\ExpenseStatus::Void)
                                                    <form method="POST" action="{{ route('admin.finance.expenses.void', $expense) }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="reason" value="Voided by admin">
                                                        <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 hover:bg-rose-500/20 transition-colors cursor-pointer">Void</button>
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

        <div class="xl:col-span-6">
            <x-table-card title="Financial Ledger Audit Trail" :subtitle="$recentTransactions->count() . ' posted entries in period'" badge="Append-Only" accent="cyan">
                @if($recentTransactions->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No financial ledger entries in this date range.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Code / Description</th>
                                    <th>Category</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentTransactions as $tx)
                                    <tr>
                                        <td>
                                            <div class="font-semibold" style="color: var(--color-text)">
                                                {{ $tx->transaction_code }}
                                                @if($tx->is_sandbox)
                                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300">SANDBOX</span>
                                                @endif
                                            </div>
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
</x-admin.layouts.app>
