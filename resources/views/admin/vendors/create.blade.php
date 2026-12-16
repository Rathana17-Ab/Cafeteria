<x-admin.layouts.app :title="__('Register Vendor')">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="CONCESSION MANAGEMENT · ONBOARDING"
            title="Register Independent Vendor"
            description="Create a concessionaire profile with legal details, payout banking, and primary owner."
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.vendors.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Back to Vendors</a>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="cafe-card p-6 sm:p-8">
            <form action="{{ route('admin.vendors.store') }}" method="POST" class="space-y-5">
                @csrf

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="vendor_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Business / Display Name *</label>
                        <input id="vendor_name" type="text" name="name" required value="{{ old('name') }}" placeholder="e.g. Golden Bowl Catering" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="vendor_slug" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">URL Slug (optional)</label>
                        <input id="vendor_slug" type="text" name="slug" value="{{ old('slug') }}" placeholder="auto-generated if blank" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('slug')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="vendor_legal_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Registered Legal Name</label>
                        <input id="vendor_legal_name" type="text" name="legal_name" value="{{ old('legal_name') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('legal_name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="vendor_reg_no" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Registration / Tax ID</label>
                        <input id="vendor_reg_no" type="text" name="registration_no" value="{{ old('registration_no') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('registration_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="vendor_contact_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Contact Person *</label>
                        <input id="vendor_contact_name" type="text" name="contact_name" required value="{{ old('contact_name') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('contact_name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="vendor_contact_email" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Contact Email</label>
                        <input id="vendor_contact_email" type="email" name="contact_email" value="{{ old('contact_email') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('contact_email')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="vendor_contact_phone" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Contact Phone</label>
                        <input id="vendor_contact_phone" type="text" name="contact_phone" value="{{ old('contact_phone') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('contact_phone')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4 pt-2 border-t border-black/10 dark:border-white/10">
                    <div>
                        <label for="vendor_bank_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Bank Name</label>
                        <input id="vendor_bank_name" type="text" name="bank_name" value="{{ old('bank_name') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="vendor_bank_account_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Bank Account Name</label>
                        <input id="vendor_bank_account_name" type="text" name="bank_account_name" value="{{ old('bank_account_name') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="vendor_bank_account_number" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Bank Account No.</label>
                        <input id="vendor_bank_account_number" type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="vendor_status" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Status *</label>
                        <select id="vendor_status" name="status" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                            @foreach(\App\Enums\VendorStatus::cases() as $case)
                                <option value="{{ $case->value }}" @selected(old('status', 'active') === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="owner_user_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Initial Vendor Owner (optional)</label>
                        <select id="owner_user_id" name="owner_user_id" class="glass-select w-full px-3.5 py-2.5 text-sm">
                            <option value="">Assign later</option>
                            @foreach($eligibleOwners as $candidate)
                                <option value="{{ $candidate->id }}" @selected((int) old('owner_user_id') === $candidate->id)>{{ $candidate->name }} ({{ $candidate->email }})</option>
                            @endforeach
                        </select>
                        @error('owner_user_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="vendor_notes" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Notes</label>
                    <textarea id="vendor_notes" name="notes" rows="2" class="glass-input w-full px-3.5 py-2.5 text-sm">{{ old('notes') }}</textarea>
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-black/10 dark:border-white/10">
                    <a href="{{ route('admin.vendors.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Register Vendor</button>
                </div>
            </form>
        </div>
    </div>
</x-admin.layouts.app>
