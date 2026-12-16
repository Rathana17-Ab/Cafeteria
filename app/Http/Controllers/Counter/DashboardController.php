<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\OrderItem;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(Request $request, Counter $counter): View|JsonResponse
    {
        $completedCount = $counter->orders()->where('status', 'completed')->count();
        $totalOrders = $counter->orders()->kitchenVisible()->count();

        $stats = [
            'total_menu_items' => $counter->menuItems()->count(),
            'available_items' => $counter->menuItems()->where('is_available', true)->count(),
            'total_orders' => $totalOrders,
            'pending_orders' => $counter->orders()->kitchenVisible()->where('status', 'pending')->count(),
            'preparing_orders' => $counter->orders()->kitchenVisible()->where('status', 'preparing')->count(),
            'ready_orders' => $counter->orders()->kitchenVisible()->where('status', 'ready')->count(),
            'completed_orders' => $completedCount,
            'today_revenue' => $counter->orders()
                ->whereDate('created_at', today())
                ->where('status', 'completed')
                ->sum('total_amount'),
            'total_revenue' => $counter->orders()->where('status', 'completed')->sum('total_amount'),
        ];

        $recentOrders = $counter->orders()
            ->kitchenVisible()
            ->with(['user', 'items.menuItem'])
            ->latest()
            ->take(10)
            ->get();

        if ($request->boolean('summary')) {
            $inFlight = $stats['pending_orders'] + $stats['preparing_orders'] + $stats['ready_orders'];
            $pShare = $inFlight > 0 ? round(($stats['pending_orders'] / $inFlight) * 100) : 0;
            $cShare = $inFlight > 0 ? round(($stats['preparing_orders'] / $inFlight) * 100) : 0;
            $rShare = $inFlight > 0 ? max(0, 100 - $pShare - $cShare) : 0;

            return response()->json([
                'stats' => $stats,
                'in_flight' => $inFlight,
                'shares' => ['pending' => $pShare, 'preparing' => $cShare, 'ready' => $rShare],
                'formatted' => [
                    'today_revenue' => Money::format($stats['today_revenue']),
                    'today_revenue_khr' => Money::formatKhr($stats['today_revenue']),
                    'total_revenue' => Money::format($stats['total_revenue']),
                    'total_orders' => number_format($stats['total_orders']),
                ],
                'recent_orders_html' => view('counter.partials.recent-orders', compact('counter', 'recentOrders'))->render(),
            ]);
        }

        $startDay = now()->subDays(6)->startOfDay();
        $completedWindow = $counter->orders()
            ->where('status', 'completed')
            ->where('created_at', '>=', $startDay)
            ->get(['total_amount', 'created_at'])
            ->groupBy(fn ($order) => $order->created_at->format('Y-m-d'));

        $dailyRows = [];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $day = now()->subDays($daysAgo)->startOfDay();
            $key = $day->format('Y-m-d');
            $ordersForDay = $completedWindow->get($key, collect());

            $dailyRows[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'day_num' => $day->format('M j'),
                'revenue' => (int) $ordersForDay->sum('total_amount'),
                'orders' => $ordersForDay->count(),
            ];
        }
        $dailyRevenue = collect($dailyRows);

        $dailyRevenueTotal = (int) $dailyRevenue->sum('revenue');
        $nonCancelled = max(1, $counter->orders()->kitchenVisible()->where('status', '!=', 'cancelled')->count());
        $fulfilmentRate = (int) round(($completedCount / $nonCancelled) * 100);

        $topDishes = OrderItem::query()
            ->select(
                'order_items.menu_item_id',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.counter_id', $counter->id)
            ->where('orders.status', '!=', 'cancelled')
            ->groupBy('order_items.menu_item_id')
            ->orderByDesc('total_qty')
            ->take(5)
            ->with('menuItem.category')
            ->get();

        $lowStockItems = $counter->menuItems()
            ->with('category:id,name')
            ->orderBy('is_available')
            ->orderBy('name')
            ->take(8)
            ->get();

        $openCashierSession = $counter->openCashierSession()
            ->with('opener:id,name')
            ->first();

        return view('counter.dashboard', compact(
            'counter',
            'stats',
            'recentOrders',
            'lowStockItems',
            'dailyRevenue',
            'dailyRevenueTotal',
            'fulfilmentRate',
            'topDishes',
            'openCashierSession',
        ));
    }

    public function updateStatus(Request $request, Counter $counter): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
        ]);

        $counter->update(['status' => $validated['status']]);

        $label = match ($validated['status']) {
            'active' => 'Active (Accepting Orders)',
            'maintenance' => 'Maintenance (Paused)',
            default => 'Closed (Inactive)',
        };

        return back()->with('success', "Station status updated to {$label}.");
    }

    public function updateSettings(Request $request, Counter $counter): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $counter->update($validated);

        return back()->with('success', 'Station profile updated.');
    }
}
