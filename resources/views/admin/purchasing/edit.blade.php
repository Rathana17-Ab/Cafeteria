<x-admin.layouts.app :title="'Edit ' . $supplier->supplier_code">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="PROCUREMENT · EDIT SUPPLIER"
            :title="'Edit Supplier · ' . $supplier->supplier_code"
            :description="'Update contacts, payment terms, and active status (' . ($supplier->isVendorOwned() ? ($supplier->vendor?->name ?? 'Vendor') : 'University Owned') . ').'"
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.purchasing.index') }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Suppliers</a>
            </x-slot:actions>
        </x-admin.page-header>

        <form method="POST" action="{{ route('admin.purchasing.suppliers.update', $supplier) }}" class="cafe-card p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Supplier Code *</label>
                    <input type="text" name="supplier_code" value="{{ old('supplier_code', $supplier->supplier_code) }}" required class="cafe-input w-full text-xs uppercase font-mono">
                    @error('supplier_code') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Supplier Name *</label>
                    <input type="text" name="name" value="{{ old('name', $supplier->name) }}" required class="cafe-input w-full text-xs">
                    @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Contact Person</label>
                    <input type="text" name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Email</label>
                    <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="cafe-input w-full text-xs">
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Payment Terms (Days)</label>
                    <input type="number" name="payment_terms_days" value="{{ old('payment_terms_days', $supplier->payment_terms_days) }}" min="0" max="365" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Tax ID / VAT</label>
                    <input type="text" name="tax_id" value="{{ old('tax_id', $supplier->tax_id) }}" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Status *</label>
                    <select name="status" required class="cafe-input w-full text-xs">
                        @foreach($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(old('status', $supplier->status->value) === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Address</label>
                <input type="text" name="address" value="{{ old('address', $supplier->address) }}" class="cafe-input w-full text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Notes</label>
                <textarea name="notes" rows="2" class="cafe-input w-full text-xs">{{ old('notes', $supplier->notes) }}</textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2">
                <a href="{{ route('admin.purchasing.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</x-admin.layouts.app>
