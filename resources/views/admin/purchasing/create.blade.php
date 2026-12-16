<x-admin.layouts.app :title="__('New Supplier')">
    <div class="max-w-3xl mx-auto">
        <x-admin.page-header
            eyebrow="PROCUREMENT · NEW SUPPLIER"
            title="Register Supplier"
            description="Add an approved supplier with contact details and payment terms within ownership scope."
            tone="cyan"
        >
            <x-slot:actions>
                <a href="{{ route('admin.purchasing.index') }}" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold">Back to Suppliers</a>
            </x-slot:actions>
        </x-admin.page-header>

        @if(session('error'))
            <div class="mb-4 px-4 py-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-semibold">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.purchasing.suppliers.store') }}" class="cafe-card p-6 space-y-4">
            @csrf

            @if(auth()->user()?->isSuperAdmin() && $vendors->isNotEmpty())
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Ownership Type</label>
                        <select name="ownership_type" class="cafe-input w-full text-xs">
                            <option value="university_owned" @selected(old('ownership_type', 'university_owned') === 'university_owned')>University Owned</option>
                            <option value="vendor_operated" @selected(old('ownership_type') === 'vendor_operated')>Vendor Operated</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Vendor (only if Vendor Operated)</label>
                        <select name="vendor_id" class="cafe-input w-full text-xs">
                            <option value="">-- Select Vendor --</option>
                            @foreach($vendors as $vendorOption)
                                <option value="{{ $vendorOption->id }}" @selected((int) old('vendor_id') === $vendorOption->id)>{{ $vendorOption->name }}</option>
                            @endforeach
                        </select>
                        @error('vendor_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            @else
                <input type="hidden" name="ownership_type" value="university_owned">
            @endif

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Supplier Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Angkor Fresh Supply Ltd." class="cafe-input w-full text-xs">
                    @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Supplier Code (optional)</label>
                    <input type="text" name="supplier_code" value="{{ old('supplier_code') }}" placeholder="Auto-generated if blank" class="cafe-input w-full text-xs uppercase font-mono">
                    @error('supplier_code') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Contact Person</label>
                    <input type="text" name="contact_name" value="{{ old('contact_name') }}" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="cafe-input w-full text-xs">
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Payment Terms (Days)</label>
                    <input type="number" name="payment_terms_days" value="{{ old('payment_terms_days', 30) }}" min="0" max="365" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Tax ID / VAT</label>
                    <input type="text" name="tax_id" value="{{ old('tax_id') }}" class="cafe-input w-full text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Status</label>
                    <select name="status" class="cafe-input w-full text-xs">
                        @foreach($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(old('status', 'active') === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Address</label>
                <input type="text" name="address" value="{{ old('address') }}" class="cafe-input w-full text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5" style="color: var(--color-text)">Notes</label>
                <textarea name="notes" rows="2" class="cafe-input w-full text-xs">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2">
                <a href="{{ route('admin.purchasing.index') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">Cancel</a>
                <button type="submit" class="btn-cafe rounded-full px-5 py-2 text-xs font-semibold">Create Supplier</button>
            </div>
        </form>
    </div>
</x-admin.layouts.app>
