<x-vendor.layouts.app :vendor="$vendor" title="Vendor Team">
    <x-admin.page-header
        eyebrow="VENDOR ACCESS REGISTRY"
        :title="$vendor->name . ' Team'"
        :description="'Manage owners, counter managers, and staff scoped strictly to ' . $vendor->name . '.'"
        tone="cyan"
        :scope="$team->count() . ' Team ' . \Illuminate\Support\Str::plural('Member', $team->count())"
    >
        <x-slot:actions>
            <a href="{{ route('vendor.dashboard', $vendor) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Back to Overview</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-7">
            <x-table-card title="Active Roster" subtitle="Members permitted inside {{ $vendor->name }}" :badge="$team->count() . ' members'" accent="indigo">
                @if($team->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No team members yet.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($team as $member)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" style="color: var(--color-text)">{{ $member->name }}</p>
                                    <p class="text-[11px] truncate" style="color: var(--color-muted)">
                                        {{ $member->email }}
                                        @if($member->counters->isNotEmpty())
                                            &middot; Counters: {{ $member->counters->pluck('name')->implode(', ') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="status-badge status-tone-indigo">
                                        {{ $member->pivot->role->label() }}
                                    </span>
                                    <form action="{{ route('vendor.users.destroy', [$vendor, $member]) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost rounded-full px-2.5 py-1 text-[10.5px] font-semibold text-rose-600 dark:text-rose-400">Remove</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5">
            <x-table-card title="Add or Update Team Member" subtitle="Assign role and optional counter station" accent="emerald">
                <form action="{{ route('vendor.users.store', $vendor) }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label for="vendor_staff_user_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Account *</label>
                        <select id="vendor_staff_user_id" name="user_id" required class="glass-select w-full px-3 py-2 text-xs">
                            <option value="">Select eligible user...</option>
                            @foreach($availableUsers as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->email }})</option>
                            @endforeach
                        </select>
                        @error('user_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="vendor_staff_role" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Vendor Role *</label>
                        <select id="vendor_staff_role" name="role" required class="glass-select w-full px-3 py-2 text-xs">
                            @foreach(\App\Enums\VendorUserRole::cases() as $roleCase)
                                <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                            @endforeach
                        </select>
                        @error('role')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="vendor_staff_counter_id" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">Assign Counter Access (optional)</label>
                        <select id="vendor_staff_counter_id" name="counter_id" class="glass-select w-full px-3 py-2 text-xs">
                            <option value="">Vendor roster only</option>
                            @foreach($vendorCounters as $vc)
                                <option value="{{ $vc->id }}">{{ $vc->name }}</option>
                            @endforeach
                        </select>
                        @error('counter_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full justify-center">Save Team Member</button>
                </form>
            </x-table-card>
        </div>
    </div>
</x-vendor.layouts.app>
