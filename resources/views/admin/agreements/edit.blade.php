<x-admin.layouts.app :title="'Edit ' . $agreement->agreement_code">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="CONCESSION CONTRACTS · EDIT DRAFT"
            :title="'Edit Draft ' . $agreement->agreement_code"
            :description="'Refine commercial terms, rent schedule, and commission rules for ' . ($agreement->vendor?->name ?? 'Vendor') . '.'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.agreements.show', $agreement) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Back to Agreement</a>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="cafe-card p-6 sm:p-8">
            <form action="{{ route('admin.agreements.update', $agreement) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit_title" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Agreement Title *</label>
                    <input id="edit_title" type="text" name="title" required value="{{ old('title', $agreement->title) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    @error('title')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_effective_from" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Effective Start Date *</label>
                        <input id="edit_effective_from" type="date" name="effective_from" required value="{{ old('effective_from', $agreement->effective_from->toDateString()) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('effective_from')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="edit_effective_to" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Effective End Date</label>
                        <input id="edit_effective_to" type="date" name="effective_to" value="{{ old('effective_to', $agreement->effective_to?->toDateString()) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('effective_to')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-black/10 dark:border-white/10">
                    <div>
                        <label for="edit_fixed_rent" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Fixed Rent (in cents) *</label>
                        <input id="edit_fixed_rent" type="number" name="fixed_rent_amount" required min="0" step="1" value="{{ old('fixed_rent_amount', (int) round((float) $agreement->fixed_rent_amount)) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="edit_rent_cycle" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Rent Cycle *</label>
                        <select id="edit_rent_cycle" name="rent_cycle" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                            @foreach(\App\Enums\RentCycle::cases() as $cycle)
                                <option value="{{ $cycle->value }}" @selected(old('rent_cycle', $agreement->rent_cycle->value) === $cycle->value)>{{ $cycle->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="edit_commission_type" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Commission Model *</label>
                        <select id="edit_commission_type" name="commission_type" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                            @foreach(\App\Enums\CommissionType::cases() as $commType)
                                <option value="{{ $commType->value }}" @selected(old('commission_type', $agreement->commission_type->value) === $commType->value)>{{ $commType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_commission_bps" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Rate (bps) *</label>
                        <input id="edit_commission_bps" type="number" name="commission_rate_bps" required min="0" max="10000" step="1" value="{{ old('commission_rate_bps', $agreement->commission_rate_bps) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="edit_commission_fixed" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Per-Order Fee (cents) *</label>
                        <input id="edit_commission_fixed" type="number" name="commission_fixed_amount" required min="0" step="1" value="{{ old('commission_fixed_amount', (int) round((float) $agreement->commission_fixed_amount)) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="edit_terms_summary" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Terms Summary</label>
                    <textarea id="edit_terms_summary" name="terms_summary" rows="3" class="glass-input w-full px-3.5 py-2.5 text-sm">{{ old('terms_summary', $agreement->terms_summary) }}</textarea>
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-black/10 dark:border-white/10">
                    <a href="{{ route('admin.agreements.show', $agreement) }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Draft</button>
                </div>
            </form>
        </div>
    </div>
</x-admin.layouts.app>
