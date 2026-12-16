@php
    $aBadge = match ($agreement->status) {
        \App\Enums\AgreementStatus::Active => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
        \App\Enums\AgreementStatus::PendingApproval => 'bg-amber-500/12 text-amber-700 dark:text-amber-300 border-amber-500/25',
        \App\Enums\AgreementStatus::Draft => 'bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border-indigo-500/25',
        \App\Enums\AgreementStatus::Terminated => 'bg-rose-500/12 text-rose-700 dark:text-rose-300 border-rose-500/25',
        default => 'bg-black/5 dark:bg-white/10 text-slate-600 dark:text-zinc-300 border-black/10 dark:border-white/15',
    };
@endphp

<x-admin.layouts.app :title="$agreement->agreement_code">
    <x-admin.page-header
        :eyebrow="'CONCESSION CONTRACT · ' . $agreement->agreement_code"
        :title="$agreement->title"
        :description="'Inspect frozen commercial terms, approval history, and ' . number_format($ordersCount) . ' snapped orders.'"
        tone="cyan"
        :badge="$agreement->status->label()"
        :badge-class="$aBadge"
        scope="Contract Audit"
    >
        <x-slot:actions>
            <a href="{{ route('admin.agreements.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">All Agreements</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="cafe-card p-4 mb-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="font-mono text-sm font-extrabold text-indigo-600 dark:text-indigo-300">{{ $agreement->agreement_code }}</span>
                <h2 class="text-lg font-bold tracking-tight" style="color: var(--color-text)">{{ $agreement->title }}</h2>
                <span class="{{ $agreement->status->badgeClass() }}">
                    {{ $agreement->status->label() }}
                </span>
            </div>
            <p class="text-xs mt-1" style="color: var(--color-muted)">
                Vendor: <a href="{{ route('admin.vendors.show', $agreement->vendor) }}" class="font-semibold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $agreement->vendor?->name }}</a>
                &middot; Counter: <span class="font-semibold" style="color: var(--color-text)">{{ $agreement->counter?->name }}</span>
                &middot; {{ number_format($ordersCount) }} orders snapped to this agreement
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            @can('update', $agreement)
                <a href="{{ route('admin.agreements.edit', $agreement) }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">Edit Draft</a>
            @endcan
            @can('submit', $agreement)
                <form action="{{ route('admin.agreements.submit', $agreement) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-cafe rounded-full px-4 py-1.5 text-xs font-semibold">Submit for Approval</button>
                </form>
            @endcan
            <a href="{{ route('admin.agreements.index') }}" class="btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold">All Agreements</a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-7 flex flex-col gap-4">
            <x-table-card title="Commercial Terms &amp; Lifecycle" subtitle="Frozen contract metadata &amp; approval workflow" accent="indigo">
                <div class="p-5 grid sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Effective Dates</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">
                            {{ $agreement->effective_from->format('M d, Y') }} &ndash; {{ $agreement->effective_to ? $agreement->effective_to->format('M d, Y') : 'Ongoing' }}
                        </p>
                    </div>
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Fixed Rent</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">
                            {{ $agreement->formatted_fixed_rent }} <span class="font-normal text-xs" style="color: var(--color-muted)">({{ $agreement->rent_cycle->label() }})</span>
                        </p>
                    </div>
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Commission Rule</span>
                        <p class="font-bold text-sm mt-0.5" style="color: var(--color-text)">
                            {{ $agreement->commission_type->label() }} &middot; {{ $agreement->commissionPercentLabel() }} + {{ $agreement->formatted_commission_fixed }}/order
                        </p>
                    </div>
                    <div>
                        <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Approvals &amp; Sign-Off</span>
                        <p class="text-xs mt-0.5" style="color: var(--color-text)">
                            Created by: {{ $agreement->creator?->name ?? 'System' }}<br>
                            Approved by: {{ $agreement->approver?->name ?? 'Pending' }}
                            @if($agreement->approved_at) ({{ $agreement->approved_at->format('M d, Y') }}) @endif
                        </p>
                    </div>
                    @if($agreement->terms_summary)
                        <div class="sm:col-span-2 pt-3 border-t border-black/10 dark:border-white/10">
                            <span class="uppercase tracking-wider text-[10.5px] font-semibold" style="color: var(--color-muted)">Terms Summary</span>
                            <p class="text-xs mt-1 whitespace-pre-line" style="color: var(--color-body)">{{ $agreement->terms_summary }}</p>
                        </div>
                    @endif
                    @if($agreement->termination_reason)
                        <div class="sm:col-span-2 pt-3 border-t border-black/10 dark:border-white/10">
                            <span class="uppercase tracking-wider text-[10.5px] font-semibold text-rose-600 dark:text-rose-400">Termination Record</span>
                            <p class="text-xs mt-1" style="color: var(--color-body)">
                                {{ $agreement->termination_reason }}
                                @if($agreement->supersededBy)
                                    &middot; Superseded by <a href="{{ route('admin.agreements.show', $agreement->supersededBy) }}" class="font-mono font-semibold text-indigo-600 dark:text-indigo-300 hover:underline">{{ $agreement->supersededBy->agreement_code }}</a>
                                @endif
                            </p>
                        </div>
                    @endif
                </div>

                @if(auth()->user()?->can('approve', $agreement) || auth()->user()?->can('terminate', $agreement))
                    <div class="p-4 border-t border-black/10 dark:border-white/10 flex flex-col sm:flex-row gap-4" style="background: var(--color-surface-sunken)">
                        @can('approve', $agreement)
                            <form action="{{ route('admin.agreements.approve', $agreement) }}" method="POST" class="flex-1 space-y-2">
                                @csrf
                                <label class="inline-flex items-center gap-2 text-xs" style="color: var(--color-text)">
                                    <input type="checkbox" name="supersede_overlapping" value="1" class="rounded">
                                    <span>Supersede overlapping active contract on this counter</span>
                                </label>
                                <button type="submit" class="btn-cafe rounded-full px-4 py-2 text-xs font-semibold w-full justify-center">Approve &amp; Activate Agreement</button>
                            </form>
                        @endcan

                        @can('terminate', $agreement)
                            <form action="{{ route('admin.agreements.terminate', $agreement) }}" method="POST" class="flex-1 space-y-2">
                                @csrf
                                <label for="termination_reason" class="sr-only">Termination Reason</label>
                                <input id="termination_reason" type="text" name="termination_reason" required placeholder="Reason for termination..." class="glass-input w-full px-3 py-1.5 text-xs">
                                <button type="submit" class="btn-ghost rounded-full px-4 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 w-full justify-center">Terminate Agreement</button>
                            </form>
                        @endcan
                    </div>
                @endif
            </x-table-card>
        </div>

        <div class="xl:col-span-5">
            <x-table-card title="Immutable Audit History" subtitle="Every creation, term edit, and status change" :badge="$agreement->logs->count() . ' events'" accent="emerald">
                @if($agreement->logs->isEmpty())
                    <div class="p-6 text-center text-xs" style="color: var(--color-muted)">No audit entries recorded.</div>
                @else
                    <div class="divide-y divide-black/6 dark:divide-white/8">
                        @foreach($agreement->logs as $log)
                            <div class="px-4 py-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold uppercase tracking-wider text-[10.5px] text-indigo-600 dark:text-indigo-300">{{ str_replace('_', ' ', $log->action) }}</span>
                                    <span class="text-[10.5px]" style="color: var(--color-muted)">{{ $log->created_at?->format('M d, Y H:i') }}</span>
                                </div>
                                <p class="text-[11px] mt-0.5" style="color: var(--color-text)">
                                    Actor: {{ $log->actor?->name ?? 'System' }}
                                    @if($log->previous_status && $log->new_status)
                                        &middot; {{ $log->previous_status }} &rarr; {{ $log->new_status }}
                                    @endif
                                </p>
                                @if($log->notes)
                                    <p class="text-[11px] mt-1" style="color: var(--color-muted)">{{ $log->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-table-card>
        </div>
    </div>
</x-admin.layouts.app>
