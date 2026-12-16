@use('App\Support\Money')
<x-admin.layouts.app :title="$settlement->settlement_code . ' — Settlement'">
    <x-admin.page-header
        :eyebrow="'SETTLEMENT · ' . ($settlement->vendor?->name ?? 'Vendor') . ' · ' . ($settlement->counter?->name ?? 'Counter')"
        :title="$settlement->settlement_code"
        description="Audit gross-to-net sales, payment channels, agreement deductions, and recorded payouts."
        tone="cyan"
        :badge="$settlement->status->label()"
        badge-class="bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border-indigo-500/25"
        scope="Settlement Statement"
    >
        <x-slot:meta>
            <span>Period: {{ $settlement->period_start->toDateString() }} to {{ $settlement->period_end->toDateString() }}</span>
            @if($settlement->agreement)
                <span aria-hidden="true">&middot;</span>
                <span>Agreement {{ $settlement->agreement->agreement_code }} ({{ $settlement->agreement->title }})</span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('admin.finance.settlements.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">All Settlements</a>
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

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 space-y-5">
            <div class="cafe-card p-5 space-y-4 text-xs">
                <h2 class="text-sm font-bold" style="color: var(--color-text)">Sales, Collections &amp; Vendor P&amp;L Breakdown</h2>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Gross Sales</span><strong class="text-sm">{{ Money::format($settlement->gross_sales_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Discounts</span><strong class="text-sm">{{ Money::format($settlement->discounts_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Refunds</span><strong class="text-sm">{{ Money::format($settlement->refunds_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Net Sales</span><strong class="text-sm">{{ Money::format($settlement->net_sales_amount) }}</strong></div>
                </div>

                <div class="border-t border-black/8 dark:border-white/10 pt-3 grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Campus Wallet</span><strong>{{ Money::format($settlement->wallet_collected_amount) }}</strong></div>
                    <div><span class="block text-[11px] text-emerald-700 dark:text-emerald-300">Real KHQR</span><strong>{{ Money::format($settlement->khqr_real_collected_amount) }}</strong></div>
                    <div><span class="block text-[11px] text-amber-700 dark:text-amber-300">Sandbox KHQR</span><strong>{{ Money::format($settlement->khqr_sandbox_collected_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Counter Cash (Retained)</span><strong>{{ Money::format($settlement->cash_collected_amount) }}</strong></div>
                </div>

                <div class="border-t border-black/8 dark:border-white/10 pt-3 grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">University Commission</span><strong>{{ Money::format($settlement->commission_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">University Fixed Rent</span><strong>{{ Money::format($settlement->fixed_rent_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Adjustments</span><strong>{{ Money::format($settlement->adjustments_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Vendor COGS</span><strong>{{ Money::format($settlement->cogs_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Vendor OpEx</span><strong>{{ Money::format($settlement->operating_expenses_amount) }}</strong></div>
                    <div><span class="block text-[11px]" style="color: var(--color-muted)">Vendor Remaining Income</span><strong class="text-indigo-600 dark:text-indigo-400">{{ Money::format($settlement->vendorRemainingBusinessIncomeCents()) }}</strong></div>
                </div>
            </div>

            <x-table-card title="Settlement Payment History" :subtitle="$settlement->payments->count() . ' posted payments'" badge="Immutable" accent="emerald">
                @if($settlement->payments->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No settlement payments recorded yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Payment Code</th>
                                    <th>Direction</th>
                                    <th>Method</th>
                                    <th class="text-right">Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($settlement->payments as $payment)
                                    <tr>
                                        <td class="font-semibold">{{ $payment->payment_code }}</td>
                                        <td>{{ $payment->direction->label() }}</td>
                                        <td>{{ $payment->payment_method->label() }}</td>
                                        <td class="text-right font-bold">{{ Money::format($payment->amount) }}</td>
                                        <td>{{ $payment->paid_at?->format('Y-m-d H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5 space-y-5">
            <div class="cafe-card p-5 text-xs space-y-3">
                <h2 class="text-sm font-bold" style="color: var(--color-text)">Settlement Obligation</h2>
                <div class="rounded-xl p-4 border border-indigo-500/25 bg-indigo-500/8">
                    <div class="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300">
                        @if($settlement->isPayableToVendor())
                            University Payable to Vendor
                        @elseif($settlement->isReceivableFromVendor())
                            University Receivable from Vendor
                        @else
                            Zero Net Settlement Balance
                        @endif
                    </div>
                    <div class="text-2xl font-extrabold mt-1" style="color: var(--color-text)">{{ Money::format(abs($settlement->net_settlement_amount)) }}</div>
                    <div class="text-[11px] mt-1" style="color: var(--color-muted)">
                        Settled: {{ Money::format($settlement->amount_settled) }} · Remaining: <strong>{{ Money::format($settlement->remainingSettlementBalanceCents()) }}</strong>
                    </div>
                </div>

                @if($settlement->status === \App\Enums\SettlementStatus::Draft)
                    <form method="POST" action="{{ route('admin.finance.settlements.finalize', $settlement) }}">
                        @csrf
                        <button type="submit" class="btn-cafe w-full rounded-full px-4 py-2 text-xs font-semibold">Finalize Statement</button>
                    </form>
                @endif

                @if(in_array($settlement->status, [\App\Enums\SettlementStatus::Finalized, \App\Enums\SettlementStatus::PartiallySettled], true) && $settlement->remainingSettlementBalanceCents() > 0)
                    <form method="POST" action="{{ route('admin.finance.settlements.payments.store', $settlement) }}" class="space-y-3 pt-2 border-t border-black/8 dark:border-white/10">
                        @csrf
                        <h3 class="font-bold" style="color: var(--color-text)">Record Settlement Payment</h3>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Amount (cents)</label>
                                <input type="number" name="amount" min="1" max="{{ $settlement->remainingSettlementBalanceCents() }}" value="{{ old('amount', $settlement->remainingSettlementBalanceCents()) }}" required class="cafe-input w-full text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Method</label>
                                <select name="payment_method" class="cafe-input w-full text-xs">
                                    @foreach($paymentMethods as $method)
                                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Reference No.</label>
                            <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="cafe-input w-full text-xs">
                        </div>
                        <button type="submit" class="btn-cafe w-full rounded-full px-4 py-2 text-xs font-semibold">Post Settlement Payment</button>
                    </form>
                @endif

                @can('void', $settlement)
                    @if($settlement->amount_settled === 0 && $settlement->status !== \App\Enums\SettlementStatus::Void)
                        <form method="POST" action="{{ route('admin.finance.settlements.void', $settlement) }}" class="space-y-2 pt-3 border-t border-black/8 dark:border-white/10">
                            @csrf
                            <label class="block text-[11px] font-semibold" style="color: var(--color-muted)">Void Reason</label>
                            <div class="flex gap-2">
                                <input type="text" name="reason" required class="cafe-input flex-1 text-xs" placeholder="Reason to void statement">
                                <button type="submit" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400">Void</button>
                            </div>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-admin.layouts.app>
