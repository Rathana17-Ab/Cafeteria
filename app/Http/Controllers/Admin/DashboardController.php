<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\DashboardStats;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardStats $stats,
    ) {}

    public function index(): View
    {
        $byStatus = $this->stats->byStatus();
        $stats = $this->stats->summary($byStatus);

        $recentOrders = Order::query()
            ->with(['user.wallet', 'items.menuItem', 'counter'])
            ->latest()
            ->take(30)
            ->get();

        $popularItems = MenuItem::query()
            ->withCount('orderItems')
            ->orderByDesc('order_items_count')
            ->take(6)
            ->get();

        // Derive live kitchen batch prep totals directly from already-loaded in-flight orders.
        $batchPrepMap = [];
        foreach ($recentOrders as $order) {
            if ($order->isAwaitingPayment() || $order->payment_status === Order::PAYMENT_EXPIRED) {
                continue;
            }
            if (! in_array($order->status->value, [OrderStatus::Pending->value, OrderStatus::Preparing->value], true)) {
                continue;
            }
            foreach ($order->items as $orderItem) {
                $dishName = $orderItem->menuItem?->name;
                if (! $dishName) {
                    continue;
                }
                $key = (int) $orderItem->menu_item_id;
                if (! isset($batchPrepMap[$key])) {
                    $batchPrepMap[$key] = (object) ['id' => $key, 'name' => $dishName, 'total_qty' => 0];
                }
                $batchPrepMap[$key]->total_qty += (int) $orderItem->quantity;
            }
        }
        usort($batchPrepMap, static fn (object $a, object $b): int => $b->total_qty <=> $a->total_qty);
        $batchPrepItems = collect(array_slice($batchPrepMap, 0, 6));

        $liveCounters = ($stats['total_counters'] ?? 0) > 0
            ? Counter::query()
                ->withCount([
                    'orders as active_orders_count' => fn ($q) => $q->kitchenVisible()->whereIn('status', [
                        OrderStatus::Pending->value,
                        OrderStatus::Preparing->value,
                        OrderStatus::Ready->value,
                    ]),
                ])
                ->orderBy('name')
                ->take(5)
                ->get()
            : collect();

        $dailyRevenue = $this->stats->dailyRevenue(7);

        return view('admin.dashboard', [
            'stats' => $stats,
            'orderStatuses' => $byStatus->map(fn (array $row): int => $row['orders']),
            'fulfilmentRate' => $this->stats->fulfilmentRate($byStatus),
            'dailyRevenue' => $dailyRevenue,
            'dailyRevenueTotal' => (float) $dailyRevenue->sum('revenue'),
            'recentOrders' => $recentOrders,
            'popularItems' => $popularItems,
            'stockMenuItems' => $popularItems,
            'batchPrepItems' => $batchPrepItems,
            'liveCounters' => $liveCounters,
            'walletLeaders' => $this->stats->topWallets(4),
        ]);
    }
}

