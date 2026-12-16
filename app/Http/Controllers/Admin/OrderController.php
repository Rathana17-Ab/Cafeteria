<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $rawStatusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = [
            'all' => (int) $rawStatusCounts->sum(),
            'pending' => (int) ($rawStatusCounts['pending'] ?? 0),
            'preparing' => (int) ($rawStatusCounts['preparing'] ?? 0),
            'ready' => (int) ($rawStatusCounts['ready'] ?? 0),
            'completed' => (int) ($rawStatusCounts['completed'] ?? 0),
            'cancelled' => (int) ($rawStatusCounts['cancelled'] ?? 0),
        ];

        $query = Order::with(['user.wallet', 'items.menuItem', 'counter']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('counter')) {
            $query->where('counter_id', $request->integer('counter'));
        }

        if ($request->filled('slot')) {
            $query->where('pickup_slot', $request->string('slot')->value());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
                if (ctype_digit($search)) {
                    $q->orWhere('id', $search);
                }
                $q->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        $sort = $request->string('sort')->value();
        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'highest') {
            $query->orderByDesc('total_amount')->latest();
        } elseif ($sort === 'lowest') {
            $query->orderBy('total_amount')->latest();
        } else {
            $query->latest();
        }

        $kitchenStatusCounts = Order::query()
            ->kitchenVisible()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $todayStart = now()->startOfDay();
        $todayStats = Order::query()
            ->kitchenVisible()
            ->where('created_at', '>=', $todayStart)
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed_today")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END), 0) as revenue_today")
            ->first();

        $kitchenPending = (int) ($kitchenStatusCounts['pending'] ?? 0);
        $kitchenPreparing = (int) ($kitchenStatusCounts['preparing'] ?? 0);
        $kitchenReady = (int) ($kitchenStatusCounts['ready'] ?? 0);

        $orderStats = [
            'active_queue' => $kitchenPending + $kitchenPreparing + $kitchenReady,
            'pending' => $kitchenPending,
            'preparing' => $kitchenPreparing,
            'ready' => $kitchenReady,
            'completed_today' => (int) ($todayStats->completed_today ?? 0),
            'revenue_today' => (int) round((float) ($todayStats->revenue_today ?? 0)),
        ];

        $orders = $query->paginate(20)->withQueryString();
        $counters = \App\Models\Counter::orderBy('name')->get();
        $pickupSlots = Order::pickupSlotOptions();

        return view('admin.orders.index', compact('orders', 'counters', 'pickupSlots', 'statusCounts', 'orderStats'));
    }

    public function show(Order $order): View
    {
        $order->load(['user.wallet', 'counter', 'items.menuItem.category']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, OrderService $orders): mixed
    {
        $target = OrderStatus::from($request->validated('status'));

        if ($order->isCashDue() && $target === OrderStatus::Completed) {
            $message = 'Please confirm cash payment received before marking this order Completed.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        if (! $orders->transition($order, $target)) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => "An order cannot move from {$order->status->label()} to that status."], 422);
            }

            return back()->with('error', "An order cannot move from {$order->status->label()} to that status.");
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'status' => $order->status->value]);
        }

        return back()->with('success', 'Order status updated!');
    }

    public function confirmCash(Order $order, \App\Services\PaymentService $payments): RedirectResponse
    {
        if (! $payments->confirmCashPayment($order, auth()->user())) {
            return back()->with('error', 'This order is not awaiting cash payment.');
        }

        return back()->with('success', "Cash payment confirmed for #{$order->reference_no}.");
    }
}
