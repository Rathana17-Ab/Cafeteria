<x-admin.layouts.app :title="'Edit ' . $vendor->name">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="CONCESSION MANAGEMENT · EDIT"
            title="Edit Vendor Profile"
            :description="'Update legal registration, contacts, bank details, and status for ' . $vendor->name . '.'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.vendors.show', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Back to Vendor</a>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="cafe-card p-6 sm:p-8">
            <form action="{{ route('admin.vendors.update', $vendor) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_vendor_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Display Name *</label>
                        <input id="edit_vendor_name" type="text" name="name" required value="{{ old('name', $vendor->name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="edit_vendor_status" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Status *</label>
                        <select id="edit_vendor_status" name="status" required class="glass-select w-full px-3.5 py-2.5 text-sm">
                            @foreach(\App\Enums\VendorStatus::cases() as $case)
                                <option value="{{ $case->value }}" @selected(old('status', $vendor->status->value) === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_vendor_legal" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Legal Name</label>
                        <input id="edit_vendor_legal" type="text" name="legal_name" value="{{ old('legal_name', $vendor->legal_name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="edit_vendor_reg" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Registration No.</label>
                        <input id="edit_vendor_reg" type="text" name="registration_no" value="{{ old('registration_no', $vendor->registration_no) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="edit_contact_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Contact Person *</label>
                        <input id="edit_contact_name" type="text" name="contact_name" required value="{{ old('contact_name', $vendor->contact_name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                        @error('contact_name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="edit_contact_email" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Contact Email</label>
                        <input id="edit_contact_email" type="email" name="contact_email" value="{{ old('contact_email', $vendor->contact_email) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="edit_contact_phone" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Contact Phone</label>
                        <input id="edit_contact_phone" type="text" name="contact_phone" value="{{ old('contact_phone', $vendor->contact_phone) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="edit_vendor_address" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Address</label>
                    <input id="edit_vendor_address" type="text" name="address" value="{{ old('address', $vendor->address) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="grid sm:grid-cols-3 gap-4 pt-2 border-t border-black/10 dark:border-white/10">
                    <div>
                        <label for="edit_bank_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Bank Name</label>
                        <input id="edit_bank_name" type="text" name="bank_name" value="{{ old('bank_name', $vendor->bank_name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="edit_bank_acc_name" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Account Name</label>
                        <input id="edit_bank_acc_name" type="text" name="bank_account_name" value="{{ old('bank_account_name', $vendor->bank_account_name) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="edit_bank_acc_no" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Account No.</label>
                        <input id="edit_bank_acc_no" type="text" name="bank_account_number" value="{{ old('bank_account_number', $vendor->bank_account_number) }}" class="glass-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="edit_vendor_notes" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Notes</label>
                    <textarea id="edit_vendor_notes" name="notes" rows="2" class="glass-input w-full px-3.5 py-2.5 text-sm">{{ old('notes', $vendor->notes) }}</textarea>
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-black/10 dark:border-white/10">
                    <a href="{{ route('admin.vendors.show', $vendor) }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                    <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-admin.layouts.app>
