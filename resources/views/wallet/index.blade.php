<x-layouts.public :title="__('Wallet')">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Wallet</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">Campus wallet</h1>
            <p class="text-sm text-[var(--app-ink-2)] mt-1">Prepaid campus balance, top-ups, Bite Points, and full order ledger.</p>
        </div>
        <a href="{{ route('menu.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
            <span aria-hidden="true">&larr;</span>
            <span>Back to menu</span>
        </a>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="student-glass-card rounded-2xl p-5 sm:p-6">
            <p class="text-xs font-bold uppercase tracking-wider text-[var(--app-ink-3)]">Current Balance</p>
            <p class="text-3xl font-extrabold text-[var(--app-ink)] mt-2 tabular-nums">
                {{ \App\Support\Money::format($balance) }}
            </p>
            <p class="text-xs font-semibold text-[#FF6B00] mt-1 tabular-nums">{{ \App\Support\Money::formatKhr($balance) }}</p>
        </div>

        <div class="student-glass-card rounded-2xl p-5 sm:p-6">
            <p class="text-xs font-bold uppercase tracking-wider text-[var(--app-ink-3)]">Money In</p>
            <p class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-2 tabular-nums">
                {{ \App\Support\Money::format($credited) }}
            </p>
            <p class="text-xs text-[var(--app-ink-2)] mt-1">Total credited &amp; refunds</p>
        </div>

        <div class="student-glass-card rounded-2xl p-5 sm:p-6">
            <p class="text-xs font-bold uppercase tracking-wider text-[var(--app-ink-3)]">Money Out</p>
            <p class="text-3xl font-extrabold text-rose-600 dark:text-rose-400 mt-2 tabular-nums">
                {{ \App\Support\Money::format($debited) }}
            </p>
            <p class="text-xs text-[var(--app-ink-2)] mt-1">Total debited across orders</p>
        </div>

        <div class="student-hero-mint rounded-2xl p-5 sm:p-6 relative overflow-hidden">
            <div class="pointer-events-none absolute -right-6 -top-6 w-24 h-24 rounded-full bg-white/15 blur-xl" aria-hidden="true"></div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-white/85">Bite Points Rewards</p>
            <p class="text-3xl font-extrabold text-white mt-2 tabular-nums">
                {{ number_format((int) (auth()->user()?->bite_points ?? 0)) }} pts
            </p>
            <p class="text-xs text-white/85 mt-1">100 pts = $1.00 off at checkout</p>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
        <h2 class="text-lg font-extrabold text-[var(--app-ink)]">Transaction History</h2>

        <form method="GET" action="{{ route('wallet.index') }}" class="flex items-center gap-2">
            <label for="type" class="sr-only">Filter by type</label>
            <select name="type"
                    id="type"
                    onchange="this.form.submit()"
                    class="h-9 px-3.5 text-xs font-bold rounded-full border border-[var(--app-line-2)] bg-[var(--app-surface)] text-[var(--app-ink)] focus:outline-none focus:border-[#FF6B00] focus:ring-2 focus:ring-[#FF6B00]/15 cursor-pointer">
                <option value="">All movements</option>
                <option value="credit" @selected($type === 'credit')>Credits</option>
                <option value="debit" @selected($type === 'debit')>Debits</option>
            </select>
            @if($type !== '')
                <a href="{{ route('wallet.index') }}" class="text-xs font-extrabold text-[#FF6B00] hover:underline">Clear</a>
            @endif
        </form>
    </div>

    @if($transactions->isEmpty())
        <div class="student-glass-card rounded-3xl text-center py-14 px-6">
            <h3 class="text-lg font-extrabold text-[var(--app-ink)]">No transactions yet</h3>
            <p class="text-sm text-[var(--app-ink-2)] mt-1.5">
                Top-ups and order payments will appear here once your account has activity.
            </p>
        </div>
    @else
        <div class="student-glass-card rounded-2xl overflow-x-clip">
            <div class="px-5 py-4 border-b border-[var(--app-line)] flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] inline-flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold text-[var(--app-ink)] truncate">Transaction History</h3>
                        <p class="text-xs text-[var(--app-ink-2)] truncate">Deposits, refunds, and Campus Wallet meal payments</p>
                    </div>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] tabular-nums">
                    {{ $transactions->total() }} {{ \Illuminate\Support\Str::plural('entry', $transactions->total()) }}
                </span>
            </div>
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-sm">
                    <thead class="bg-[var(--app-bg)] border-b border-[var(--app-line)]">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-[11px] font-bold text-[var(--app-ink-3)] uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3.5 text-left text-[11px] font-bold text-[var(--app-ink-3)] uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3.5 text-right text-[11px] font-bold text-[var(--app-ink-3)] uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3.5 text-right text-[11px] font-bold text-[var(--app-ink-3)] uppercase tracking-wider">Balance After</th>
                            <th class="px-6 py-3.5 text-right text-[11px] font-bold text-[var(--app-ink-3)] uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--app-line)]">
                        @foreach($transactions as $txn)
                            <tr class="hover:bg-[#FFF4E6]/35 dark:hover:bg-white/4 transition-colors">
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $txn->isCredit() ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                                        {{ $txn->type->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-[var(--app-ink)] font-medium">
                                    {{ $txn->description }}
                                    @if($txn->reference)
                                        <span class="block text-xs font-mono text-[var(--app-ink-3)] mt-0.5">{{ $txn->reference }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-extrabold tabular-nums {{ $txn->isCredit() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $txn->isCredit() ? '+' : '-' }}{{ $txn->formatted_amount }}
                                </td>
                                <td class="px-6 py-4 text-right font-bold text-[var(--app-ink)] tabular-nums">{{ $txn->formatted_balance_after }}</td>
                                <td class="px-6 py-4 text-right text-xs text-[var(--app-ink-2)]">{{ $txn->created_at->format('M d, Y g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="cafe-table-footer cafe-pagination-sticky">
                {{ $transactions->links() }}
            </div>
        </div>
    @endif
</x-layouts.public>
