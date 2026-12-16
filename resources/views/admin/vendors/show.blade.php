@php
    use App\Support\Money;

    $vBadge = match ($vendor->status) {
        \App\Enums\VendorStatus::Active => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
        \App\Enums\VendorStatus::Suspended => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/25',
        default => 'bg-black/5 dark:bg-white/10 text-slate-600 dark:text-zinc-300 border-black/10 dark:border-white/15',
    };
@endphp

<x-admin.layouts.app :title="$vendor->name">
    <x-admin.page-header
        eyebrow="CONCESSION PARTNER PROFILE"
        :title="$vendor->name"
        description="Review operated counters, authorized vendor staff, commercial agreements, and settlements."
        tone="cyan"
        :badge="$vendor->status->label()"
        :badge-class="$vBadge"
        scope="Vendor Profile"
    >
        <x-slot:titleExtra>
            <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                {{ $vendor->slug }}
            </span>
        </x-slot:titleExtra>
        <x-slot:actions>
            <a href="{{ route('admin.vendors.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">All Vendors</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="cafe-card p-4 mb-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-lg font-bold tracking-tight" style="color: var(--color-text)">{{ $vendor->name }}</h2>
                <span class="{{ $vendor->status->badgeClass() }}">
                    {{ $vendor->status->label() }}
                </span>
                <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/8" style="color: var(--color-muted)">
                    {{ $vendor->slug }}
                </span>
            </div>
            <p class="text-xs mt-1" style="color: var(--color-muted)">
                Contact: {{ $vendor->contact_name }}
                @if($vendor->contact_email) &middot; {{ $vendor->contact_email }} @endif
                @if($vendor->contact_phone) &middot; {{ $vendor->contact_phone }} @endif
                @if($vendor->legal_name) &middot; Legal: {{ $vendor->legal_name }} @endif
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <a href="{{ route('vendor.dashboard', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Vendor Portal</a>
            <a href="{{ route('admin.agreements.create', ['vendor_id' => $vendor->id]) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">+ Draft Agreement</a>
            @can('update', $vendor)
                <a href="{{ route('admin.vendors.edit', $vendor) }}" class="btn-cafe rounded-full px-3.5 py-1.5 text-xs font-semibold">Edit Vendor</a>
            @endcan
        </div>
    </div>

    <div class="kpi-grid !mb-4">
        <div class="kpi-card kpi-card-indigo">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Operated Counters</span><span class="kpi-caption">Assigned stations</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ $vendor->counters->count() }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-indigo">Stalls</span><span>Assigned operations</span></div>
        </div>
        <div class="kpi-card kpi-card-emerald">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Vendor Completed Sales</span><span class="kpi-caption">Settled vendor gross</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ Money::format($vendorSalesCents) }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-emerald">Snapshot</span><span>{{ number_format($vendorOrdersCount) }} lifetime orders</span></div>
        </div>
        <div class="kpi-card kpi-card-cyan">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Business Agreements</span><span class="kpi-caption">Contract history</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ $vendor->agreements->count() }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-cyan">Contracts</span><span>{{ $vendor->agreements->where('status', \App\Enums\AgreementStatus::Active)->count() }} active</span></div>
        </div>
        <div class="kpi-card kpi-card-amber">
            <div class="kpi-header"><div class="kpi-title-wrap"><span class="kpi-label">Vendor Team</span><span class="kpi-caption">Owners, managers &amp; staff</span></div></div>
            <div class="kpi-main-row"><div class="kpi-value">{{ $vendor->users->count() }}</div></div>
            <div class="kpi-sub"><span class="kpi-pill-chip kpi-chip-amber">Roster</span><span>Isolated members</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <!-- Left: Counters + Agreements -->
        <div class="xl:col-span-7 flex flex-col gap-4">
            <x-table-card title="Operated Counters" subtitle="Counters currently operated by {{ $vendor->name }}" :badge="$vendor->counters->count() . ' stations'" accent="indigo">
                @if($vendor->counters->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">
                        No counters assigned yet. A Super Admin can assign counters from Counter Settings.
                    </div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                    <th scope="col" class="px-4 py-2.5 font-semibold">Counter</th>
                                    <th scope="col" class="px-3 py-2.5 font-semibold">Status</th>
                                    <th scope="col" class="px-3 py-2.5 font-semibold">Menu Items</th>
                                    <th scope="col" class="px-4 py-2.5 font-semibold text-right">Orders</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($vendor->counters as $counter)
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold">
                                            @if(auth()->user()?->isSuperAdmin())
                                                <a href="{{ route('admin.counters.show', $counter) }}" class="text-indigo-600 dark:text-indigo-300 hover:underline">{{ $counter->name }}</a>
                                            @else
                                                <span style="color: var(--color-text)">{{ $counter->name }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 capitalize" style="color: var(--color-muted)">{{ $counter->status }}</td>
                                        <td class="px-3 py-2.5" style="color: var(--color-text)">{{ $counter->menu_items_count }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold" style="color: var(--color-text)">{{ $counter->orders_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>

            <x-table-card title="Business Agreements" subtitle="Rent &amp; commission contracts for this vendor" :badge="$vendor->agreements->count() . ' contracts'" accent="emerald">
                <x-slot:actions>
                    <a href="{{ route('admin.agreements.create', ['vendor_id' => $vendor->id]) }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">+ New Agreement</a>
                </x-slot:actions>

                @if($vendor->agreements->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No agreements drafted for this vendor yet.</div>
                @else
                    <div class="cafe-table-scroll cafe-scroll">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-black/10 dark:border-white/10 uppercase tracking-wider text-[10.5px]" style="color: var(--color-muted)">
                                    <th scope="col" class="px-4 py-2.5 font-semibold">Code</th>
                                    <th scope="col" class="px-3 py-2.5 font-semibold">Counter</th>
                                    <th scope="col" class="px-3 py-2.5 font-semibold">Window</th>
                                    <th scope="col" class="px-3 py-2.5 font-semibold">Status</th>
                                    <th scope="col" class="px-4 py-2.5 font-semibold text-right">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/6 dark:divide-white/8">
                                @foreach($vendor->agreements as $agreement)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono font-bold text-indigo-600 dark:text-indigo-300">{{ $agreement->agreement_code }}</td>
                                        <td class="px-3 py-2.5" style="color: var(--color-text)">{{ $agreement->counter?->name ?? '—' }}</td>
                                        <td class="px-3 py-2.5" style="color: var(--color-muted)">
                                            {{ $agreement->effective_from->format('M d, Y') }}
                                            &ndash;
                                            {{ $agreement->effective_to ? $agreement->effective_to->format('M d, Y') : 'Open' }}
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span class="{{ $agreement->status->badgeClass() }}">{{ $agreement->status->label() }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right">
                                            <a href="{{ route('admin.agreements.show', $agreement) }}" class="btn-ghost rounded-full px-2.5 py-1 text-[11px] font-semibold">Open</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-table-card>
        </div>

        <!-- Right: Vendor Team Roster & Add Member -->
        <div class="xl:col-span-5 flex flex-col gap-4">
            <x-table-card title="Vendor Team" subtitle="Owners, managers, and staff scoped to this vendor" :badge="$vendor->users->count() . ' members'" accent="amber">
                @if($vendor->users->isNotEmpty())
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($vendor->users as $member)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" style="color: var(--color-text)">{{ $member->name }}</p>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">{{ $member->email }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="status-badge {{ $member->pivot->is_active ? 'status-tone-indigo' : 'status-tone-rose' }}">
                                        {{ $member->pivot->role->label() }}{{ $member->pivot->is_active ? '' : ' (Inactive)' }}
                                    </span>
                                    @can('manageUsers', $vendor)
                                        <form action="{{ route('admin.vendors.users.remove', [$vendor, $member]) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-ghost rounded-full px-2.5 py-1 text-[10.5px] font-semibold text-rose-600 dark:text-rose-400">Remove</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No vendor users attached yet.</div>
                @endif

                @can('manageUsers', $vendor)
                    <div class="p-4 border-t border-black/10 dark:border-white/10" style="background: var(--color-surface-sunken)">
                        <h4 class="text-xs font-bold uppercase tracking-wider mb-2.5" style="color: var(--color-text)">Assign User to Vendor</h4>
                        <form action="{{ route('admin.vendors.users.assign', $vendor) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="assign_vendor_user_id" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Account</label>
                                <select id="assign_vendor_user_id" name="user_id" required class="glass-select w-full px-3 py-2 text-xs">
                                    <option value="">Select user...</option>
                                    @foreach($availableUsers as $candidate)
                                        <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->email }})</option>
                                    @endforeach
                                </select>
                                @error('user_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="assign_vendor_role" class="block text-[11px] font-semibold mb-1" style="color: var(--color-muted)">Vendor Role</label>
                                <select id="assign_vendor_role" name="role" required class="glass-select w-full px-3 py-2 text-xs">
                                    @foreach(\App\Enums\VendorUserRole::cases() as $roleCase)
                                        <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold w-full justify-center">Assign to Vendor</button>
                        </form>
                    </div>
                @endcan
            </x-table-card>
        </div>
    </div>
</x-admin.layouts.app>
