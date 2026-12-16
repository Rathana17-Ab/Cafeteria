<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\CashierSessionStatus;
use App\Enums\CommissionType;
use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseStatus;
use App\Enums\OrderStatus;
use App\Enums\SettlementStatus;
use App\Enums\StockMovementType;
use App\Enums\WalletTransactionType;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The figures behind the reports screen.
 *
 * Aggregation happens in SQL where the database can do it in one pass, and in
 * PHP only where the shape is driver-specific. Revenue counts completed orders
 * alone: a cancelled order was paid for and then refunded, so counting it would
 * overstate trading.
 */
class ReportService
{
    /** How many rows a breakdown lists before it stops being a report. */
    private const TOP_ITEMS = 10;

    /**
     * Headline totals for a window.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return array{orders: int, revenue: float, average_order_value: float, customers: int, cancelled: int, total: int, cancel_rate: float}
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        // One grouped pass covers every status, so the completed totals and the
        // cancelled count come from the same read and cannot disagree.
        $totals = $this->statusTotals($from, $to, $filters);

        return $this->buildSummaryFromTotals($from, $to, $filters, $totals);
    }

    /**
     * Single-pass executive summary plus hybrid financial, settlement, inventory,
     * and cashier-discrepancy metrics for the reports hub within bounded queries.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return array{
     *     status_totals: Collection<string, array{orders: int, revenue: float}>,
     *     summary: array{orders: int, revenue: float, average_order_value: float, customers: int, cancelled: int, total: int, cancel_rate: float},
     *     hybrid: array<string, int>,
     * }
     */
    public function executiveReportData(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        $rows = $this->applyOrderFilters(Order::query(), $filters, 'orders')
            ->leftJoin('payments', 'payments.id', '=', 'orders.payment_id')
            ->leftJoin('business_agreements', 'business_agreements.id', '=', 'orders.business_agreement_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupByRaw(
                'orders.status,'
                ."COALESCE(orders.payment_status, 'paid'),"
                ."COALESCE(orders.ownership_type, 'university_owned'),"
                ."COALESCE(orders.payment_method, 'campus_wallet'),"
                ."CASE WHEN payments.bank_hash LIKE 'SANDBOX-%' THEN 1 ELSE 0 END,"
                .'business_agreements.commission_type,'
                .'business_agreements.commission_rate_bps,'
                .'business_agreements.commission_fixed_amount'
            )
            ->toBase()
            ->select([
                'orders.status',
                'business_agreements.commission_type',
                'business_agreements.commission_rate_bps',
                'business_agreements.commission_fixed_amount',
            ])
            ->selectRaw(
                "COALESCE(orders.payment_status, 'paid') as eff_payment_status,"
                ."COALESCE(orders.ownership_type, 'university_owned') as eff_ownership_type,"
                ."COALESCE(orders.payment_method, 'campus_wallet') as eff_payment_method,"
                ."CASE WHEN payments.bank_hash LIKE 'SANDBOX-%' THEN 1 ELSE 0 END as is_sandbox_khqr,"
                .'COUNT(*) as orders_count,'
                .'COALESCE(SUM(orders.total_amount), 0) as sum_total,'
                .'COALESCE(SUM(orders.discount_amount), 0) as sum_discount'
            )
            ->get();

        /** @var array<string, array{orders: int, revenue: float}> $statusBuckets */
        $statusBuckets = [];
        foreach (OrderStatus::cases() as $statusCase) {
            $statusBuckets[$statusCase->value] = ['orders' => 0, 'revenue' => 0.0];
        }

        $grossSalesCents = 0;
        $discountsCents = 0;
        $orderRefundsCents = 0;
        $walletCents = 0;
        $khqrRealCents = 0;
        $khqrSandboxCents = 0;
        $cashCents = 0;
        $uniNetSalesCents = 0;
        $vendorNetSalesCents = 0;
        $commissionCents = 0;

        foreach ($rows as $row) {
            $statusVal = (string) $row->status;
            $count = (int) $row->orders_count;
            $totalCents = (int) round((float) $row->sum_total);
            $discountCents = (int) round((float) $row->sum_discount);

            if (isset($statusBuckets[$statusVal])) {
                $statusBuckets[$statusVal]['orders'] += $count;
                $statusBuckets[$statusVal]['revenue'] += (float) $row->sum_total;
            }

            if ((string) $row->eff_payment_status !== Order::PAYMENT_PAID) {
                continue;
            }

            $grossSalesCents += $totalCents + $discountCents;
            $discountsCents += $discountCents;

            $isVendorOwned = (string) $row->eff_ownership_type === CounterOwnershipType::VendorOperated->value;

            if ($statusVal === OrderStatus::Cancelled->value) {
                $orderRefundsCents += $totalCents;

                continue;
            }

            $method = (string) $row->eff_payment_method;
            if (in_array($method, ['campus_wallet', 'wallet'], true)) {
                $walletCents += $totalCents;
            } elseif (in_array($method, ['khqr_demo', 'khqr'], true)) {
                if ((int) $row->is_sandbox_khqr === 1) {
                    $khqrSandboxCents += $totalCents;
                } else {
                    $khqrRealCents += $totalCents;
                }
            } elseif (in_array($method, ['counter_cash', 'cash'], true)) {
                $cashCents += $totalCents;
            }

            if ($isVendorOwned) {
                $vendorNetSalesCents += $totalCents;

                if ($row->commission_type !== null) {
                    $type = CommissionType::tryFrom((string) $row->commission_type);
                    if ($type !== null) {
                        $rateBps = max(0, (int) ($row->commission_rate_bps ?? 0));
                        $fixedCents = max(0, (int) round((float) ($row->commission_fixed_amount ?? 0)));

                        if ($type->usesPercentage()) {
                            $commissionCents += (int) round(($totalCents * $rateBps) / 10000);
                        }
                        if ($type->usesFixedPerOrder()) {
                            $commissionCents += $count * $fixedCents;
                        }
                    }
                }
            } else {
                $uniNetSalesCents += $totalCents;
            }
        }

        $statusTotals = collect($statusBuckets);
        $summary = $this->buildSummaryFromTotals($from, $to, $filters, $statusTotals);
        $ops = $this->queryOperationalAndSettlementMetrics($from, $to, $filters);

        $paymentFilter = $filters['payment_method'] ?? null;
        $standaloneCashRefunds = ($paymentFilter === null || $paymentFilter === 'counter_cash')
            ? (int) $ops['standalone_cash_refunds_cents']
            : 0;
        $totalRefundsCents = $orderRefundsCents + $standaloneCashRefunds;
        $cashCollectedAfterRefunds = max(0, $cashCents - $standaloneCashRefunds);
        $netSalesCents = $grossSalesCents - $discountsCents - $totalRefundsCents;

        $uniCogs = (int) $ops['university_cogs_cents'];
        $uniExpenses = (int) $ops['university_expenses_cents'];
        $uniLoss = (int) $ops['university_inventory_loss_cents'];
        $uniCounterProfit = $uniNetSalesCents - $uniCogs - $uniExpenses;

        $vendorCogs = (int) $ops['vendor_cogs_cents'];
        $vendorExpenses = (int) $ops['vendor_expenses_cents'];
        $vendorLoss = (int) $ops['vendor_inventory_loss_cents'];

        $settlementRent = (int) $ops['settlement_rent_cents'];
        $contractedRent = (int) $ops['contracted_rent_cents'];
        $rentalIncomeCents = $settlementRent > 0 ? $settlementRent : $contractedRent;

        $settlementCommission = (int) $ops['settlement_commission_cents'];
        $effectiveCommissionCents = ($commissionCents === 0 && $settlementCommission > 0) ? $settlementCommission : $commissionCents;

        $uniTotalOperatingProfit = $uniCounterProfit + $effectiveCommissionCents + $rentalIncomeCents;
        $vendorRemainingIncome = $vendorNetSalesCents - $vendorCogs - $vendorExpenses - $effectiveCommissionCents - $rentalIncomeCents;

        return [
            'status_totals' => $statusTotals,
            'summary' => $summary,
            'hybrid' => [
                'total_orders' => $summary['total'],
                'completed_orders' => $summary['orders'],
                'cancelled_orders' => $summary['cancelled'],
                'gross_sales_cents' => $grossSalesCents,
                'discounts_cents' => $discountsCents,
                'refunds_cents' => $totalRefundsCents,
                'net_sales_cents' => $netSalesCents,
                'wallet_collected_cents' => $walletCents,
                'khqr_real_collected_cents' => $khqrRealCents,
                'khqr_sandbox_collected_cents' => $khqrSandboxCents,
                'khqr_total_collected_cents' => $khqrRealCents + $khqrSandboxCents,
                'cash_collected_cents' => $cashCollectedAfterRefunds,
                'university_net_sales_cents' => $uniNetSalesCents,
                'university_cogs_cents' => $uniCogs,
                'university_expenses_cents' => $uniExpenses,
                'university_inventory_loss_cents' => $uniLoss,
                'university_counter_profit_cents' => $uniCounterProfit,
                'university_commission_income_cents' => $effectiveCommissionCents,
                'university_rental_income_cents' => $rentalIncomeCents,
                'university_total_operating_profit_cents' => $uniTotalOperatingProfit,
                'vendor_net_sales_cents' => $vendorNetSalesCents,
                'vendor_cogs_cents' => $vendorCogs,
                'vendor_expenses_cents' => $vendorExpenses,
                'vendor_inventory_loss_cents' => $vendorLoss,
                'vendor_remaining_income_cents' => $vendorRemainingIncome,
                'total_operating_expenses_cents' => $uniExpenses + $vendorExpenses,
                'total_cogs_cents' => $uniCogs + $vendorCogs,
                'total_inventory_loss_cents' => $uniLoss + $vendorLoss,
                'settlement_payable_obligations_cents' => (int) $ops['settlement_payable_obligations_cents'],
                'settlement_receivable_obligations_cents' => (int) $ops['settlement_receivable_obligations_cents'],
                'outstanding_payable_cents' => (int) $ops['outstanding_payable_cents'],
                'outstanding_receivable_cents' => (int) $ops['outstanding_receivable_cents'],
                'stock_alerts_count' => (int) $ops['stock_alerts_count'],
                'cash_discrepancy_count' => (int) $ops['cash_discrepancy_count'],
                'cash_discrepancy_net_cents' => (int) $ops['cash_discrepancy_net_cents'],
                'cash_discrepancy_abs_cents' => (int) $ops['cash_discrepancy_abs_cents'],
            ],
        ];
    }

