<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PromoCode;
use App\Support\StudentCartSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::with(['menuItems' => function ($query) {
            $query->with(['counter', 'category'])->where('is_available', true)->orderBy('name');
        }])->orderBy('name')->get();

        $counters = Counter::query()
            ->where('status', 'active')
            ->whereHas('menuItems', fn ($q) => $q->where('is_available', true))
            ->withCount(['menuItems as available_dishes_count' => fn ($q) => $q->where('is_available', true)])
            ->orderBy('name')
            ->get();

        $queueMetrics = Order::liveQueueMetricsForCounters($counters->pluck('id')->all());
        $cartSummary = StudentCartSummary::forSession();
        $favoriteIds = Auth::check()
            ? Auth::user()->favoriteMenuItems()->pluck('menu_items.id')->all()
            : [];
        $dietaryTags = MenuItem::dietaryTagLabels();
        $promoCodes = PromoCode::where('is_active', true)->orderBy('min_order_amount')->get();
        $activeOrders = Auth::check()
            ? Auth::user()->orders()
                ->with('counter')
                ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Preparing->value, OrderStatus::Ready->value])
                ->latest()
                ->limit(3)
                ->get()
            : collect();

        return view('menu.index', compact(
            'categories',
            'counters',
            'queueMetrics',
            'cartSummary',
            'favoriteIds',
            'dietaryTags',
            'promoCodes',
            'activeOrders',
        ));
    }

    public function show(Category $category): View
    {
        $category->load(['menuItems' => function ($query) {
            $query->with(['counter', 'category'])->where('is_available', true)->orderBy('name');
        }]);

        $cartSummary = StudentCartSummary::forSession();
        $favoriteIds = Auth::check()
            ? Auth::user()->favoriteMenuItems()->pluck('menu_items.id')->all()
            : [];
        $promoCodes = PromoCode::where('is_active', true)->orderBy('min_order_amount')->get();

        return view('menu.show', compact('category', 'cartSummary', 'favoriteIds', 'promoCodes'));
    }

    public function counter(Counter $counter): View
    {
        $items = $counter->menuItems()
            ->with(['category', 'counter'])
            ->where('is_available', true)
            ->orderBy('name')
            ->get();

        $categories = $items
            ->groupBy(fn ($item) => $item->category?->id ?? 0)
            ->map(function ($groupItems) {
                $category = $groupItems->first()?->category;

                return [
                    'id' => $category?->id ?? 0,
                    'name' => $category?->name ?? 'Menu Items',
                    'items' => $groupItems,
                ];
            })
            ->sortBy('name')
            ->values();

        $otherCounters = Counter::query()
            ->where('status', 'active')
            ->whereHas('menuItems', fn ($q) => $q->where('is_available', true))
            ->withCount(['menuItems as available_dishes_count' => fn ($q) => $q->where('is_available', true)])
            ->orderBy('name')
            ->get();

        $queueMetric = Order::liveQueueMetricsForCounters([$counter->id])
            ->get($counter->id, ['orders_ahead' => 0, 'est_wait_mins' => 4]);

        $cartSummary = StudentCartSummary::forSession();
        $favoriteIds = Auth::check()
            ? Auth::user()->favoriteMenuItems()->pluck('menu_items.id')->all()
            : [];
        $promoCodes = PromoCode::where('is_active', true)->orderBy('min_order_amount')->get();

        return view('menu.counter', compact(
            'counter',
            'items',
            'categories',
            'otherCounters',
            'queueMetric',
            'cartSummary',
            'favoriteIds',
            'promoCodes',
        ));
    }
}
