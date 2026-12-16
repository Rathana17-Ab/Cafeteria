<?php

namespace App\Http\Controllers\Counter;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\UpdateOrderStatusRequest;
use App\Models\Counter;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        $query = $counter->orders()->kitchenVisible()->with(['user', 'items.menuItem']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('slot')) {
            $query->where('pickup_slot', $request->string('slot')->value());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        match ($request->string('sort')->value()) {
            'oldest' => $query->oldest(),
            'highest' => $query->orderByDesc('total_amount'),
            'lowest' => $query->orderBy('total_amount'),
            default => $query->latest(),
        };

        $orders = $query->paginate(20)->withQueryString();

        $baseScope = $counter->orders()->kitchenVisible();
        $rawCounts = (clone $baseScope)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pendingCount = (int) ($rawCounts['pending'] ?? 0);
        $preparingCount = (int) ($rawCounts['preparing'] ?? 0);
        $readyCount = (int) ($rawCounts['ready'] ?? 0);
        $completedCount = (int) ($rawCounts['completed'] ?? 0);
        $cancelledCount = (int) ($rawCounts['cancelled'] ?? 0);

        $statusCounts = [
            'all' => $pendingCount + $preparingCount + $readyCount + $completedCount + $cancelledCount,
            'pending' => $pendingCount,
            'preparing' => $preparingCount,
            'ready' => $readyCount,
            'completed' => $completedCount,
            'cancelled' => $cancelledCount,
        ];

        $orderStats = [
            'active_queue' => $pendingCount + $preparingCount + $readyCount,
            'pending' => $pendingCount,
            'preparing' => $preparingCount,
            'ready' => $readyCount,
            'completed_today' => (clone $baseScope)
                ->where('status', 'completed')
                ->whereDate('updated_at', today())
                ->count(),
            'revenue_today' => (int) (clone $baseScope)
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->sum('total_amount'),
        ];

        $pickupSlots = Order::pickupSlotOptions();

        return view('counter.orders.index', compact('counter', 'orders', 'orderStats', 'statusCounts', 'pickupSlots'));
    }

    public function show(Counter $counter, Order $order): View
    {
        if ($order->counter_id !== $counter->id) {
            abort(403, 'This order does not belong to this counter.');
        }

        $order->load(['user.wallet', 'items.menuItem.category']);

        return view('counter.orders.show', compact('counter', 'order'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Counter $counter, Order $order, OrderService $orders): RedirectResponse
    {
        if ($order->counter_id !== $counter->id) {
            abort(403, 'This order does not belong to this counter.');
        }

        $target = OrderStatus::from($request->validated('status'));

        if ($order->isCashDue() && $target === OrderStatus::Completed) {
            return back()->with('error', 'Please confirm cash payment received before marking this order Completed.');
        }

        if (! $orders->transition($order, $target)) {
            return back()->with('error', "An order cannot move from {$order->status->label()} to that status.");
        }

        return back()->with('success', 'Order status updated!');
    }

    public function confirmCash(Counter $counter, Order $order, PaymentService $payments): RedirectResponse
    {
        if ($order->counter_id !== $counter->id) {
            abort(403, 'This order does not belong to this counter.');
        }

        if (! $payments->confirmCashPayment($order, Auth::user())) {
            return back()->with('error', 'This order is not awaiting cash payment.');
        }

        return back()->with('success', "Cash payment confirmed for #{$order->reference_no}.");
    }
}
