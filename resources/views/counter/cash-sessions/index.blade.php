@php
    use App\Enums\CashMovementType;
    use App\Support\Money;
@endphp

<x-counter.layouts.app :title="__('Cash Register & Shifts')" :counter="$counter">
    <x-admin.page-header
        eyebrow="DAILY CASH OPERATIONS · CASH ONLY"
        title="Cash Register & Shifts"
        description="Expected Cash = Opening Cash + Cash Sales + Paid-In − Cash Refunds − Paid-Out."
        :tone="$openSession ? 'emerald' : 'amber'"
        :pulse="(bool) $openSession"
    >
        <x-slot:actions>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-black/5 dark:bg-white/10" style="color: var(--color-text)">
                {{ $summary['today_shifts'] }} {{ \Illuminate\Support\Str::plural('shift', $summary['today_shifts']) }} today
            </span>
            @if($summary['flagged_count'] > 0)
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30">
                    {{ $summary['flagged_count'] }} flagged for review
                </span>
            @endif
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

    @if($openSession)
        <!-- Active Open Session Summary KPIs -->
        <div class="cafe-card p-5 mb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b border-black/10 dark:border-white/10 mb-5">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono text-sm font-extrabold text-indigo-600 dark:text-indigo-300">{{ $openSession->session_code }}</span>
                        <h3 class="text-base font-bold" style="color: var(--color-text)">{{ $openSession->shift_label }}</h3>
                        <span class="{{ $openSession->status->badgeClass() }}">
                            {{ $openSession->status->label() }}
                        </span>
                    </div>
                    <p class="text-xs mt-0.5" style="color: var(--color-muted)">
                        Opened by {{ $openSession->opener?->name ?? 'Staff' }} on {{ $openSession->opened_at->format('M d, Y g:i A') }}
                        (Business date: {{ $openSession->business_date->format('M d, Y') }})
                    </p>
                </div>
                <a href="{{ route('counter.cash-sessions.show', [$counter, $openSession]) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold shrink-0">Full Shift Sheet</a>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-6">
                <div class="p-3 rounded-xl border border-black/8 dark:border-white/10" style="background: var(--color-surface-sunken)">
                    <span class="text-[10.5px] font-semibold uppercase tracking-wider" style="color: var(--color-muted)">Opening Cash</span>
                    <div class="text-base font-extrabold mt-1 tabular-nums" style="color: var(--color-text)">{{ $openSession->formatted_opening_cash }}</div>
                </div>
                <div class="p-3 rounded-xl border border-emerald-500/20 bg-emerald-500/5">
                    <span class="text-[10.5px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">+ Cash Sales</span>
                    <div class="text-base font-extrabold mt-1 tabular-nums text-emerald-700 dark:text-emerald-300">{{ $openSession->formatted_cash_sales }}</div>
                </div>
                <div class="p-3 rounded-xl border border-cyan-500/20 bg-cyan-500/5">
                    <span class="text-[10.5px] font-semibold uppercase tracking-wider text-cyan-700 dark:text-cyan-300">+ Paid-In</span>
                    <div class="text-base font-extrabold mt-1 tabular-nums text-cyan-700 dark:text-cyan-300">{{ $openSession->formatted_cash_paid_in }}</div>
                </div>
                <div class="p-3 rounded-xl border border-rose-500/20 bg-rose-500/5">
                    <span class="text-[10.5px] font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-300">&minus; Cash Refunds</span>
                    <div class="text-base font-extrabold mt-1 tabular-nums text-rose-700 dark:text-rose-300">{{ $openSession->formatted_cash_refunds }}</div>
                </div>
                <div class="p-3 rounded-xl border border-amber-500/20 bg-amber-500/5">
                    <span class="text-[10.5px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-300">&minus; Paid-Out</span>
                    <div class="text-base font-extrabold mt-1 tabular-nums text-amber-700 dark:text-amber-300">{{ $openSession->formatted_cash_paid_out }}</div>
                </div>
                <div class="p-3 rounded-xl border border-indigo-500/30 bg-indigo-500/10">
                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Expected Cash</span>
                    <div class="text-lg font-black mt-1 tabular-nums text-indigo-700 dark:text-indigo-300" id="expectedDrawerCash" data-cents="{{ (int) round((float) $openSession->expected_cash) }}">
                        {{ $openSession->formatted_expected_cash }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                <!-- Left: Record Cash Movement (Paid-In / Paid-Out / Refund) -->
                <div class="xl:col-span-6 p-4 rounded-2xl border border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)">
                    <h4 class="text-xs font-bold uppercase tracking-wider mb-3" style="color: var(--color-text)">Record Drawer Movement</h4>
                    <form action="{{ route('counter.cash-sessions.movements.store', [$counter, $openSession]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label for="movement_type" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Movement Type *</label>
                                <select id="movement_type" name="type" required class="glass-select w-full px-3 py-2 text-xs">
                                    <option value="paid_in" @selected(old('type') === 'paid_in')>Paid-In (Add Float / Change)</option>
                                    <option value="paid_out" @selected(old('type') === 'paid_out')>Paid-Out (Petty Cash / Safe Drop)</option>
                                    <option value="refund" @selected(old('type') === 'refund')>Cash Refund to Customer</option>
                                </select>
                                @error('type')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="movement_amount" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Amount (cents, e.g. 500 = $5.00) *</label>
                                <input id="movement_amount" type="number" name="amount" required min="1" step="1" value="{{ old('amount') }}" placeholder="500" class="glass-input w-full px-3 py-2 text-xs">
                                @error('amount')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label for="movement_order_id" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Cash Order (optional for refunds)</label>
                                <select id="movement_order_id" name="order_id" class="glass-select w-full px-3 py-2 text-xs">
                                    <option value="">None / General Drawer Movement</option>
                                    @foreach($cashOrdersForRefund as $cashOrder)
                                        <option value="{{ $cashOrder->id }}" @selected((int) old('order_id') === $cashOrder->id)>
                                            #{{ $cashOrder->reference_no }} ({{ Money::format($cashOrder->total_amount) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('order_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="movement_reason" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reason *</label>
                                <input id="movement_reason" type="text" name="reason" required value="{{ old('reason') }}" placeholder="e.g. Change float top-up or safe drop" class="glass-input w-full px-3 py-2 text-xs">
                                @error('reason')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <button type="submit" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Record Movement</button>
                    </form>
                </div>

                <!-- Right: Close & Reconcile Shift -->
                <div class="xl:col-span-6 p-4 rounded-2xl border border-indigo-500/25 bg-indigo-500/[0.04]">
                    <h4 class="text-xs font-bold uppercase tracking-wider mb-3 text-indigo-700 dark:text-indigo-300">Close Shift &amp; Reconcile Cash</h4>
                    <form action="{{ route('counter.cash-sessions.close', [$counter, $openSession]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label for="actual_cash" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Actual Counted Cash (cents) *</label>
                                <input id="actual_cash" type="number" name="actual_cash" required min="0" step="1" value="{{ old('actual_cash', (int) round((float) $openSession->expected_cash)) }}" class="glass-input w-full px-3 py-2 text-xs">
                                @error('actual_cash')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col justify-end">
                                <span class="text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Live Variance Preview</span>
                                <div id="variancePreview" class="px-3 py-2 rounded-lg text-xs font-bold border border-black/10 dark:border-white/10" style="background: var(--color-surface); color: var(--color-text)">
                                    $0.00 (Balanced)
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="discrepancy_explanation" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">
                                Discrepancy Explanation (required if Actual Cash &ne; Expected Cash)
                            </label>
                            <textarea id="discrepancy_explanation" name="discrepancy_explanation" rows="2" placeholder="Explain shortage or overage cause for manager review..." class="glass-input w-full px-3 py-2 text-xs">{{ old('discrepancy_explanation') }}</textarea>
                            @error('discrepancy_explanation')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="closing_notes" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Closing Shift Notes (optional)</label>
                            <input id="closing_notes" type="text" name="closing_notes" value="{{ old('closing_notes') }}" placeholder="Handover notes for next shift..." class="glass-input w-full px-3 py-2 text-xs">
                        </div>

                        <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Close Shift &amp; Submit Count</button>
                    </form>
                </div>
            </div>

            <!-- Live Movement Log for Open Shift -->
            @if($openSession->movements->isNotEmpty())
                <div class="mt-6 pt-4 border-t border-black/10 dark:border-white/10">
                    <h4 class="text-xs font-bold uppercase tracking-wider mb-3" style="color: var(--color-text)">Current Shift Cash Ledger</h4>
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                    <th scope="col" class="py-2 pr-3 font-semibold">Type</th>
                                    <th scope="col" class="py-2 px-3 font-semibold">Reason / Reference</th>
                                    <th scope="col" class="py-2 px-3 font-semibold">Recorded By</th>
                                    <th scope="col" class="py-2 px-3 font-semibold text-right">Amount</th>
                                    <th scope="col" class="py-2 pl-3 font-semibold text-right">Time</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($openSession->movements as $movement)
                                    <tr>
                                        <td class="py-2 pr-3 font-semibold">{{ $movement->type->label() }}</td>
                                        <td class="py-2 px-3" style="color: var(--color-muted)">
                                            {{ $movement->reason }}
                                            @if($movement->order)
                                                <span class="font-mono text-[10.5px] ml-1">#{{ $movement->order->reference_no }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3" style="color: var(--color-muted)">{{ $movement->recorder?->name ?? 'System' }}</td>
                                        <td class="py-2 px-3 text-right font-bold tabular-nums {{ $movement->type->isInflow() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $movement->type->isInflow() ? '+' : '-' }}{{ $movement->formatted_amount }}
                                        </td>
                                        <td class="py-2 pl-3 text-right text-[11px]" style="color: var(--color-muted)">{{ $movement->occurred_at->format('g:i A') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    @else
        <!-- Open New Cashier Session Form -->
        <div class="cafe-card p-6 mb-6">
            <h3 class="text-sm font-bold mb-1" style="color: var(--color-text)">Open New Cashier Session</h3>
            <p class="text-xs mb-4" style="color: var(--color-muted)">Start a new cash shift on {{ $counter->name }}. Multiple shifts per day are supported once the prior shift closes.</p>

            <form action="{{ route('counter.cash-sessions.store', $counter) }}" method="POST" class="grid sm:grid-cols-4 gap-4 items-end">
                @csrf
                <div>
                    <label for="shift_label" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Shift Label *</label>
                    <input id="shift_label" type="text" name="shift_label" required value="{{ old('shift_label', 'Shift ' . ($summary['today_shifts'] + 1)) }}" placeholder="e.g. Morning Shift" class="glass-input w-full px-3 py-2 text-xs">
                    @error('shift_label')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="opening_cash" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Opening Cash Float (cents, e.g. 5000 = $50.00) *</label>
                    <input id="opening_cash" type="number" name="opening_cash" required min="0" step="1" value="{{ old('opening_cash', 5000) }}" class="glass-input w-full px-3 py-2 text-xs">
                    @error('opening_cash')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="opening_notes" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Opening Notes</label>
                    <input id="opening_notes" type="text" name="opening_notes" value="{{ old('opening_notes') }}" placeholder="Drawer float verified" class="glass-input w-full px-3 py-2 text-xs">
                </div>
                <div>
                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold w-full justify-center">Open Cash Session</button>
                </div>
            </form>
        </div>
    @endif

    <!-- Session History Table -->
    <x-table-card title="Cashier Session History" subtitle="Shift reconciliations, shortages/overages, and manager sign-offs" :badge="$sessions->total() . ' shifts'" accent="indigo">
        <x-slot:actions>
            <form method="GET" action="{{ route('counter.cash-sessions.index', $counter) }}" class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()" aria-label="Filter status" class="glass-select px-2.5 py-1 text-[11px]">
                    <option value="">All Statuses</option>
                    @foreach(\App\Enums\CashierSessionStatus::cases() as $sCase)
                        <option value="{{ $sCase->value }}" @selected(request('status') === $sCase->value)>{{ $sCase->label() }}</option>
                    @endforeach
                </select>
            </form>
        </x-slot:actions>

        @if($sessions->isEmpty())
            <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No cashier sessions recorded for this counter yet.</div>
        @else
            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                            <th scope="col" class="px-4 py-3 font-semibold">Session &amp; Shift</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Opening</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Net Cash Sales</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Expected</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Actual Count</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Variance</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($sessions as $session)
                            <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.03]">
                                <td class="px-4 py-3">
                                    <a href="{{ route('counter.cash-sessions.show', [$counter, $session]) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $session->session_code }}</a>
                                    <p class="font-semibold" style="color: var(--color-text)">{{ $session->shift_label }}</p>
                                    <p class="text-[10.5px]" style="color: var(--color-muted)">{{ $session->business_date->format('M d, Y') }} &middot; {{ $session->opener?->name }}</p>
                                </td>
                                <td class="px-3 py-3 tabular-nums">{{ $session->formatted_opening_cash }}</td>
                                <td class="px-3 py-3 tabular-nums">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">+{{ $session->formatted_cash_sales }}</span>
                                    @if((int) round((float) $session->cash_refunds) > 0)
                                        <span class="block text-[10.5px] text-rose-600 dark:text-rose-400">&minus;{{ $session->formatted_cash_refunds }} refunds</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 font-bold tabular-nums">{{ $session->formatted_expected_cash }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ $session->actual_cash !== null ? $session->formatted_actual_cash : 'Open' }}</td>
                                <td class="px-3 py-3 font-semibold tabular-nums {{ $session->hasShortage() ? 'text-rose-600 dark:text-rose-400' : ($session->hasOverage() ? 'text-amber-600 dark:text-amber-400' : '') }}">
                                    {{ $session->formatted_discrepancy }}
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="{{ $session->status->badgeClass() }}">
                                        {{ $session->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('counter.cash-sessions.show', [$counter, $session]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Inspect</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="cafe-table-footer cafe-pagination-sticky mt-2">
                {{ $sessions->links() }}
            </div>
        @endif
    </x-table-card>

    @if($openSession)
        <script>
            (function () {
                const expectedEl = document.getElementById('expectedDrawerCash');
                const actualInput = document.getElementById('actual_cash');
                const previewEl = document.getElementById('variancePreview');
                if (!expectedEl || !actualInput || !previewEl) return;

                const expected = parseInt(expectedEl.getAttribute('data-cents') || '0', 10);
                function updateVariance() {
                    const actual = parseInt(actualInput.value || '0', 10);
                    if (Number.isNaN(actual)) return;
                    const diff = actual - expected;
                    const absUsd = (Math.abs(diff) / 100).toFixed(2);
                    if (diff === 0) {
                        previewEl.textContent = '$0.00 (Balanced)';
                    } else if (diff > 0) {
                        previewEl.textContent = '+$' + absUsd + ' Overage (Explanation Required)';
                    } else {
                        previewEl.textContent = '-$' + absUsd + ' Shortage (Explanation Required)';
                    }
                }
                actualInput.addEventListener('input', updateVariance);
                updateVariance();
            })();
        </script>
    @endif
</x-counter.layouts.app>
