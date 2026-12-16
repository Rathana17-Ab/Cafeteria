<?php

namespace App\Livewire\Counter;

use App\Enums\OrderStatus;
use App\Models\Counter;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The counter's live order queue.
 *
 * Polls for the orders this counter still owes the student, so a ticket that
 * lands while the screen is open appears without anyone refreshing. The status
 * buttons post back through the same OrderService the HTTP route uses, so a
 * counter cannot bypass the transition rules by working in the live view.
 */
class OrderQueue extends Component
{
    use WithPagination;

    /** Seconds between polls. Long enough to be cheap, short enough to feel live. */
    private const POLL_INTERVAL = 5;

    public Counter $counter;

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** Render live counter queue pagination with the shared pill bar. */
    public function paginationView(): string
    {
        return 'components.pagination.livewire-pill';
    }

    /**
     * Track the newest order this screen has seen, so a new arrival can be
     * announced rather than silently appearing.
     */
    public ?string $newestSeenAt = null;

    public function mount(Counter $counter): void
    {
        $this->counter = $counter;
        $this->newestSeenAt = $this->activeQueueBase()->max('created_at');
    }

    /**
     * Unfiltered active, kitchen-visible orders for this counter.
     */
    private function activeQueueBase(): Builder
    {
        return Order::query()
            ->where('counter_id', $this->counter->id)
            ->kitchenVisible()
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ]);
    }

    /**
     * Orders this counter still has to act on.
     */
    #[Computed]
    public function queue(): Builder
    {
        return $this->activeQueueBase()
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($inner): void {
                    $inner->where('reference_no', 'like', "%{$this->search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$this->search}%"));
                });
            });
    }

    public function render(): View
    {
        $newest = $this->activeQueueBase()->max('created_at');

        // Any change to the newest order counts as an arrival. Comparing against
        // null matters: the first order of the shift arrives onto an empty
        // queue, and that is the one the counter most needs telling about.
        $freshlyArrived = $newest !== null && $newest !== $this->newestSeenAt;

        if ($freshlyArrived) {
            $this->dispatch('counter-queue-updated');
        }

        $this->newestSeenAt = $newest;

        $stageCounts = $this->activeQueueBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $batchTotals = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->where('orders.counter_id', $this->counter->id)
            ->whereNotIn('orders.payment_status', [Order::PAYMENT_AWAITING, Order::PAYMENT_EXPIRED])
            ->whereIn('orders.status', [OrderStatus::Pending->value, OrderStatus::Preparing->value])
            ->groupBy('menu_items.id', 'menu_items.name')
            ->selectRaw('menu_items.name, SUM(order_items.quantity) as total_qty')
            ->orderByDesc('total_qty')
            ->limit(6)
            ->get();

        return view('livewire.counter.order-queue', [
            'orders' => $this->queue()->with(['user', 'items.menuItem'])->latest()->paginate(15),
            'stageCounts' => $stageCounts,
            'batchTotals' => $batchTotals,
            'announce' => $freshlyArrived,
            'pollInterval' => self::POLL_INTERVAL,
        ]);
    }

    /**
     * Move an order along the counter workflow.
     */
    public function advance(int $orderId, string $target): void
    {
        // Scoping the lookup to this counter is also what stops one counter
        // advancing another's order through the live endpoint: the row simply
        // is not there to be found.
        $order = Order::where('counter_id', $this->counter->id)->findOrFail($orderId);
        $targetStatus = OrderStatus::from($target);

        if ($order->isCashDue() && $targetStatus === OrderStatus::Completed) {
            $this->dispatch('toast', type: 'warning', message: 'Confirm cash payment received before marking this order Completed.');

            return;
        }

        if (! app(OrderService::class)->transition($order, $targetStatus)) {
            $this->dispatch('toast', type: 'warning', message: 'That order cannot move to that status.');

            return;
        }

        $this->dispatch(
            'toast',
            type: $targetStatus === OrderStatus::Cancelled ? 'info' : 'success',
            message: "Order #{$order->reference_no} updated to {$targetStatus->label()}."
        );
        $this->dispatch('counter-queue-updated');
    }

    /**
     * Record counter cash payment for a cash-due ticket directly from the live queue.
     */
    public function confirmCash(int $orderId): void
    {
        $order = Order::where('counter_id', $this->counter->id)->findOrFail($orderId);
        $staff = Auth::user();

        if (! $staff || ! app(PaymentService::class)->confirmCashPayment($order, $staff)) {
            $this->dispatch('toast', type: 'warning', message: 'This order is not awaiting cash payment.');

            return;
        }

        $this->dispatch('toast', type: 'success', message: "Cash payment confirmed for #{$order->reference_no}.");
        $this->dispatch('counter-queue-updated');
    }

    public function updated(string $property): void
    {
        if ($property === 'statusFilter' || $property === 'search') {
            $this->resetPage();
        }
    }
}
