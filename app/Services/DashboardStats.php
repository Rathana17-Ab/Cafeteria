<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Headline figures for the admin dashboard.
 *
 * Every number on the dashboard is derived here so the whole summary costs a
 * fixed, small number of queries instead of one round trip per statistic.
 * Each aggregate folds every related figure into a single pass where the
 * driver allows it.
 *
 * These figures are also the ones that are cached: an admin refreshing the page
 * re-reads exactly the same aggregates. DashboardStatsInvalidator drops them
 * whenever a model they are derived from changes.
 */
class DashboardStats
{
    /** @var list<string> */
    public const STATUSES = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];

    /** Statuses that represent realised money. */
    private const REVENUE_STATUS = 'completed';

    /**
     * How long a cached figure stays good for.
     *
     * Long enough that a refresh does not re-run the aggregates, short enough
     * that a missed invalidation self-heals within a shift.
     */
    public const TTL = 300;

    /**
     * Discard the cached figures.
     *
     * Bumps a counter that is folded into every cache key rather than deleting
     * keys one by one. Enumerating them would mean remembering to add each new
     * figure here, and a figure added without its forget would then serve stale
     * numbers until the TTL expired. With the counter, a new key is stale the
     * moment it is first written.
     */
    public static function forget(): void
    {
        Cache::forever('dashboard.version', (int) Cache::get('dashboard.version', 0) + 1);
    }

    /** The generation currently being cached under. */
    private function version(): int
    {
        return (int) Cache::rememberForever('dashboard.version', fn (): int => 0);
    }

    /**
     * A cache key that the current generation owns.
     *
     * The generation is part of the key, so bumping it leaves the old entries
     * stranded rather than active. They expire on their own TTL.
     */
    private function key(string $figure): string
    {
        return "dashboard.{$this->version()}.{$figure}";
    }

    /**
     * Per-status order counts and revenue, keyed by status.
     *
     * @return Collection<string, array{orders: int, revenue: float}>
     */
    public function byStatus(): Collection
    {
        // Cached as an array and rehydrated here rather than cached as a
        // Collection. cache.serializable_classes is false, so a stored object
        // comes back as __PHP_Incomplete_Class and every read fatals; scalars
        // and arrays survive that setting untouched.
        return collect(Cache::remember(
            $this->key('by_status'),
            self::TTL,
            fn (): array => $this->queryByStatus()->all(),
        ));
    }

    /**
     * @return Collection<string, array{orders: int, revenue: float}>
     */
    private function queryByStatus(): Collection
    {
        $rows = Order::query()
            ->kitchenVisible()
            ->selectRaw('status, COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue')
            ->groupBy('status')
            ->toBase()
            ->get();

        $found = $rows->keyBy('status');

        // Guarantee a key per known status so templates never guard for nulls.
        return collect(self::STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => [
                'orders' => (int) ($found[$status]->orders ?? 0),
                'revenue' => (float) ($found[$status]->revenue ?? 0),
            ]]);
    }

    /**
     * Flat stat-card values.
     *
     * @param  Collection<string, array{orders: int, revenue: float}>  $byStatus
     * @return array<string, int|float>
     */
    public function summary(Collection $byStatus): array
    {
        // $byStatus is itself cached, so the whole summary is derived from two
        // sources that are both already in memory.
        return Cache::remember(
            $this->key('summary'),
            self::TTL,
            fn (): array => $this->querySummary($byStatus),
        );
    }

    /**
     * @param  Collection<string, array{orders: int, revenue: float}>  $byStatus
     * @return array<string, int|float>
     */
    private function querySummary(Collection $byStatus): array
    {
        $menuItems = MenuItem::query()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_available THEN 1 ELSE 0 END), 0) as available')
            ->toBase()
            ->first();

        $counters = Counter::query()
            ->selectRaw(
                "COUNT(*) as total,"
                ."COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active,"
                ."COALESCE(SUM(CASE WHEN ownership_type = 'vendor_operated' THEN 1 ELSE 0 END), 0) as vendor_counters,"
                ."COALESCE(SUM(CASE WHEN ownership_type = 'university_owned' OR ownership_type IS NULL THEN 1 ELSE 0 END), 0) as university_counters"
            )
            ->toBase()
            ->first();

        $wallets = Wallet::query()
            ->selectRaw('COUNT(*) as holders, COALESCE(SUM(balance), 0) as total')
            ->toBase()
            ->first();

        // Single pass across visible orders computes lifetime ownership revenue split alongside
        // 7-day / today activity without adding another query to the dashboard budget.
        $todayStart = now()->startOfDay();
        $weekStart = $todayStart->copy()->subDays(6);
        $recent = Order::query()
            ->kitchenVisible()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as week_orders,'
                .'COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as today_orders,'
                ."COALESCE(SUM(CASE WHEN status = '".self::REVENUE_STATUS."' AND created_at >= ? THEN total_amount ELSE 0 END), 0) as today_revenue,"
                ."COALESCE(SUM(CASE WHEN status = '".self::REVENUE_STATUS."' AND ownership_type = 'vendor_operated' THEN total_amount ELSE 0 END), 0) as vendor_revenue,"
                ."COALESCE(SUM(CASE WHEN status = '".self::REVENUE_STATUS."' AND (ownership_type = 'university_owned' OR ownership_type IS NULL) THEN total_amount ELSE 0 END), 0) as university_revenue",
                [$weekStart, $todayStart, $todayStart]
            )
            ->toBase()
            ->first();

        $totalOrders = (int) array_sum($byStatus->map(fn (array $row): int => $row['orders'])->all());

        return [
            'total_users' => User::count(),
            'total_categories' => Category::count(),
            'total_menu_items' => (int) $menuItems->total,
            'available_items' => (int) $menuItems->available,
            'unavailable_items' => (int) $menuItems->total - (int) $menuItems->available,
            'total_orders' => $totalOrders,
            'total_revenue' => (float) $byStatus->get(self::REVENUE_STATUS, ['revenue' => 0.0])['revenue'],
            'pending_orders' => $byStatus->get('pending', ['orders' => 0])['orders'],
            'preparing_orders' => $byStatus->get('preparing', ['orders' => 0])['orders'],
            'ready_orders' => $byStatus->get('ready', ['orders' => 0])['orders'],
            'completed_orders' => $byStatus->get(self::REVENUE_STATUS, ['orders' => 0])['orders'],
            'cancelled_orders' => $byStatus->get('cancelled', ['orders' => 0])['orders'],
            'total_wallet_balance' => (float) $wallets->total,
            'wallet_users' => (int) $wallets->holders,
            'total_counters' => (int) $counters->total,
            'active_counters' => (int) $counters->active,
            'university_counters' => (int) ($counters->university_counters ?? 0),
            'vendor_counters' => (int) ($counters->vendor_counters ?? 0),
            'university_revenue' => (float) ($recent->university_revenue ?? 0.0),
            'vendor_revenue' => (float) ($recent->vendor_revenue ?? 0.0),
            'today_orders' => (int) $recent->today_orders,
            'today_revenue' => (float) $recent->today_revenue,
            'week_orders' => (int) $recent->week_orders,
        ];
    }

    /**
     * Share of orders that reached "completed", as a whole percentage.
     *
     * The total is derived from the same breakdown rather than passed in, so
     * the two can never disagree.
     *
     * @param  Collection<string, array{orders: int, revenue: float}>  $byStatus
     */
    public function fulfilmentRate(Collection $byStatus): int
    {
        $total = (int) array_sum($byStatus->map(fn (array $row): int => $row['orders'])->all());

        if ($total === 0) {
            return 0;
        }

        return (int) round($byStatus->get(self::REVENUE_STATUS, ['orders' => 0])['orders'] / $total * 100);
    }

    /**
     * Completed revenue bucketed by day for the trailing N days, oldest first.
     *
     * Days with no orders are omitted; the caller aligns them against a date
     * range so gaps render as zero-height bars rather than missing columns.
     *
     * @return Collection<string, array{revenue: float, orders: int}>
     */
    public function dailyRevenue(int $days): Collection
    {
        // The window is part of the key: a caller asking for 30 days must not
        // be handed the cached 7-day series. Stored as an array for the same
        // reason as byStatus().
        return collect(Cache::remember(
            $this->key("daily_revenue.{$days}"),
            self::TTL,
            fn (): array => $this->queryDailyRevenue($days)->all(),
        ));
    }

    /**
     * @return Collection<string, array{revenue: float, orders: int}>
     */
    private function queryDailyRevenue(int $days): Collection
    {
        return Order::query()
            ->kitchenVisible()
            ->selectRaw('DATE(created_at) as day, COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders')
            ->where('status', self::REVENUE_STATUS)
            ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->day => ['revenue' => (float) $row->revenue, 'orders' => (int) $row->orders],
            ]);
    }

    /**
     * The largest wallet balances, for the dashboard's holders list.
     *
     * Ordered and limited in the database rather than in PHP so the cost does
     * not grow with the number of accounts, and cached under the same
     * generation as every other figure here.
     *
     * @return list<array{name: string, balance: float}>
     */
    public function topWallets(int $limit): array
    {
        // Stored as a plain list of scalars for the same reason as byStatus():
        // an object in the cache comes back as __PHP_Incomplete_Class under
        // cache.serializable_classes being false.
        return Cache::remember(
            $this->key("top_wallets.{$limit}"),
            self::TTL,
            fn (): array => $this->queryTopWallets($limit),
        );
    }

    /**
     * @return list<array{name: string, balance: float}>
     */
    private function queryTopWallets(int $limit): array
    {
        $rows = Wallet::query()
            ->join('users', 'users.id', '=', 'wallets.user_id')
            ->orderByDesc('wallets.balance')
            ->limit($limit)
            ->toBase()
            ->get(['users.name', 'wallets.balance']);

        // array_values() rather than ->values(): only it narrows the shape to
        // a list PHPStan will accept for the declared return type.
        return array_values($rows
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'balance' => (float) $row->balance,
            ])
            ->all());
    }
}
