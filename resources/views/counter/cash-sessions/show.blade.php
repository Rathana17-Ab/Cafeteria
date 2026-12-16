<x-counter.layouts.app :title="$cashierSession->session_code" :counter="$counter">
    <x-admin.page-header
        :eyebrow="'CASH SHIFT SESSION · ' . $cashierSession->session_code"
        :title="$cashierSession->shift_label"
        description="Audit opening float, cash movements, expected drawer balance, and closing reconciliation."
        tone="cyan"
        :badge="$cashierSession->status->label()"
        :badge-class="$cashierSession->status->badgeClass()"
    >
        <x-slot:meta>
            <span>Business Date: {{ $cashierSession->business_date->format('M d, Y') }}</span>
            <span aria-hidden="true">&middot;</span>
            <span>Opened by {{ $cashierSession->opener?->name }} ({{ $cashierSession->opened_at->format('M d, g:i A') }})</span>
            @if($cashierSession->closer)
                <span aria-hidden="true">&middot;</span>
                <span>Closed by {{ $cashierSession->closer->name }}</span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('counter.cash-sessions.index', $counter) }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Cash Register</a>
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

    <div class="cafe-card p-5 mb-6">
        <h3 class="text-xs font-bold uppercase tracking-wider mb-3" style="color: var(--color-muted)">Expected Cash Formula Breakdown</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs mb-4">
            <div class="p-3 rounded-xl border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                <span style="color: var(--color-muted)">Opening Cash</span>
                <div class="text-base font-extrabold mt-0.5 tabular-nums">{{ $cashierSession->formatted_opening_cash }}</div>
            </div>
            <div class="p-3 rounded-xl border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                <span style="color: var(--color-muted)">+ Cash Sales / Paid-In</span>
                <div class="text-base font-extrabold mt-0.5 tabular-nums text-emerald-600 dark:text-emerald-400">
                    +{{ $cashierSession->formatted_cash_sales }} / +{{ $cashierSession->formatted_cash_paid_in }}
                </div>
            </div>
            <div class="p-3 rounded-xl border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                <span style="color: var(--color-muted)">&minus; Refunds / Paid-Out</span>
                <div class="text-base font-extrabold mt-0.5 tabular-nums text-rose-600 dark:text-rose-400">
                    &minus;{{ $cashierSession->formatted_cash_refunds }} / &minus;{{ $cashierSession->formatted_cash_paid_out }}
                </div>
            </div>
            <div class="p-3 rounded-xl border border-indigo-500/25 bg-indigo-500/10">
                <span class="font-bold text-indigo-700 dark:text-indigo-300">= Expected Cash</span>
                <div class="text-lg font-black mt-0.5 tabular-nums text-indigo-700 dark:text-indigo-300">{{ $cashierSession->formatted_expected_cash }}</div>
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4 pt-3 border-t border-black/10 dark:border-white/10 text-xs">
            <div>
                <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Actual Cash Count</span>
                <p class="font-extrabold text-sm mt-0.5 tabular-nums" style="color: var(--color-text)">
                    {{ $cashierSession->actual_cash !== null ? $cashierSession->formatted_actual_cash : 'Session Still Open' }}
                </p>
            </div>
            <div>
                <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Shortage / Overage</span>
                <p class="font-extrabold text-sm mt-0.5 tabular-nums {{ $cashierSession->hasShortage() ? 'text-rose-600 dark:text-rose-400' : ($cashierSession->hasOverage() ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') }}">
                    {{ $cashierSession->formatted_discrepancy }}
                </p>
            </div>
            <div>
                <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Manager Sign-Off</span>
                <p class="text-xs mt-0.5 font-semibold" style="color: var(--color-text)">
                    {{ $cashierSession->approver ? $cashierSession->approver->name . ' (' . $cashierSession->approved_at?->format('M d, g:i A') . ')' : 'Pending Approval' }}
                </p>
            </div>
        </div>

        @if($cashierSession->discrepancy_explanation)
            <div class="mt-4 p-3 rounded-xl border border-amber-500/30 bg-amber-500/10 text-xs">
                <strong class="block text-amber-800 dark:text-amber-300">Discrepancy Explanation:</strong>
                <span style="color: var(--color-text)">{{ $cashierSession->discrepancy_explanation }}</span>
            </div>
        @endif

        @can('approve', $cashierSession)
            <form action="{{ route('counter.cash-sessions.approve', [$counter, $cashierSession]) }}" method="POST" class="mt-4 pt-4 border-t border-black/10 dark:border-white/10 flex flex-col sm:flex-row gap-3 items-end">
                @csrf
                <div class="flex-1 w-full">
                    <label for="approval_notes" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Manager Approval Notes (optional)</label>
                    <input id="approval_notes" type="text" name="approval_notes" placeholder="Reviewed count and variance..." class="glass-input w-full px-3 py-2 text-xs">
                </div>
                <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold shrink-0">Approve &amp; Lock Session</button>
            </form>
        @endcan
    </div>

    <x-table-card title="Shift Cash Movements" subtitle="Cash drawer audit ledger (KHQR &amp; Wallet payments excluded)" :badge="$cashierSession->movements->count() . ' entries'" accent="emerald">
        @if($cashierSession->movements->isEmpty())
            <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No cash movements recorded during this shift.</div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                            <th scope="col" class="px-4 py-3 font-semibold">Type</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Reason &amp; Notes</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Reference</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Staff</th>
                            <th scope="col" class="px-3 py-3 font-semibold text-right">Amount</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($cashierSession->movements as $movement)
                            <tr>
                                <td class="px-4 py-3 font-semibold">{{ $movement->type->label() }}</td>
                                <td class="px-3 py-3">
                                    <p style="color: var(--color-text)">{{ $movement->reason }}</p>
                                    @if($movement->notes)
                                        <p class="text-[11px]" style="color: var(--color-muted)">{{ $movement->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 font-mono text-[11px]" style="color: var(--color-muted)">{{ $movement->reference ?? '—' }}</td>
                                <td class="px-3 py-3" style="color: var(--color-muted)">{{ $movement->recorder?->name ?? 'System' }}</td>
                                <td class="px-3 py-3 text-right font-bold tabular-nums {{ $movement->type->isInflow() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $movement->type->isInflow() ? '+' : '-' }}{{ $movement->formatted_amount }}
                                </td>
                                <td class="px-4 py-3 text-right text-[11px]" style="color: var(--color-muted)">{{ $movement->occurred_at->format('M d, Y g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-table-card>
</x-counter.layouts.app>