    /**
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @param  Collection<string, array{orders: int, revenue: float}>  $totals
     * @return array{orders: int, revenue: float, average_order_value: float, customers: int, cancelled: int, total: int, cancel_rate: float}
     */
    private function buildSummaryFromTotals(CarbonImmutable $from, CarbonImmutable $to, array $filters, Collection $totals): array
    {
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        $customers = User::query()
            ->whereHas('orders', fn ($query) => $this->applyOrderFilters($query, $filters)
                ->where('status', $targetStatus)
                ->whereBetween('created_at', [$from, $to]))
            ->count();

        $primary = $totals->get($targetStatus) ?? ['orders' => 0, 'revenue' => 0.0];
        $cancelled = $totals->get(OrderStatus::Cancelled->value) ?? ['orders' => 0, 'revenue' => 0.0];

        $orders = $primary['orders'];
        $revenue = $primary['revenue'];
        $all = array_sum(array_column($totals->all(), 'orders'));

        return [
            'orders' => $orders,
            'revenue' => $revenue,
            'average_order_value' => $orders > 0 ? round($revenue / $orders, 2) : 0.0,
            'customers' => $customers,
            'cancelled' => $cancelled['orders'],
            'total' => $all,
            'cancel_rate' => $all > 0 ? round($cancelled['orders'] / $all * 100, 1) : 0.0,
        ];
    }

