<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientFunds;
use App\Models\Counter;
use App\Models\Order;
use App\Models\PromoCode;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\StudentCartSummary;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Throwable;

class OrderController extends Controller
{
    public function checkout(): View|RedirectResponse
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('menu.index')->with('error', 'Your cart is empty!');
        }

        $cartSummary = StudentCartSummary::forSession();
        $items = $cartSummary['items'];
        $total = $cartSummary['total'];

        $counterGroups = [];
        $counterIds = [];

        foreach ($items as $entry) {
            $menuItem = $entry['item'];
            $quantity = $entry['quantity'];
            $subtotal = $entry['subtotal'];

            $cid = $menuItem->counter_id ? (int) $menuItem->counter_id : 0;
            if ($cid > 0) {
                $counterIds[] = $cid;
            }
            if (! isset($counterGroups[$cid])) {
                $counterGroups[$cid] = [
                    'counter' => $menuItem->counter,
                    'name' => $menuItem->counter->name ?? 'Main Counter',
                    'location' => $menuItem->counter?->location,
                    'items_count' => 0,
                    'subtotal' => 0.0,
                ];
            }
            $counterGroups[$cid]['items_count'] += (int) $quantity;
            $counterGroups[$cid]['subtotal'] += (float) $subtotal;
        }

        // Measure live queue congestion per station so the student sees realistic wait times.
        $queueMetrics = Order::liveQueueMetricsForCounters($counterIds);

        foreach ($counterGroups as $cid => &$group) {
            $metric = $queueMetrics->get((int) $cid, ['orders_ahead' => 0, 'est_wait_mins' => 4]);
            $group['orders_ahead'] = $metric['orders_ahead'];
            $group['est_wait_mins'] = $metric['est_wait_mins'];
        }
        unset($group);

        $wallet = Auth::user()->wallet;
        $balance = $wallet ? $wallet->balance : 0;
        $pickupSlots = Order::pickupSlotOptions();
        $promoCodes = PromoCode::where('is_active', true)->orderBy('min_order_amount')->get();

        return view('orders.checkout', compact(
            'items',
            'total',
            'balance',
            'pickupSlots',
            'counterGroups',
            'cartSummary',
            'promoCodes',
        ));
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('menu.index')->with('error', 'Your cart is empty!');
        }

        $validated = $request->validate([
            'pickup_slot' => ['nullable', 'string', Rule::in(array_keys(Order::pickupSlotOptions()))],
            'service_mode' => ['nullable', 'string', Rule::in(array_keys(Order::serviceModeOptions()))],
            'payment_method' => ['nullable', 'string', Rule::in(array_keys(Order::paymentMethodOptions()))],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'redeem_bite_points' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = Auth::user();

        try {
            $created = $orders->placeSplitByCounter(
                $user,
                $cart,
                $validated['notes'] ?? null,
                $validated['pickup_slot'] ?? 'asap',
                [
                    'customizations' => session()->get('cart_options', []),
                    'service_mode' => $validated['service_mode'] ?? 'pickup',
                    'payment_method' => $validated['payment_method'] ?? 'campus_wallet',
                    'promo_code' => $validated['promo_code'] ?? session()->get('promo_code'),
                    'redeem_bite_points' => array_key_exists('redeem_bite_points', $validated)
                        ? (bool) $validated['redeem_bite_points']
                        : (bool) session()->get('redeem_bite_points', false),
                ],
            );
        } catch (InsufficientFunds) {
            return back()->with('error', 'Insufficient wallet balance!');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            // Without this the catch turns every failure into the same bland
            // message, which is how a broken ledger insert shipped unnoticed.
            report($e);

            return back()->with('error', 'Something went wrong. Please try again.');
        }

        session()->forget(['cart', 'cart_options', 'promo_code', 'redeem_bite_points']);

        $firstOrder = $created->first();
        if ($firstOrder && $firstOrder->isAwaitingPayment() && $firstOrder->payment_id) {
            return redirect()
                ->route('payments.khqr.show', $firstOrder->payment_id)
                ->with('info', 'Scan the Bakong KHQR code below to complete payment and send your order to the kitchen.');
        }

        if ($created->count() === 1) {
            return redirect()
                ->route('orders.show', $firstOrder)
                ->with('success', $firstOrder->isCashDue()
                    ? 'Order sent to kitchen! Please pay cash at the counter before pickup.'
                    : 'Order placed! Track live kitchen prep & pickup status below.');
        }

        $refs = $created->pluck('reference_no')->implode(', ');

        return redirect()
            ->route('orders.index')
            ->with('success', "Split across {$created->count()} counter tickets ({$refs}) so each kitchen prepares your items in parallel!");
    }

    public function show(Order $order): View
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->load(['items.menuItem', 'counter']);
        $queueSnapshot = $this->buildQueueSnapshot($order);

        return view('orders.show', compact('order', 'queueSnapshot'));
    }

    /**
     * Live JSON polling payload for the student order tracker.
     */
    public function liveStatus(Order $order): JsonResponse
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->loadMissing('counter');

        return response()->json($this->buildQueueSnapshot($order));
    }

    /**
     * Allow the student to cancel a pending order before kitchen prep starts.
     */
    public function cancel(Order $order, OrderService $orders, PaymentService $payments): RedirectResponse
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status !== OrderStatus::Pending) {
            return back()->with('error', 'This order is already being prepared or completed and cannot be cancelled here.');
        }

        if ($order->isAwaitingPayment() && $order->payment) {
            $payments->cancelPayment($order->payment);

            return redirect()
                ->route('orders.show', $order)
                ->with('success', "Order #{$order->reference_no} cancelled.");
        }

        $wasWalletPaid = $order->payment_method === 'campus_wallet' && $order->isPaid();

        if (! $orders->transition($order, OrderStatus::Cancelled)) {
            return back()->with('error', 'Unable to cancel this order right now.');
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', $wasWalletPaid
                ? "Order #{$order->reference_no} cancelled and refunded to your wallet."
                : "Order #{$order->reference_no} cancelled.");
    }

    public function index(): View
    {
        $orders = Auth::user()->orders()->with(['items.menuItem', 'counter'])->latest()->paginate(10)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    /**
     * Public TV Pickup Display for Dining Hall Monitors.
     * Supports optional ?counter=<slug|id> and ?kiosk=1 query parameters.
     */
    public function pickupBoard(Request $request): View
    {
        $selectedCounter = $this->resolvePickupBoardCounter($request);
        $counters = Counter::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'location']);

        $preparingOrders = Order::query()
            ->with('counter')
            ->kitchenVisible()
            ->when($selectedCounter, fn ($q) => $q->where('counter_id', $selectedCounter->id))
            ->where('status', OrderStatus::Preparing)
            ->latest('updated_at')
            ->take(16)
            ->get();

        $readyOrders = Order::query()
            ->with('counter')
            ->kitchenVisible()
            ->when($selectedCounter, fn ($q) => $q->where('counter_id', $selectedCounter->id))
            ->where('status', OrderStatus::Ready)
            ->latest('updated_at')
            ->take(16)
            ->get();

        $kioskMode = $request->boolean('kiosk');

        return view('orders.pickup-board', compact(
            'preparingOrders',
            'readyOrders',
            'counters',
            'selectedCounter',
            'kioskMode',
        ));
    }

    /**
     * Real-time JSON data endpoint for TV Board live polling.
     */
    public function pickupBoardData(Request $request): JsonResponse
    {
        $selectedCounter = $this->resolvePickupBoardCounter($request);

        $preparing = Order::query()
            ->with('counter')
            ->kitchenVisible()
            ->when($selectedCounter, fn ($q) => $q->where('counter_id', $selectedCounter->id))
            ->where('status', OrderStatus::Preparing)
            ->latest('updated_at')
            ->take(16)
            ->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'code' => $o->pickupCode(),
                'ref' => $o->reference_no ?? ('#'.$o->id),
                'counter' => $o->counter->name ?? 'Main Counter',
                'location' => $o->counter?->location,
                'pickup_slot' => $o->pickupSlotLabel(),
            ]);

        $ready = Order::query()
            ->with('counter')
            ->kitchenVisible()
            ->when($selectedCounter, fn ($q) => $q->where('counter_id', $selectedCounter->id))
            ->where('status', OrderStatus::Ready)
            ->latest('updated_at')
            ->take(16)
            ->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'code' => $o->pickupCode(),
                'ref' => $o->reference_no ?? ('#'.$o->id),
                'counter' => $o->counter->name ?? 'Main Counter',
                'location' => $o->counter?->location,
                'pickup_slot' => $o->pickupSlotLabel(),
                'is_recent' => $o->updated_at !== null && $o->updated_at->greaterThanOrEqualTo(now()->subSeconds(45)),
                'ready_ago' => $o->updated_at?->diffForHumans(short: true) ?? 'now',
            ]);

        return response()->json([
            'preparing' => $preparing,
            'ready' => $ready,
            'counter_filter' => $selectedCounter?->slug,
            'counter_name' => $selectedCounter?->name,
            'server_time' => now()->format('h:i:s A'),
        ]);
    }

    private function resolvePickupBoardCounter(Request $request): ?Counter
    {
        $param = trim((string) $request->query('counter', ''));
        if ($param === '') {
            return null;
        }

        return Counter::query()
            ->where('slug', $param)
            ->when(ctype_digit($param), fn ($q) => $q->orWhere('id', (int) $param))
            ->first();
    }

    /**
     * Build live queue position and wait estimate for a student order.
     *
     * @return array{
     *     status: string,
     *     status_label: string,
     *     pickup_slot_label: string,
     *     counter_name: string,
     *     counter_location: ?string,
     *     orders_ahead: int,
     *     estimated_wait_mins: int,
     *     can_cancel: bool,
     *     updated_at_human: string,
     * }
     */
    private function buildQueueSnapshot(Order $order): array
    {
        $ahead = 0;

        if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Preparing], true)) {
            $ahead = Order::query()
                ->when($order->counter_id !== null, fn ($q) => $q->where('counter_id', $order->counter_id))
                ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Preparing->value])
                ->where('id', '<', $order->id)
                ->count();
        }

        $estWait = match ($order->status) {
            OrderStatus::Pending => ($ahead + 1) * 4,
            OrderStatus::Preparing => max(2, ($ahead + 1) * 2),
            default => 0,
        };

        return [
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'pickup_slot_label' => $order->pickupSlotLabel(),
            'counter_name' => $order->counter->name ?? 'Main Counter',
            'counter_location' => $order->counter?->location,
            'orders_ahead' => $ahead,
            'estimated_wait_mins' => $estWait,
            'can_cancel' => $order->status === OrderStatus::Pending,
            'updated_at_human' => $order->updated_at?->diffForHumans() ?? 'just now',
        ];
    }
}
