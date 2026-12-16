@use('App\Support\Money')
<x-vendor.layouts.app :vendor="$vendor" :title="$settlement->settlement_code . ' — Statement'">
    <x-admin.page-header
        :eyebrow="'SETTLEMENT STATEMENT · ' . ($settlement->counter?->name ?? 'Counter')"
        :title="$settlement->settlement_code"
        description="Review gross-to-net sales, commission and rent deductions, and recorded payouts."
        tone="cyan"
        :badge="$settlement->status->label()"
        badge-class="bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border-indigo-500/25"
    >
        <x-slot:meta>
            <span>Period: {{ $settlement->period_start->toDateString() }} to {{ $settlement->period_end->toDateString() }}</span>
            @if($settlement->agreement)
                <span aria-hidden="true">&middot;</span>
                <span>Agreement {{ $settlement->agreement->agreement_code }}</span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('vendor.finance.index', $vendor) }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Back to Finance</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 cafe-card p-5 space-y-4 text-xs">
            <h2 class="text-sm font-bold" style="color: var(--color-text)">Statement Breakdown</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Gross Sales</span><strong>{{ Money::format($settlement->gross_sales_amount) }}</strong></div>
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Discounts</span><strong>{{ Money::format($settlement->discounts_amount) }}</strong></div>
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Refunds</span><strong>{{ Money::format($settlement->refunds_amount) }}</strong></div>
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Net Sales</span><strong>{{ Money::format($settlement->net_sales_amount) }}</strong></div>
            </div>

            <div class="border-t border-black/8 dark:border-white/10 pt-3 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Wallet</span><strong>{{ Money::format($settlement->wallet_collected_amount) }}</strong></div>
                <div><span class="block text-[11px] text-emerald-700 dark:text-emerald-300">Real KHQR</span><strong>{{ Money::format($settlement->khqr_real_collected_amount) }}</strong></div>
                <div><span class="block text-[11px] text-amber-700 dark:text-amber-300">Sandbox KHQR</span><strong>{{ Money::format($settlement->khqr_sandbox_collected_amount) }}</strong></div>
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Cash at Counter</span><strong>{{ Money::format($settlement->cash_collected_amount) }}</strong></div>
            </div>

            <div class="border-t border-black/8 dark:border-white/10 pt-3 grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Commission</span><strong>{{ Money::format($settlement->commission_amount) }}</strong></div>
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Fixed Rent</span><strong>{{ Money::format($settlement->fixed_rent_amount) }}</strong></div>
                <div><span class="block text-[11px]" style="color: var(--color-muted)">Remaining Income</span><strong class="text-indigo-600 dark:text-indigo-400">{{ Money::format($settlement->vendorRemainingBusinessIncomeCents()) }}</strong></div>
            </div>
        </div>

        <div class="lg:col-span-5 cafe-card p-5 text-xs space-y-4">
            <h2 class="text-sm font-bold" style="color: var(--color-text)">Settlement Balance &amp; Payments</h2>
            <div class="rounded-xl p-4 border border-indigo-500/25 bg-indigo-500/8">
                <div class="text-[11px] font-semibold">
                    @if($settlement->isPayableToVendor())
                        Payable from University to {{ $vendor->name }}
                    @elseif($settlement->isReceivableFromVendor())
                        Payable by {{ $vendor->name }} to University
                    @else
                        Settled / Zero Balance
                    @endif
                </div>
                <div class="text-xl font-extrabold mt-1">{{ Money::format(abs($settlement->net_settlement_amount)) }}</div>
                <div class="text-[11px] mt-1" style="color: var(--color-muted)">
                    Settled: {{ Money::format($settlement->amount_settled) }} · Remaining: {{ Money::format($settlement->remainingSettlementBalanceCents()) }}
                </div>
            </div>

            @if($settlement->payments->isNotEmpty())
                <div class="space-y-2">
                    @foreach($settlement->payments as $payment)
                        <div class="flex items-center justify-between py-2 border-b border-black/8 dark:border-white/10">
                            <div>
                                <div class="font-semibold">{{ $payment->payment_code }}</div>
                                <div class="text-[11px]" style="color: var(--color-muted)">{{ $payment->payment_method->label() }} · {{ $payment->paid_at?->format('Y-m-d') }}</div>
                            </div>
                            <span class="font-bold">{{ Money::format($payment->amount) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-vendor.layouts.app>
