<x-admin.layouts.app :title="__('New Business Agreement')">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="CONCESSION CONTRACTS · NEW DRAFT"
            title="Draft Business Agreement"
            description="Define vendor counter rent, commission rates, and effective dates for pre-approval review."
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.agreements.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Back to Agreements</a>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="cafe-card p-6 sm:p-8">
            @if($vendorCounters->isEmpty())
                <div class="py-8 text-center">
                    <p class="text-sm font-semibold" style="color: var(--color-text)">No vendor-operated counters available</p>
                    <p class="text-xs mt-1" style="color: var(--color-muted)">Assign a counter to an independent vendor first before creating a concession agreement.</p>
                </div>
            @else
                <form action="{{ route('admin.agreements.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="agreement_counter_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Vendor Counter *</label>
                            <select id="agreement_counter_id" name="counter_id" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                                <option value="">Select vendor-operated counter...</option>
                                @foreach($vendorCounters as $vc)
                                    <option value="{{ $vc->id }}" data-vendor-id="{{ $vc->vendor_id }}" @selected((int) old('counter_id', $selectedCounterId) === $vc->id)>
                                        {{ $vc->name }} ({{ $vc->vendor?->name }})
                                    </option>
                                @endforeach
                            </select>
                            @error('counter_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="agreement_vendor_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Vendor *</label>
                            <select id="agreement_vendor_id" name="vendor_id" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                                <option value="">Select operating vendor...</option>
                                @foreach($vendorCounters->unique('vendor_id') as $vc)
                                    @if($vc->vendor)
                                        <option value="{{ $vc->vendor->id }}" @selected((int) old('vendor_id', $selectedVendorId) === $vc->vendor->id)>
                                            {{ $vc->vendor->name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @error('vendor_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="agreement_title" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Agreement Title *</label>
                        <input id="agreement_title" type="text" name="title" required value="{{ old('title') }}" placeholder="e.g. Academic Year 2026-2027 Stall Lease" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('title')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="effective_from" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Effective Start Date *</label>
                            <input id="effective_from" type="date" name="effective_from" required value="{{ old('effective_from', now()->toDateString()) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                            @error('effective_from')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="effective_to" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Effective End Date (optional)</label>
                            <input id="effective_to" type="date" name="effective_to" value="{{ old('effective_to') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                            @error('effective_to')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-black/10 dark:border-white/10">
                        <div>
                            <label for="fixed_rent_amount" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Fixed Rent (in cents, e.g. 35000 = $350.00) *</label>
                            <input id="fixed_rent_amount" type="number" name="fixed_rent_amount" required min="0" step="1" value="{{ old('fixed_rent_amount', 0) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                            @error('fixed_rent_amount')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="rent_cycle" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Rent Cycle *</label>
                            <select id="rent_cycle" name="rent_cycle" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                                @foreach(\App\Enums\RentCycle::cases() as $cycle)
                                    <option value="{{ $cycle->value }}" @selected(old('rent_cycle', 'monthly') === $cycle->value)>{{ $cycle->label() }}</option>
                                @endforeach
                            </select>
                            @error('rent_cycle')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-4">
                        <div>
                            <label for="commission_type" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Commission Model *</label>
                            <select id="commission_type" name="commission_type" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                                @foreach(\App\Enums\CommissionType::cases() as $commType)
                                    <option value="{{ $commType->value }}" @selected(old('commission_type', 'none') === $commType->value)>{{ $commType->label() }}</option>
                                @endforeach
                            </select>
                            @error('commission_type')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="commission_rate_bps" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Rate (bps, 500 = 5%) *</label>
                            <input id="commission_rate_bps" type="number" name="commission_rate_bps" required min="0" max="10000" step="1" value="{{ old('commission_rate_bps', 0) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                            @error('commission_rate_bps')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="commission_fixed_amount" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Per-Order Fee (cents) *</label>
                            <input id="commission_fixed_amount" type="number" name="commission_fixed_amount" required min="0" step="1" value="{{ old('commission_fixed_amount', 0) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                            @error('commission_fixed_amount')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="terms_summary" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Commercial Terms &amp; Utilities Summary</label>
                        <textarea id="terms_summary" name="terms_summary" rows="3" class="glass-input w-full px-3.5 py-2.5 text-sm">{{ old('terms_summary') }}</textarea>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-3 border-t border-black/10 dark:border-white/10">
                        <a href="{{ route('admin.agreements.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                        <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Draft Agreement</button>
                    </div>
                </form>

                <script>
                    (function () {
                        const counterSelect = document.getElementById('agreement_counter_id');
                        const vendorSelect = document.getElementById('agreement_vendor_id');
                        if (!counterSelect || !vendorSelect) return;
                        counterSelect.addEventListener('change', function () {
                            const selected = counterSelect.options[counterSelect.selectedIndex];
                            const vid = selected ? selected.getAttribute('data-vendor-id') : '';
                            if (vid) vendorSelect.value = vid;
                        });
                    })();
                </script>
            @endif
        </div>
    </div>
</x-admin.layouts.app>
