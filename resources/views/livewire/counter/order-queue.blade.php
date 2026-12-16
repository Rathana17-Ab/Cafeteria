<div wire:poll.{{ $pollInterval }}s>
    @if ($announce)
        <div class="mb-4 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2 bg-cyan-500/12 text-cyan-800 dark:text-cyan-200 border border-cyan-500/30" role="status">
            <span class="w-2 h-2 rounded-full bg-cyan-500 animate-pulse" aria-hidden="true"></span>
            <span>A new order just came in.</span>
        </div>
    @endif

    @php
        $pCount = (int) ($stageCounts['pending'] ?? 0);
        $cCount = (int) ($stageCounts['preparing'] ?? 0);
        $rCount = (int) ($stageCounts['ready'] ?? 0);
        $allCount = $pCount + $cCount + $rCount;
    @endphp

    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap items-center gap-2">
            <div class="saas-presets-row" style="margin-top: 0; padding-top: 0; border-top: none;" role="group" aria-label="Filter queue stage">
                <button type="button" wire:click="$set('statusFilter', '')"
                    class="saas-preset-pill cursor-pointer {{ $statusFilter === '' ? 'is-active' : '' }}">
                    All Active ({{ $allCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'pending')"
                    class="saas-preset-pill cursor-pointer {{ $statusFilter === 'pending' ? 'is-active' : '' }}">
                    Pending ({{ $pCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'preparing')"
                    class="saas-preset-pill cursor-pointer {{ $statusFilter === 'preparing' ? 'is-active' : '' }}">
                    Preparing ({{ $cCount }})
                </button>
                <button type="button" wire:click="$set('statusFilter', 'ready')"
                    class="saas-preset-pill cursor-pointer {{ $statusFilter === 'ready' ? 'is-active' : '' }}">
                    Ready ({{ $rCount }})
                </button>
            </div>

            <div class="saas-search-wrap" style="min-width: 260px; max-width: 320px;">
                <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search"
                       wire:model.live.debounce.250ms="search"
                       class="saas-search-input"
                       placeholder="Search ticket or student..."
                       aria-label="Search live queue">
            </div>
        </div>

        @if ($batchTotals->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="font-semibold uppercase tracking-wider text-[10px]" style="color: var(--color-muted)">Fire Batch:</span>
                @foreach ($batchTotals as $batch)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25 tabular-nums">
                        {{ (int) $batch->total_qty }}&times; {{ $batch->name }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="cafe-table-scroll cafe-scroll -mx-4">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-y border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] uppercase tracking-wider text-[11px]" style="color: var(--color-muted)">
                    <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">Ticket &amp; Slot</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Student</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Items &amp; Notes</th>
                    <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">Total</th>
                    <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">Status</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/5 dark:divide-white/5">
                @forelse ($orders as $order)
                    @php
                        $statusVal = $order->status->value;
                    @endphp
                    <tr wire:key="order-{{ $order->id }}" class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <a href="{{ route('counter.orders.show', [$counter, $order]) }}" class="font-mono font-bold text-xs text-cyan-700 dark:text-cyan-400 hover:underline block">
                                #{{ $order->reference_no ?? $order->id }}
                            </a>
                            <span class="inline-flex mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-black/5 dark:bg-white/8 border border-black/10 dark:border-white/10" style="color: var(--color-muted)">
                                {{ $order->pickupSlotLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            <strong class="font-bold text-xs block truncate max-w-[150px]" style="color: var(--color-text)">{{ $order->user?->name ?? 'Unknown' }}</strong>
                            @if($order->user?->email)
                                <span class="text-[11px] block truncate max-w-[160px]" style="color: var(--color-muted)">{{ $order->user->email }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex flex-wrap gap-1 max-w-[260px]">
                                @foreach ($order->items as $item)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] bg-black/5 dark:bg-white/8" style="color: var(--color-text)">
                                        {{ $item->quantity }}&times; {{ $item->menuItem?->name ?? 'Removed item' }}
                                    </span>
                                    @if (is_array($item->customizations) && $item->customizations !== [])
                                        @php($customLabels = \App\Support\StudentCartSummary::formatCustomizationLabels($item->customizations))
                                        @if ($customLabels !== [])
                                            <span class="w-full text-[10px] pl-1" style="color: var(--color-muted)">{{ implode(' · ', $customLabels) }}</span>
                                        @endif
                                    @endif
                                @endforeach
                            </div>
                            @if (filled($order->notes))
                                <p class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-500/12 text-amber-800 dark:text-amber-300 border border-amber-500/25 max-w-[240px] truncate" title="{{ $order->notes }}">
                                    Note: {{ $order->notes }}
                                </p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <strong class="font-bold text-xs tabular-nums block" style="color: var(--color-text)">{{ $order->formatted_total }}</strong>
                            <span class="text-[10px] tabular-nums block" style="color: var(--color-muted)">{{ \App\Support\Money::formatKhr($order->total_amount) }}</span>
                            @if ($order->isCashDue())
                                <span class="status-badge status-tone-amber mt-1">Cash Due</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <div class="status-select-wrap">
                                <select
                                    data-native-select
                                    data-queue-select
                                    data-current-status="{{ $order->status->value }}"
                                    data-order-id="{{ $order->id }}"
                                    data-order-ref="{{ $order->reference_no }}"
                                    data-order-total="{{ $order->formatted_total }}"
                                    data-order-paid="{{ $order->isPaid() ? '1' : '0' }}"
                                    aria-label="Update status for order {{ $order->reference_no }}"
                                    class="status-select status-tone-{{ $order->status->tone() }} status-badge--live"
                                >
                                    @foreach(array_merge([$order->status], $order->status->allowedTransitions()) as $optStatus)
                                        <option value="{{ $optStatus->value }}" @selected($order->status === $optStatus)>
                                            {{ $optStatus->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                @if ($order->isCashDue() && $order->status !== \App\Enums\OrderStatus::Cancelled)
                                    <button type="button"
                                            class="btn-ghost rounded-full py-1 px-3 text-xs text-emerald-700 dark:text-emerald-300 border-emerald-500/30 bg-emerald-500/12 hover:bg-emerald-500/20 cursor-pointer"
                                            wire:click="confirmCash({{ $order->id }})"
                                            wire:loading.attr="disabled">
                                        Confirm Cash
                                    </button>
                                @endif
                                @foreach ($order->status->allowedTransitions() as $next)
                                    @if ($next === \App\Enums\OrderStatus::Cancelled)
                                        <button type="button"
                                                class="btn-ghost rounded-full py-1 px-2.5 text-xs text-rose-700 dark:text-rose-300 border-rose-500/30 hover:bg-rose-500/12 cursor-pointer"
                                                wire:click="advance({{ $order->id }}, '{{ $next->value }}')"
                                                data-queue-cancel
                                                data-order-id="{{ $order->id }}"
                                                data-order-ref="{{ $order->reference_no }}"
                                                data-order-total="{{ $order->formatted_total }}"
                                                data-order-paid="{{ $order->isPaid() ? '1' : '0' }}"
                                                wire:loading.attr="disabled">
                                            {{ $next->label() }}
                                        </button>
                                    @else
                                        <button type="button"
                                                class="btn-cafe rounded-full py-1 px-3 text-xs cursor-pointer"
                                                wire:click="advance({{ $order->id }}, '{{ $next->value }}')"
                                                wire:loading.attr="disabled">
                                            {{ $next->label() }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-xs" style="color: var(--color-muted)">
                            Nothing waiting. New orders appear here on their own.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="cafe-table-footer mt-2 -mx-4 -mb-4">
        {{ $orders->links() }}
    </div>

    @once
        <script>
            (function () {
                if (window.__counterQueueCancelBound) return;
                window.__counterQueueCancelBound = true;

                document.addEventListener('change', async function (event) {
                    const select = event.target instanceof Element ? event.target.closest('[data-queue-select]') : null;
                    if (!select) return;

                    const nextStatus = select.value;
                    const prevStatus = select.dataset.currentStatus || 'pending';
                    if (!nextStatus || nextStatus === prevStatus) return;

                    const orderId = Number(select.dataset.orderId);
                    const ref = select.dataset.orderRef || ('#' + orderId);
                    const total = select.dataset.orderTotal || '';
                    const isPaid = select.dataset.orderPaid === '1';

                    if (nextStatus === 'cancelled') {
                        let confirmed = true;
                        if (window.CampusConfirm && typeof window.CampusConfirm.open === 'function') {
                            confirmed = await window.CampusConfirm.open({
                                title: 'Cancel Order Ticket',
                                eyebrow: 'Order Cancellation',
                                tone: 'warning',
                                itemLabel: 'Ticket',
                                item: total ? `${ref} · ${total}` : ref,
                                message: isPaid
                                    ? 'This order will be cancelled and removed from the kitchen queue. Paid wallet charges will be refunded automatically.'
                                    : 'This order will be cancelled and removed from the kitchen queue.',
                                impact: 'Once cancelled, this ticket cannot be reopened.',
                                confirmLabel: 'Cancel Order',
                                cancelLabel: 'Keep Order',
                            });
                        } else {
                            confirmed = window.confirm(`Cancel order ${ref}?`);
                        }

                        if (!confirmed) {
                            select.value = prevStatus;
                            return;
                        }
                    }

                    const root = select.closest('[wire\\:id]');
                    if (root && window.Livewire) {
                        window.Livewire.find(root.getAttribute('wire:id')).call('advance', orderId, nextStatus);
                    }
                });

                document.addEventListener('click', async function (event) {
                    const button = event.target instanceof Element ? event.target.closest('[data-queue-cancel]') : null;
                    if (!button) return;

                    event.preventDefault();
                    event.stopImmediatePropagation();

                    const orderId = Number(button.dataset.orderId);
                    const ref = button.dataset.orderRef || ('#' + orderId);
                    const total = button.dataset.orderTotal || '';
                    const isPaid = button.dataset.orderPaid === '1';

                    let confirmed = true;
                    if (window.CampusConfirm && typeof window.CampusConfirm.open === 'function') {
                        confirmed = await window.CampusConfirm.open({
                            title: 'Cancel Order Ticket',
                            eyebrow: 'Order Cancellation',
                            tone: 'warning',
                            itemLabel: 'Ticket',
                            item: total ? `${ref} · ${total}` : ref,
                            message: isPaid
                                ? 'This order will be cancelled and removed from the kitchen queue. Paid wallet charges will be refunded automatically.'
                                : 'This order will be cancelled and removed from the kitchen queue.',
                            impact: 'Once cancelled, this ticket cannot be reopened.',
                            confirmLabel: 'Cancel Order',
                            cancelLabel: 'Keep Order',
                        });
                    } else {
                        confirmed = window.confirm(`Cancel order ${ref}?`);
                    }

                    if (!confirmed) return;

                    const root = button.closest('[wire\\:id]');
                    if (root && window.Livewire) {
                        window.Livewire.find(root.getAttribute('wire:id')).call('advance', orderId, 'cancelled');
                    }
                }, true);
            })();
        </script>
    @endonce
</div>
