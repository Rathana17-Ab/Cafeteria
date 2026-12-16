<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DashboardStats;

/**
 * Invalidates the cached dashboard figures when anything they count changes.
 *
 * This listens to model events rather than sitting in the controllers and
 * services that write, because a write is not obliged to go through those. A
 * seeder, a tinker session or a future bulk import would each leave the
 * dashboard quietly reporting numbers from before it ran.
 *
 * Invalidating mid-transaction is safe: forgetting is a counter bump, so a
 * rolled-back write costs a cache miss and nothing else.
 */
class DashboardStatsInvalidator
{
    public function saved(): void
    {
        DashboardStats::forget();
    }

    public function deleted(): void
    {
        DashboardStats::forget();
    }

    /**
     * The models the dashboard's aggregates are derived from.
     *
     * @return list<class-string>
     */
    public static function models(): array
    {
        return [Order::class, MenuItem::class, Category::class, Counter::class, User::class, Wallet::class];
    }
}