    /**
     * Order counts and revenue per status in the window, one grouped pass.
     *
     * Every known status is present even when it saw no orders, so callers can
     * render the full picture without guarding for missing keys.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return Collection<string, array{orders: int, revenue: float}>
     */
    public function statusTotals(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): Collection
    {
        $rows = $this->applyOrderFilters(Order::query(), $filters)
            ->selectRaw('status, COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('status')
            ->toBase()
            ->get()
            ->keyBy('status');

        return collect(OrderStatus::cases())
            ->mapWithKeys(function (OrderStatus $status) use ($rows): array {
                $row = $rows->get($status->value);

                return [$status->value => [
                    'orders' => (int) ($row->orders ?? 0),
                    'revenue' => (float) ($row->revenue ?? 0.0),
                ]];
            });
    }

    /**
     * Revenue per day across the window, oldest first.
     *
     * Days with no trading are omitted; the caller lines the series up against a
     * full date range so the gaps read as zero rather than as missing points.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return Collection<string, array{revenue: float, orders: int}>
     */
    public function dailyRevenue(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): Collection
    {
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        return $this->applyOrderFilters(Order::query(), $filters)
            ->selectRaw('DATE(created_at) as day, COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders')
            ->where('status', $targetStatus)
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw('DATE(created_at)')
            ->orderBy('day')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->day => ['revenue' => (float) $row->revenue, 'orders' => (int) $row->orders],
            ]);
    }

    /**
     * Revenue per hour of the day, for spotting a lunchtime rush.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return Collection<int, array{hour: int, revenue: float, orders: int}>
     */
    public function revenueByHour(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): Collection
    {
        $hourExpression = $this->hourExpression();
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        return $this->applyOrderFilters(Order::query(), $filters)
            ->selectRaw("{$hourExpression} as hour, COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders")
            ->where('status', $targetStatus)
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw($hourExpression)
            ->orderBy('hour')
            ->toBase()
            ->get()
            ->map(fn ($row): array => [
                'hour' => (int) $row->hour,
                'revenue' => (float) $row->revenue,
                'orders' => (int) $row->orders,
            ])
            ->values();
    }

    /**
     * Trading per counter across the window, busiest first.
     *
     * Statuses are grouped alongside the counter so a single pass yields each
     * counter's revenue, its completed and cancelled counts, and the cancel
     * rate that follows from them. Counters that took no orders in the window
     * do not appear: the report is of what traded, and an idle counter has no
     * rows to aggregate. Orders whose counter was deleted are bucketed under
     * "Unassigned".
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return list<array{counter_id: int|null, name: string, ownership_type: string, vendor_name: ?string, gross_sales: float, discounts: float, revenue: float, orders: int, cancelled: int, total: int, cancel_rate: float, share: float}>
     */
    public function revenueByCounter(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        $rows = $this->applyOrderFilters(Order::query(), $filters, 'orders')
            ->leftJoin('counters', 'counters.id', '=', 'orders.counter_id')
            ->leftJoin('vendors', 'vendors.id', '=', 'orders.vendor_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('orders.counter_id', 'orders.status', 'orders.ownership_type', 'counters.name', 'vendors.name')
            ->toBase()
            ->select(['orders.counter_id', 'orders.status'])
            ->selectRaw(
                "COALESCE(orders.ownership_type, 'university_owned') as ownership_type,"
                .'counters.name as counter_name,'
                .'vendors.name as vendor_name,'
                .'COUNT(*) as orders,'
                .'COALESCE(SUM(orders.total_amount), 0) as revenue,'
                .'COALESCE(SUM(orders.discount_amount), 0) as discounts'
            )
            ->get();

        $counters = [];
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        foreach ($rows as $row) {
            // Null counter_id collapses to the integer key 0, which keeps the
            // bucket map free of the null-key coercion arrays do on their own.
            $key = $row->counter_id === null ? 0 : (int) $row->counter_id;

            $entry = $counters[$key] ?? [
                'counter_id' => $row->counter_id === null ? null : (int) $row->counter_id,
                'name' => (string) ($row->counter_name ?? 'Unassigned'),
                'ownership_type' => (string) $row->ownership_type,
                'vendor_name' => $row->vendor_name !== null ? (string) $row->vendor_name : null,
                'gross_sales' => 0.0,
                'discounts' => 0.0,
                'revenue' => 0.0,
                'orders' => 0,
                'cancelled' => 0,
                'total' => 0,
            ];

            $entry['total'] += (int) $row->orders;

            if ($row->status === $targetStatus) {
                $rev = (float) $row->revenue;
                $disc = (float) $row->discounts;
                $entry['revenue'] += $rev;
                $entry['discounts'] += $disc;
                $entry['gross_sales'] += $rev + $disc;
                $entry['orders'] += (int) $row->orders;
            } elseif ($row->status === OrderStatus::Cancelled->value) {
                $entry['cancelled'] += (int) $row->orders;
            }

            $counters[$key] = $entry;
        }

        // Shares are taken against the window's whole revenue, so the rows add
        // up to 100% however the counters happened to split it. Both derived
        // figures wait until every bucket is final: a rate against a running
        // total would be wrong for every row but the last.
        $revenueTotal = (float) array_sum(array_column($counters, 'revenue'));

        foreach ($counters as $key => $entry) {
            $counters[$key]['cancel_rate'] = $entry['total'] > 0
                ? round($entry['cancelled'] / $entry['total'] * 100, 1)
                : 0.0;
            $counters[$key]['share'] = $revenueTotal > 0
                ? round($entry['revenue'] / $revenueTotal * 100, 1)
                : 0.0;
        }

        // Sorted before it is returned so the ranking is plain array work:
        // busiest first, name breaking a tie.
        uasort($counters, fn (array $a, array $b): int => [$b['revenue'], $a['name']] <=> [$a['revenue'], $b['name']]);

        return array_values($counters);
    }

    /**
     * What each category sold across the window, by revenue.
     *
     * Line items carry the price actually charged, so revenue is the line
     * total rather than the order total, and an order covering several
     * categories is counted once against each — which is why orders here is
     * COUNT(DISTINCT). Categories with no sales in the window do not appear.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return list<array{category_id: int, name: string, revenue: float, quantity: int, orders: int, cancelled: int, total: int, cancel_rate: float, share: float}>
     */
    public function revenueByCategory(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        $rows = $this->applyOrderFilters(Order::query(), $filters, 'orders')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->join('categories', 'categories.id', '=', 'menu_items.category_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('categories.id', 'categories.name', 'orders.status')
            ->toBase()
            ->select(['categories.id as category_id', 'categories.name', 'orders.status'])
            ->selectRaw(
                'COUNT(DISTINCT orders.id) as orders,'
                .'COALESCE(SUM(order_items.quantity), 0) as quantity,'
                .'COALESCE(SUM(order_items.price * order_items.quantity), 0) as revenue'
            )
            ->get();

        $categories = [];
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        foreach ($rows as $row) {
            $key = (int) $row->category_id;

            $entry = $categories[$key] ?? [
                'category_id' => $key,
                'name' => (string) $row->name,
                'revenue' => 0.0,
                'quantity' => 0,
                'orders' => 0,
                'cancelled' => 0,
                'total' => 0,
            ];

            $entry['total'] += (int) $row->orders;

            if ($row->status === $targetStatus) {
                $entry['revenue'] += (float) $row->revenue;
                $entry['quantity'] += (int) $row->quantity;
                $entry['orders'] += (int) $row->orders;
            } elseif ($row->status === OrderStatus::Cancelled->value) {
                $entry['cancelled'] += (int) $row->orders;
            }

            $categories[$key] = $entry;
        }

        // Same two derived figures as the counter breakdown, computed the same
        // way and for the same reason: only once every bucket is final.
        $revenueTotal = (float) array_sum(array_column($categories, 'revenue'));

        foreach ($categories as $key => $entry) {
            $categories[$key]['cancel_rate'] = $entry['total'] > 0
                ? round($entry['cancelled'] / $entry['total'] * 100, 1)
                : 0.0;
            $categories[$key]['share'] = $revenueTotal > 0
                ? round($entry['revenue'] / $revenueTotal * 100, 1)
                : 0.0;
        }

        // Same ranking as the counter breakdown: busiest first.
        uasort($categories, fn (array $a, array $b): int => [$b['revenue'], $a['name']] <=> [$a['revenue'], $b['name']]);

        return array_values($categories);
    }

    /**
     * When in the day orders get dropped, for the hours that saw any.
     *
     * Hours with no cancellations are omitted so the chart shows the hours
     * that traded badly rather than twenty-four empty columns.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return Collection<int, array{hour: int, orders: int}>
     */
    public function cancellationsByHour(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): Collection
    {
        $hourExpression = $this->hourExpression();

        return $this->applyOrderFilters(Order::query(), $filters)
            ->selectRaw("{$hourExpression} as hour, COUNT(*) as orders")
            ->where('status', OrderStatus::Cancelled->value)
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw($hourExpression)
            ->orderBy('hour')
            ->toBase()
            ->get()
            ->map(fn ($row): array => [
                'hour' => (int) $row->hour,
                'orders' => (int) $row->orders,
            ])
            ->values();
    }

    /**
     * Best sellers by quantity, then by revenue.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return Collection<int, array{menu_item_id: int, name: string, quantity: int, revenue: float}>
     */
    public function topItems(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): Collection
    {
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        return $this->applyOrderFilters(Order::query(), $filters, 'orders')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->where('orders.status', $targetStatus)
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('menu_items.id', 'menu_items.name')
            ->orderByDesc('quantity')
            ->limit(self::TOP_ITEMS)
            ->toBase()
            // The aggregates go through selectRaw: select() would quote the
            // identifiers inside them and break the expression.
            ->select([
                'menu_items.id as menu_item_id',
                'menu_items.name',
            ])
            ->selectRaw('SUM(order_items.quantity) as quantity, SUM(order_items.price * order_items.quantity) as revenue')
            ->get()
            ->map(fn ($row): array => [
                'menu_item_id' => (int) $row->menu_item_id,
                'name' => (string) $row->name,
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
            ]);
    }

    /**
     * Month-on-month revenue growth, newest last.
     *
     * Growth against a zero or negative base is reported as null rather than as
     * a meaningless percentage.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return list<array{month: string, label: string, revenue: float, orders: int, growth: float|null}>
     */
    public function monthlyGrowth(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        return $this->monthlyGrowthFromDaily($this->dailyRevenue($from, $to, $filters));
    }

    /**
     * Derive monthly growth from an already-fetched daily revenue series.
     *
     * @param  Collection<string, array{revenue: float, orders: int}>  $daily
     * @return list<array{month: string, label: string, revenue: float, orders: int, growth: float|null}>
     */
    public function monthlyGrowthFromDaily(Collection $daily): array
    {
        $months = [];

        foreach ($daily as $day => $row) {
            $key = CarbonImmutable::parse((string) $day)->format('Y-m');

            $months[$key] ??= ['month' => $key, 'revenue' => 0.0, 'orders' => 0];
            $months[$key]['revenue'] += (float) $row['revenue'];
            $months[$key]['orders'] += (int) $row['orders'];
        }

        ksort($months);

        $previous = null;
        $series = [];

        foreach ($months as $month) {
            $revenue = round($month['revenue'], 2);

            $series[] = [
                'month' => $month['month'],
                'label' => CarbonImmutable::createFromFormat('Y-m', $month['month'])->format('M Y'),
                'revenue' => $revenue,
                'orders' => $month['orders'],
                'growth' => $previous === null || $previous == 0.0
                    ? null
                    : round((($revenue - $previous) / abs($previous)) * 100, 1),
            ];

            $previous = $revenue;
        }

        return $series;
    }

    /**
     * New students who placed at least one order inside the window.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     */
    public function newCustomers(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): int
    {
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        return User::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereHas('orders', fn ($query) => $this->applyOrderFilters($query, $filters)
                ->where('status', $targetStatus)
                ->whereBetween('created_at', [$from, $to]))
            ->count();
    }

    /**
     * Money moving through wallets in the window, plus what is held right now.
     *
     * The ledger stores amounts in the same minor units as orders, so these
     * take the same formatter. Credits are top-ups and refunds together: the
     * ledger records direction, not intent, and both are money in. "Held" is
     * the sum of live balances rather than a windowed figure — it is what the
     * cafeteria owes students at this moment.
     *
     * @return array{credits: float, debits: float, net: float, held: float, credits_by_hour: list<array{hour: int, total: float}>}
     */
    public function walletFlow(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $hourExpression = $this->hourExpression('wallet_transactions.created_at');

        $rows = WalletTransaction::query()
            ->selectRaw("type, {$hourExpression} as hour, COALESCE(SUM(amount), 0) as total")
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw("type, {$hourExpression}")
            ->toBase()
            ->get();

        $credits = 0.0;
        $debits = 0.0;
        $creditsByHour = [];

        foreach ($rows as $row) {
            $total = (float) $row->total;

            if ($row->type === WalletTransactionType::Credit->value) {
                $credits += $total;
                $creditsByHour[] = ['hour' => (int) $row->hour, 'total' => $total];
            } else {
                $debits += $total;
            }
        }

        // The database groups without an ORDER BY so the same expression is not
        // evaluated twice; the series is short, so ordering it here is cheaper.
        usort($creditsByHour, fn (array $a, array $b): int => $a['hour'] <=> $b['hour']);

        return [
            'credits' => round($credits, 2),
            'debits' => round($debits, 2),
            'net' => round($credits - $debits, 2),
            'held' => round((float) Wallet::query()->sum('balance'), 2),
            'credits_by_hour' => $creditsByHour,
        ];
    }

    /**
     * Every matching order in the window, for export (defaults to Completed when status filter omitted).
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return Collection<int, Order>
     */
    public function ordersForExport(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): Collection
    {
        $targetStatus = $filters['status'] ?? OrderStatus::Completed->value;

        return $this->applyOrderFilters(Order::query(), $filters)
            ->with(['user:id,name,email', 'counter:id,name', 'vendor:id,name', 'items.menuItem:id,name'])
            ->where('status', $targetStatus)
            ->whereBetween('created_at', [$from, $to])
            ->oldest('created_at')
            ->get();
    }

    /**
     * Scope an orders query to active dimensional filters.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  \Illuminate\Database\Eloquent\Builder<TModel>  $query
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return \Illuminate\Database\Eloquent\Builder<TModel>
     */
    private function applyOrderFilters(\Illuminate\Database\Eloquent\Builder $query, array $filters, ?string $table = null): \Illuminate\Database\Eloquent\Builder
    {
        $prefix = $table ? "{$table}." : '';

        if (isset($filters['counter_id'])) {
            $query->where("{$prefix}counter_id", $filters['counter_id']);
        }

        if (isset($filters['vendor_id'])) {
            $query->where("{$prefix}vendor_id", $filters['vendor_id']);
        }

        if (isset($filters['ownership_type'])) {
            $query->where("{$prefix}ownership_type", $filters['ownership_type']);
        }

        if (isset($filters['payment_method'])) {
            $query->whereIn("{$prefix}payment_method", Order::paymentMethodFilterValues($filters['payment_method']));
        }

        if (isset($filters['service_mode'])) {
            $query->whereIn("{$prefix}service_mode", Order::serviceModeFilterValues($filters['service_mode']));
        }

        if (isset($filters['status'])) {
            $query->where("{$prefix}status", $filters['status']);
        }

        return $query;
    }

    /**
     * Fetch hybrid operating expenses, inventory COGS/wastage, low-stock alerts,
     * cashier discrepancies, and vendor settlement obligations in a single SQL pass.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     * @return array<string, int>
     */
    private function queryOperationalAndSettlementMetrics(CarbonImmutable $from, CarbonImmutable $to, array $filters): array
    {
        $startAt = $from->startOfDay()->format('Y-m-d H:i:s');
        $endAt = $to->endOfDay()->format('Y-m-d H:i:s');
        $startDate = $from->toDateString();
        $endDate = $to->toDateString();
        $daysInclusive = max(1, (int) $from->diffInDays($to) + 1);

        /**
         * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
         * @return array{0: string, 1: list<int|string>}
         */
        $scopeCond = function (string $alias, array $filters, bool $hasOwnership = true): array {
            $clauses = [];
            $bindings = [];
            if (isset($filters['counter_id'])) {
                $clauses[] = "{$alias}.counter_id = ?";
                $bindings[] = $filters['counter_id'];
            }
            if (isset($filters['vendor_id'])) {
                $clauses[] = "{$alias}.vendor_id = ?";
                $bindings[] = $filters['vendor_id'];
            }
            if ($hasOwnership && isset($filters['ownership_type'])) {
                $clauses[] = "{$alias}.ownership_type = ?";
                $bindings[] = $filters['ownership_type'];
            }

            return [$clauses === [] ? '' : ' AND '.implode(' AND ', $clauses), $bindings];
        };

        // Cash movement standalone refunds (filtered via counters join)
        $cmClauses = ['cm.type = ?', 'cm.occurred_at BETWEEN ? AND ?', "(cm.order_id IS NULL OR NOT EXISTS (SELECT 1 FROM orders cm_o WHERE cm_o.id = cm.order_id AND cm_o.status = 'cancelled'))"];
        $cmBindings = [CashMovementType::Refund->value, $startAt, $endAt];
        if (isset($filters['counter_id'])) {
            $cmClauses[] = 'cm.counter_id = ?';
            $cmBindings[] = $filters['counter_id'];
        }
        if (isset($filters['vendor_id'])) {
            $cmClauses[] = 'cm_c.vendor_id = ?';
            $cmBindings[] = $filters['vendor_id'];
        }
        if (isset($filters['ownership_type'])) {
            $cmClauses[] = "COALESCE(cm_c.ownership_type, 'university_owned') = ?";
            $cmBindings[] = $filters['ownership_type'];
        }
        $cmSql = implode(' AND ', $cmClauses);

        // Expenses (leaf/direct rows only, avoiding parent + child double count)
        [$expScope, $expBind] = $scopeCond('e', $filters);
        $expBase = 'e.status != ? AND DATE(e.incurred_on) >= ? AND DATE(e.incurred_on) <= ? AND NOT EXISTS (SELECT 1 FROM expenses child WHERE child.parent_expense_id = e.id)'.$expScope;
        $expBaseBind = [ExpenseStatus::Void->value, $startDate, $endDate, ...$expBind];

        // Stock movements
        [$smScope, $smBind] = $scopeCond('sm', $filters);
        $smBase = 'sm.occurred_at BETWEEN ? AND ?'.$smScope;
        $smBaseBind = [$startAt, $endAt, ...$smBind];

        // Inventory low-stock alerts (active counters & ingredients)
        [$invScope, $invBind] = $scopeCond('inv', $filters);
        $invSql = 'inv.is_low_stock = 1 AND EXISTS (SELECT 1 FROM ingredients ing WHERE ing.id = inv.ingredient_id AND ing.is_active = 1)'.$invScope;

        // Cashier discrepancies
        [$csScope, $csBind] = $scopeCond('cs', $filters);
        $csSql = 'cs.status IN (?, ?, ?) AND COALESCE(cs.discrepancy_amount, 0) != 0 AND DATE(cs.business_date) >= ? AND DATE(cs.business_date) <= ?'.$csScope;
        $csBindAll = [CashierSessionStatus::Closed->value, CashierSessionStatus::Flagged->value, CashierSessionStatus::Approved->value, $startDate, $endDate, ...$csBind];

        // Settlements (always vendor-operated: evaluate to 0 if filtered strictly to university_owned)
        $vendorOnlyGuard = (($filters['ownership_type'] ?? null) === CounterOwnershipType::UniversityOwned->value) ? ' AND 1 = 0' : '';
        [$stScope, $stBind] = $scopeCond('st', $filters, false);
        $stBase = 'st.status != ? AND DATE(st.period_start) <= ? AND DATE(st.period_end) >= ?'.$stScope.$vendorOnlyGuard;
        $stBaseBind = [SettlementStatus::Void->value, $endDate, $startDate, ...$stBind];

        $stOpenBind = [SettlementStatus::Finalized->value, SettlementStatus::PartiallySettled->value, ...$stBind];
        $stOpenBase = 'st.status IN (?, ?)'.$stScope.$vendorOnlyGuard;

        // Active business agreements fixed rent fallback
        [$baScope, $baBind] = $scopeCond('ba', $filters, false);
        $baSql = 'ba.status = ? AND DATE(ba.effective_from) <= ? AND (ba.effective_to IS NULL OR DATE(ba.effective_to) >= ?)'.$baScope.$vendorOnlyGuard;
        $baBindAll = [$daysInclusive, 'active', $endDate, $startDate, ...$baBind];

        $row = DB::selectOne(
            'SELECT '
            ."COALESCE((SELECT SUM(cm.amount) FROM cash_movements cm LEFT JOIN counters cm_c ON cm_c.id = cm.counter_id WHERE {$cmSql}), 0) as standalone_cash_refunds_cents,"
            ."COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE {$expBase} AND e.ownership_type = ?), 0) as university_expenses_cents,"
            ."COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE {$expBase} AND e.ownership_type = ?), 0) as vendor_expenses_cents,"
            ."COALESCE((SELECT SUM(CASE WHEN sm.type = ? THEN sm.total_cost WHEN sm.type = ? THEN -sm.total_cost ELSE 0 END) FROM stock_movements sm WHERE {$smBase} AND sm.ownership_type = ?), 0) as university_cogs_raw,"
            ."COALESCE((SELECT SUM(CASE WHEN sm.type = ? THEN sm.total_cost WHEN sm.type = ? THEN -sm.total_cost ELSE 0 END) FROM stock_movements sm WHERE {$smBase} AND sm.ownership_type = ?), 0) as vendor_cogs_raw,"
            ."COALESCE((SELECT SUM(sm.total_cost) FROM stock_movements sm WHERE {$smBase} AND sm.type IN (?, ?, ?) AND sm.ownership_type = ?), 0) as university_inventory_loss_cents,"
            ."COALESCE((SELECT SUM(sm.total_cost) FROM stock_movements sm WHERE {$smBase} AND sm.type IN (?, ?, ?) AND sm.ownership_type = ?), 0) as vendor_inventory_loss_cents,"
            ."COALESCE((SELECT COUNT(*) FROM inventory_items inv WHERE {$invSql}), 0) as stock_alerts_count,"
            ."COALESCE((SELECT COUNT(*) FROM cashier_sessions cs WHERE {$csSql}), 0) as cash_discrepancy_count,"
            ."COALESCE((SELECT SUM(cs.discrepancy_amount) FROM cashier_sessions cs WHERE {$csSql}), 0) as cash_discrepancy_net_cents,"
            ."COALESCE((SELECT SUM(ABS(cs.discrepancy_amount)) FROM cashier_sessions cs WHERE {$csSql}), 0) as cash_discrepancy_abs_cents,"
            ."COALESCE((SELECT SUM(st.fixed_rent_amount) FROM counter_settlements st WHERE {$stBase}), 0) as settlement_rent_cents,"
            ."COALESCE((SELECT SUM(st.commission_amount) FROM counter_settlements st WHERE {$stBase}), 0) as settlement_commission_cents,"
            ."COALESCE((SELECT SUM(CASE WHEN st.net_settlement_amount > 0 THEN st.net_settlement_amount ELSE 0 END) FROM counter_settlements st WHERE {$stBase}), 0) as settlement_payable_obligations_cents,"
            ."COALESCE((SELECT SUM(CASE WHEN st.net_settlement_amount < 0 THEN ABS(st.net_settlement_amount) ELSE 0 END) FROM counter_settlements st WHERE {$stBase}), 0) as settlement_receivable_obligations_cents,"
            ."COALESCE((SELECT SUM(CASE WHEN st.net_settlement_amount > 0 AND (st.net_settlement_amount - st.amount_settled) > 0 THEN (st.net_settlement_amount - st.amount_settled) ELSE 0 END) FROM counter_settlements st WHERE {$stOpenBase}), 0) as outstanding_payable_cents,"
            ."COALESCE((SELECT SUM(CASE WHEN st.net_settlement_amount < 0 AND (ABS(st.net_settlement_amount) - st.amount_settled) > 0 THEN (ABS(st.net_settlement_amount) - st.amount_settled) ELSE 0 END) FROM counter_settlements st WHERE {$stOpenBase}), 0) as outstanding_receivable_cents,"
            ."COALESCE((SELECT SUM(CASE WHEN ba.rent_cycle = 'none' THEN 0 WHEN ba.rent_cycle = 'daily' THEN ba.fixed_rent_amount * ? ELSE ba.fixed_rent_amount END) FROM business_agreements ba WHERE {$baSql}), 0) as contracted_rent_cents",
            [
                ...$cmBindings,
                ...$expBaseBind, CounterOwnershipType::UniversityOwned->value,
                ...$expBaseBind, CounterOwnershipType::VendorOperated->value,
                StockMovementType::SaleDeduction->value, StockMovementType::SaleReversalRestock->value, ...$smBaseBind, CounterOwnershipType::UniversityOwned->value,
                StockMovementType::SaleDeduction->value, StockMovementType::SaleReversalRestock->value, ...$smBaseBind, CounterOwnershipType::VendorOperated->value,
                ...$smBaseBind, StockMovementType::Wastage->value, StockMovementType::Expired->value, StockMovementType::Damaged->value, CounterOwnershipType::UniversityOwned->value,
                ...$smBaseBind, StockMovementType::Wastage->value, StockMovementType::Expired->value, StockMovementType::Damaged->value, CounterOwnershipType::VendorOperated->value,
                ...$invBind,
                ...$csBindAll,
                ...$csBindAll,
                ...$csBindAll,
                ...$stBaseBind,
                ...$stBaseBind,
                ...$stBaseBind,
                ...$stBaseBind,
                ...$stOpenBind,
                ...$stOpenBind,
                ...$baBindAll,
            ]
        );

        return [
            'standalone_cash_refunds_cents' => (int) round((float) ($row->standalone_cash_refunds_cents ?? 0)),
            'university_expenses_cents' => (int) round((float) ($row->university_expenses_cents ?? 0)),
            'vendor_expenses_cents' => (int) round((float) ($row->vendor_expenses_cents ?? 0)),
            'university_cogs_cents' => max(0, (int) round((float) ($row->university_cogs_raw ?? 0))),
            'vendor_cogs_cents' => max(0, (int) round((float) ($row->vendor_cogs_raw ?? 0))),
            'university_inventory_loss_cents' => (int) round((float) ($row->university_inventory_loss_cents ?? 0)),
            'vendor_inventory_loss_cents' => (int) round((float) ($row->vendor_inventory_loss_cents ?? 0)),
            'stock_alerts_count' => (int) ($row->stock_alerts_count ?? 0),
            'cash_discrepancy_count' => (int) ($row->cash_discrepancy_count ?? 0),
            'cash_discrepancy_net_cents' => (int) round((float) ($row->cash_discrepancy_net_cents ?? 0)),
            'cash_discrepancy_abs_cents' => (int) round((float) ($row->cash_discrepancy_abs_cents ?? 0)),
            'settlement_rent_cents' => (int) round((float) ($row->settlement_rent_cents ?? 0)),
            'settlement_commission_cents' => (int) round((float) ($row->settlement_commission_cents ?? 0)),
            'settlement_payable_obligations_cents' => (int) round((float) ($row->settlement_payable_obligations_cents ?? 0)),
            'settlement_receivable_obligations_cents' => (int) round((float) ($row->settlement_receivable_obligations_cents ?? 0)),
            'outstanding_payable_cents' => (int) round((float) ($row->outstanding_payable_cents ?? 0)),
            'outstanding_receivable_cents' => (int) round((float) ($row->outstanding_receivable_cents ?? 0)),
            'contracted_rent_cents' => (int) round((float) ($row->contracted_rent_cents ?? 0)),
        ];
    }

    /**
     * SQLite and MySQL disagree on how to pull an hour out of a datetime.
     *
     * Only these three arms are possible, which is what lets the expression be
     * treated as a literal rather than interpolated input. The column is a
     * literal-string parameter for the same reason: nothing but one of the
     * caller's own constants ever reaches the interpolation.
     *
     * @param  literal-string  $column
     * @return literal-string
     */
    private function hourExpression(string $column = 'created_at'): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%H', {$column}) AS INTEGER)",
            'pgsql' => "CAST(EXTRACT(HOUR FROM {$column}) AS INTEGER)",
            default => "HOUR({$column})",
        };
    }
}
