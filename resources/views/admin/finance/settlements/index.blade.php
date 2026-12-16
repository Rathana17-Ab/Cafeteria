@use('App\Support\Money')
<x-admin.layouts.app :title="__('Vendor Settlements')">
    <x-admin.page-header
        eyebrow="VENDOR PAYABLES & RECEIVABLES"
        title="Vendor Counter Settlements"
        description="Generate, finalize, and reconcile periodic vendor statements from snapshotted sales."
        tone="cyan"
        scope="Settlement Ledger"
    >
        <x-slot:actions>
            <a href="{{ route('admin.finance.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Back to Finance Hub</a>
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

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-4">
            <div class="cafe-card p-5">
                <h2 class="text-sm font-bold mb-3" style="color: var(--color-text)">Generate Settlement Statement</h2>
                <form method="POST" action="{{ route('admin.finance.settlements.generate') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Vendor Counter</label>
                        <select name="counter_id" class="cafe-input w-full text-xs" required>
                            <option value="">Select vendor counter...</option>
                            @foreach($vendorCounters as $counterOption)
                                <option value="{{ $counterOption->id }}" @selected((int) old('counter_id') === $counterOption->id)>
                                    {{ $counterOption->name }} ({{ $counterOption->vendor?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Period Start</label>
                            <input type="date" name="period_start" value="{{ old('period_start', now()->startOfMonth()->toDateString()) }}" required class="cafe-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Period End</label>
                            <input type="date" name="period_end" value="{{ old('period_end', now()->toDateString()) }}" required class="cafe-input w-full text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Fixed Rent Override (cents)</label>
                            <input type="number" name="fixed_rent_override" min="0" value="{{ old('fixed_rent_override') }}" class="cafe-input w-full text-xs" placeholder="Optional">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Adjustments (cents)</label>
                            <input type="number" name="adjustments_amount" value="{{ old('adjustments_amount', 0) }}" class="cafe-input w-full text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Notes</label>
                        <textarea name="notes" rows="2" class="cafe-input w-full text-xs">{{ old('notes') }}</textarea>
                    </div>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="finalize_immediately" value="1" @checked(old('finalize_immediately'))>
                        <span>Finalize statement immediately</span>
                    </label>
                    <button type="submit" class="btn-cafe w-full rounded-full px-4 py-2 text-xs font-semibold">Generate Statement</button>
                </form>
            </div>
        </div>

        <div class="xl:col-span-8 space-y-4">
            <div class="cafe-card p-4">
                <form method="GET" action="{{ route('admin.finance.settlements.index') }}" class="flex flex-wrap items-end gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Vendor</label>
                        <select name="vendor_id" class="cafe-input text-xs">
                            <option value="">All Vendors</option>
                            @foreach($vendors as $vendorOption)
                                <option value="{{ $vendorOption->id }}" @selected(request()->integer('vendor_id') === $vendorOption->id)>{{ $vendorOption->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Status</label>
                        <select name="status" class="cafe-input text-xs">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected(request('status') === $statusOption->value)>{{ $statusOption->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold">Filter</button>
                    <a href="{{ route('admin.finance.settlements.index') }}" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">Reset</a>
                </form>
            </div>

            <x-table-card title="Settlement Statements" :subtitle="$settlements->total() . ' statements'" badge="Audit Trail" accent="indigo">
                @if($settlements->isEmpty())
                    <div class="p-8 text-center text-xs" style="color: var(--color-muted)">No vendor settlements generated yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="crystal-table w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Statement</th>
                                    <th>Period</th>
                                    <th class="text-right">Net Sales</th>
                                    <th class="text-right">Uni Charges</th>
                                    <th class="text-right">Net Settlement</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($settlements as $settlement)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.finance.settlements.show', $settlement) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">{{ $settlement->settlement_code }}</a>
                                            <div class="text-[11px]" style="color: var(--color-muted)">{{ $settlement->vendor?->name }} · {{ $settlement->counter?->name }}</div>
                                        </td>
                                        <td>{{ $settlement->period_start->toDateString() }} → {{ $settlement->period_end->toDateString() }}</td>
                                        <td class="text-right">{{ Money::format($settlement->net_sales_amount) }}</td>
                                        <td class="text-right">{{ Money::format($settlement->universityChargeTotalCents()) }}</td>
                                        <td class="text-right font-bold">
                                            {{ Money::format(abs($settlement->net_settlement_amount)) }}
                                            <div class="text-[10.5px] font-normal" style="color: var(--color-muted)">
                                                @if($settlement->isPayableToVendor())
                                                    Payable to Vendor
                                                @elseif($settlement->isReceivableFromVendor())
                                                    Due from Vendor
                                                @else
                                                    Balanced
                                                @endif
                                            </div>
                                        </td>
                                        <td><span class="{{ $settlement->status->badgeClass() }}">{{ $settlement->status->label() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-black/8 dark:border-white/10">
                        {{ $settlements->links() }}
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-admin.layouts.app>
