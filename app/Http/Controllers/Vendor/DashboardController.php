<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\AgreementStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Vendor $vendor): View
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $vendorRole = $user->vendorRole($vendor);
        $canViewFinancials = Gate::forUser($user)->allows('viewFinancials', $vendor);

        $counters = $vendor->counters()
            ->withCount([
                'menuItems',
                'users',
                'orders as active_orders_count' => fn ($q) => $q
                    ->kitchenVisible()
                    ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Preparing->value, OrderStatus::Ready->value]),
            ])
            ->orderBy('name')
            ->get()
            ->filter(fn (Counter $counter): bool => $user->isSuperAdmin() || $user->isVendorOwner($vendor) || $user->hasCounterAccess($counter))
            ->values();

        $activeQueueCount = (int) $vendor->orders()
            ->kitchenVisible()
            ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Preparing->value, OrderStatus::Ready->value])
            ->count();

        $todayOrdersCount = (int) $vendor->orders()
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        $todaySalesCents = $canViewFinancials
            ? (int) $vendor->orders()
                ->where('status', OrderStatus::Completed->value)
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('total_amount')
            : 0;

        $monthSalesCents = $canViewFinancials
            ? (int) $vendor->orders()
                ->where('status', OrderStatus::Completed->value)
                ->where('created_at', '>=', now()->subDays(30))
                ->sum('total_amount')
            : 0;

        $activeAgreements = $canViewFinancials
            ? $vendor->agreements()
                ->with('counter:id,name,slug')
                ->where('status', AgreementStatus::Active->value)
                ->orderBy('effective_from')
                ->get()
            : collect();

        $recentOrders = $vendor->orders()
            ->with(['counter:id,name,slug', 'user:id,name'])
            ->whereIn('counter_id', $counters->pluck('id'))
            ->latest()
            ->limit(10)
            ->get();

        $teamCount = $vendor->users()->wherePivot('is_active', true)->count();

        return view('vendor.dashboard', compact(
            'vendor',
            'vendorRole',
            'canViewFinancials',
            'counters',
            'activeQueueCount',
            'todayOrdersCount',
            'todaySalesCents',
            'monthSalesCents',
            'activeAgreements',
            'recentOrders',
            'teamCount',
        ));
    }
}
