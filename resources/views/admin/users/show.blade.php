@use('App\Enums\OrderStatus')
<x-admin.layouts.app :title="'User: ' . $user->name">
    <!-- Header -->
    @php
        $words = preg_split('/\s+/', trim($user->name ?? 'Guest User'));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= strtoupper(substr($w, 0, 1));
        }
        $initials = $initials ?: 'US';
        $userBadgeText = $user->is_admin ? 'Super Admin' : ($user->university_role ? $user->university_role->label() : 'Student / User');
        $userBadgeStyle = $user->is_admin
            ? 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border-indigo-500/30'
            : ($user->university_role
                ? 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border-cyan-500/30'
                : 'bg-black/5 dark:bg-zinc-500/20 text-slate-700 dark:text-zinc-300 border-black/10 dark:border-zinc-500/30');
    @endphp
    <x-admin.page-header
        :eyebrow="'ACCOUNT PROFILE · USEA-' . str_pad($user->id, 4, '0', STR_PAD_LEFT)"
        :title="$user->name"
        :description="'Review role permissions, digital wallet ledger, and meal order history for ' . $user->email . '.'"
        tone="cyan"
        :badge="$userBadgeText"
        :badge-class="$userBadgeStyle"
    >
        <x-slot:titlePrefix>
            <span class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-cyan-500 text-white inline-flex items-center justify-center font-bold text-xs shadow-sm shrink-0">
                {{ $initials }}
            </span>
        </x-slot:titlePrefix>
        <x-slot:actions>
            <form action="{{ route('admin.users.toggle-admin', $user) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="btn-ghost text-xs">
                    <span>{{ $user->is_admin ? 'Demote to Student' : 'Promote to Admin' }}</span>
                </button>
            </form>
            <a href="{{ route('admin.users.index') }}" class="btn-cafe text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Users</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        @php
            $balanceCents = (int) ($user->wallet?->balance ?? 0);
            $balanceDollars = \App\Support\Money::format($balanceCents);
            $balanceKhr = \App\Support\Money::formatKhr($balanceCents);
            $totalSpentCents = (int) $user->orders->sum('total_amount');
            $totalSpentDollars = \App\Support\Money::format($totalSpentCents);
        @endphp

        <div class="cafe-card p-5">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs uppercase tracking-wider font-semibold" style="color: var(--color-muted)">Campus Wallet Balance</span>
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            </div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $balanceDollars }}</div>
            <p class="text-xs mt-1" style="color: var(--color-muted)">≈ {{ $balanceKhr }} (Prepaid balance)</p>
        </div>

        <div class="cafe-card p-5">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs uppercase tracking-wider font-semibold" style="color: var(--color-muted)">Total Orders Placed</span>
                <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
            </div>
            <div class="text-2xl font-black" style="color: var(--color-text)">{{ $user->orders_count ?? $user->orders->count() }}</div>
            <p class="text-xs mt-1" style="color: var(--color-muted)">Orders across all campus counters</p>
        </div>

        <div class="cafe-card p-5">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs uppercase tracking-wider font-semibold" style="color: var(--color-muted)">Total Lifetime Spend</span>
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            </div>
            <div class="text-2xl font-black" style="color: var(--color-text)">{{ $totalSpentDollars }}</div>
            <p class="text-xs mt-1" style="color: var(--color-muted)">Completed cafeteria orders</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Wallet Adjustment Card -->
        <div class="cafe-card p-5">
            <div class="pb-3 border-b border-white/10 mb-4">
                <h3 class="text-sm font-bold" style="color: var(--color-text)">Direct Wallet Adjustment</h3>
                <p class="text-xs" style="color: var(--color-muted)">Credit cash top-up or debit manual deduction</p>
            </div>

            <form action="{{ route('admin.users.adjust-wallet', $user) }}" method="POST" class="mb-6">
                @csrf
                <div class="mb-4">
                    <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Adjustment Type
                    </label>
                    <select name="type" required class="w-full px-3 py-2 text-sm rounded-lg border border-white/10 outline-none" style="background: var(--color-surface-sunken); color: var(--color-text)">
                        <option value="credit">Credit (+) Deposit / Top-up</option>
                        <option value="debit">Debit (-) Deduction / Penalty</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="amount" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Amount (in cents, e.g. 5000 = $50.00)
                    </label>
                    <input type="number" id="amount" name="amount" required min="1" step="1" placeholder="e.g. 1000 for $10.00"
                        class="w-full px-3 py-2 text-sm rounded-lg border border-white/10 outline-none"
                        style="background: var(--color-surface-sunken); color: var(--color-text)">
                </div>

                <div class="mb-5">
                    <label for="description" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
                        Audit Description *
                    </label>
                    <input type="text" id="description" name="description" required placeholder="Reason for top-up or adjustment"
                        class="w-full px-3 py-2 text-sm rounded-lg border border-white/10 outline-none"
                        style="background: var(--color-surface-sunken); color: var(--color-text)">
                </div>

                <button type="submit" class="btn-cafe w-full justify-center">
                    <span>Process Adjustment</span>
                </button>
            </form>

            @can('manage-platform-roles')
                <div class="pt-4 border-t border-black/10 dark:border-white/10">
                    <h4 class="text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--color-muted)">University Cafeteria Role</h4>
                    <form action="{{ route('admin.users.university-role', $user) }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        <label for="university_role" class="sr-only">University Role</label>
                        <select id="university_role" name="university_role" class="glass-select flex-1 px-3 py-2 text-xs">
                            <option value="">None (Standard / Vendor / Student)</option>
                            @foreach(\App\Enums\UniversityRole::cases() as $uniRole)
                                <option value="{{ $uniRole->value }}" @selected($user->university_role === $uniRole)>{{ $uniRole->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold shrink-0">Save Role</button>
                    </form>
                </div>
            @endcan

            @if($user->vendors->isNotEmpty())
                <div class="pt-4 mt-4 border-t border-black/10 dark:border-white/10">
                    <h4 class="text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--color-muted)">Vendor Memberships</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach($user->vendors as $memberVendor)
                            <a href="{{ route('admin.vendors.show', $memberVendor) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                                <span>{{ $memberVendor->name }}</span>
                                <span class="opacity-75">&middot; {{ $memberVendor->pivot->role->label() }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Recent Orders Card -->
        <div class="cafe-card overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-white/10">
                    <h3 class="text-sm font-bold" style="color: var(--color-text)">Recent Order History</h3>
                    <p class="text-xs" style="color: var(--color-muted)">Latest meals requested by this student</p>
                </div>

                <div class="divide-y divide-white/5">
                    @if($user->orders->isEmpty())
                        <div class="p-8 text-center" style="color: var(--color-muted)">
                            <p class="text-sm">No orders recorded yet</p>
                        </div>
                    @else
                        @foreach($user->orders as $order)
                            <div class="p-3.5 px-5 flex items-center justify-between hover:bg-white/[0.02] transition-colors text-xs">
                                <div>
                                    <strong class="font-bold block" style="color: var(--color-text)">Order #{{ $order->id }}</strong>
                                    <span class="text-[11px]" style="color: var(--color-muted)">
                                        {{ $order->created_at->format('M d, Y g:i A') }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    @include('partials.order-status-badge', ['order' => $order])
                                    <div class="font-bold text-sm mt-0.5" style="color: var(--color-text)">
                                        {{ $order->formatted_total }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Wallet Transaction Ledger -->
    @if($user->wallet && $user->wallet->transactions->count() > 0)
        <div class="cafe-card overflow-hidden">
            <div class="px-4 py-3 border-b border-black/8 dark:border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl border bg-emerald-500/12 border-emerald-500/20 text-emerald-600 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">Wallet Audit &amp; Transaction Ledger</h3>
                        <p class="text-xs truncate" style="color: var(--color-muted)">Historical ledger of prepaid balance movements</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 tabular-nums shrink-0" style="color: var(--color-muted)">
                    {{ $user->wallet->transactions->count() }} {{ \Illuminate\Support\Str::plural('entry', $user->wallet->transactions->count()) }}
                </span>
            </div>

            <div class="cafe-table-scroll cafe-scroll">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-white/10 uppercase tracking-wider text-[11px]" style="background: rgba(255, 255, 255, 0.02); color: var(--color-muted)">
                            <th class="px-5 py-3 font-semibold">Transaction Type</th>
                            <th class="px-5 py-3 font-semibold">Amount</th>
                            <th class="px-5 py-3 font-semibold">Description</th>
                            <th class="px-5 py-3 font-semibold">Balance After</th>
                            <th class="px-5 py-3 font-semibold">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach($user->wallet->transactions as $txn)
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="px-5 py-3">
                                    <span class="status-badge {{ $txn->type->isCredit() ? 'status-tone-emerald' : 'status-tone-rose' }}">
                                        {{ $txn->type->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-bold {{ $txn->type->isCredit() ? 'text-emerald-400' : 'text-rose-400' }}">
                                    {{ $txn->type->isCredit() ? '+' : '-' }}{{ $txn->formatted_amount }}
                                </td>
                                <td class="px-5 py-3" style="color: var(--color-muted)">
                                    {{ $txn->description }}
                                </td>
                                <td class="px-5 py-3 font-semibold" style="color: var(--color-text)">
                                    {{ $txn->formatted_balance_after }}
                                </td>
                                <td class="px-5 py-3 text-[11px]" style="color: var(--color-muted)">
                                    {{ $txn->created_at->format('M d, Y g:i A') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-admin.layouts.app>