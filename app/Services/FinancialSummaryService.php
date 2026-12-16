<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseStatus;
use App\Enums\OrderStatus;
use App\Enums\SettlementStatus;
use App\Enums\StockMovementType;
use App\Models\BusinessAgreement;
use App\Models\CashMovement;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\Vendor;
use Carbon\CarbonImmutable;

/**
 * Computes counter-level and platform-wide P&L, COGS, collections (distinguishing real vs
 * sandbox KHQR), operating expenses, and agreement-driven rent & commission without
 * double-counting independent vendor sales as university revenue.
 */
class FinancialSummaryService
{
    /**
     * Summarize financial performance for one counter over an inclusive date range.
     *
     * @return array{
     *     counter_id: int,
     *     counter_name: string,
     *     ownership_type: CounterOwnershipType,
     *     vendor_id: ?int,
     *     period_start: string,
     *     period_end: string,
     *     orders_count: int,
     *     cancelled_orders_count: int,
     *     gross_sales_cents: int,
     *     discounts_cents: int,
     *     refunds_cents: int,
     *     net_sales_cents: int,
     *     wallet_collected_cents: int,
     *     khqr_real_collected_cents: int,
     *     khqr_sandbox_collected_cents: int,
     *     cash_collected_cents: int,
     *     platform_collected_cents: int,
     *     cogs_cents: int,
     *     inventory_loss_cents: int,
     *     operating_expenses_cents: int,
     *     operating_profit_cents: int,
     *     commission_cents: int,
     *     fixed_rent_cents: int,
     *     university_charges_cents: int,
     *     vendor_remaining_income_cents: int,
     *     net_platform_settlement_cents: int,
     *     governing_agreement_id: ?int,
     * }
     */
    public function summarizeCounter(
        Counter $counter,
        CarbonImmutable $from,
        CarbonImmutable $to,
        ?int $fixedRentOverrideCents = null,
    ): array {
        $startAt = $from->startOfDay();
        $endAt = $to->endOfDay();
        $startDate = $from->toDateString();
        $endDate = $to->toDateString();

        $orders = Order::query()
            ->with('payment:id,method,bank_hash')
            ->where('counter_id', $counter->id)
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereBetween('created_at', [$startAt, $endAt])
            ->get();

        $activePaid = $orders->filter(fn (Order $o): bool => $o->status !== OrderStatus::Cancelled);
        $cancelledPaid = $orders->filter(fn (Order $o): bool => $o->status === OrderStatus::Cancelled);

        $grossActiveCents = (int) $activePaid->sum(
            fn (Order $o): int => (int) round((float) $o->total_amount) + (int) round((float) $o->discount_amount),
        );
        $grossCancelledCents = (int) $cancelledPaid->sum(
            fn (Order $o): int => (int) round((float) $o->total_amount) + (int) round((float) $o->discount_amount),
        );
        $grossSalesCents = $grossActiveCents + $grossCancelledCents;

        $discountsCents = (int) $orders->sum(fn (Order $o): int => (int) round((float) $o->discount_amount));
        $cancelledRefundsCents = (int) $cancelledPaid->sum(fn (Order $o): int => (int) round((float) $o->total_amount));

        $standaloneCashRefundsCents = (int) CashMovement::query()
            ->where('counter_id', $counter->id)
            ->where('type', CashMovementType::Refund->value)
            ->whereBetween('occurred_at', [$startAt, $endAt])
            ->where(function ($q) use ($cancelledPaid): void {
                $cancelledIds = $cancelledPaid->pluck('id')->all();
                $q->whereNull('order_id');
                if ($cancelledIds !== []) {
                    $q->orWhereNotIn('order_id', $cancelledIds);
                }
            })
            ->sum('amount');

        $refundsCents = $cancelledRefundsCents + $standaloneCashRefundsCents;
        $netSalesCents = $grossSalesCents - $discountsCents - $refundsCents;

        $walletCents = 0;
        $khqrRealCents = 0;
        $khqrSandboxCents = 0;
        $cashCents = 0;

        foreach ($activePaid as $order) {
            $orderNetCents = (int) round((float) $order->total_amount);
            $method = (string) ($order->payment_method ?? 'campus_wallet');

            if (in_array($method, ['campus_wallet', 'wallet'], true)) {
                $walletCents += $orderNetCents;
            } elseif (in_array($method, ['khqr_demo', 'khqr'], true)) {
                $isSandbox = $order->payment !== null && $order->payment->isSandboxSimulated();
                if ($isSandbox) {
                    $khqrSandboxCents += $orderNetCents;
                } else {
                    $khqrRealCents += $orderNetCents;
                }
            } elseif (in_array($method, ['counter_cash', 'cash'], true)) {
                $cashCents += $orderNetCents;
            }
        }

        $cashCents = max(0, $cashCents - $standaloneCashRefundsCents);
        $platformCollectedCents = $walletCents + $khqrRealCents + $khqrSandboxCents;

        // Cost of Goods Sold strictly from Phase 3 inventory movements (deductions less pending-cancel restocks)
        $stockSums = StockMovement::query()
            ->where('counter_id', $counter->id)
            ->whereBetween('occurred_at', [$startAt, $endAt])
            ->whereIn('type', [
                StockMovementType::SaleDeduction->value,
                StockMovementType::SaleReversalRestock->value,
                StockMovementType::Wastage->value,
                StockMovementType::Expired->value,
                StockMovementType::Damaged->value,
            ])
            ->groupBy('type')
            ->selectRaw('type, COALESCE(SUM(total_cost), 0) as total')
            ->pluck('total', 'type');

        $saleDeductionCost = (int) round((float) ($stockSums->get(StockMovementType::SaleDeduction->value) ?? 0));
        $saleReversalCost = (int) round((float) ($stockSums->get(StockMovementType::SaleReversalRestock->value) ?? 0));
        $cogsCents = max(0, $saleDeductionCost - $saleReversalCost);

        $inventoryLossCents = (int) round(
            (float) ($stockSums->get(StockMovementType::Wastage->value) ?? 0)
            + (float) ($stockSums->get(StockMovementType::Expired->value) ?? 0)
            + (float) ($stockSums->get(StockMovementType::Damaged->value) ?? 0),
        );

        // Operating expenses at counter level (direct + allocated child rows, excluding voided)
        $operatingExpensesCents = (int) Expense::query()
            ->where('counter_id', $counter->id)
            ->where('status', '!=', ExpenseStatus::Void->value)
            ->whereDate('incurred_on', '>=', $startDate)
            ->whereDate('incurred_on', '<=', $endDate)
            ->sum('amount');

        $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $operatingProfitCents = $netSalesCents - $cogsCents - $operatingExpensesCents;

        $commissionCents = 0;
        $fixedRentCents = 0;
        $governingAgreement = null;

        if ($ownership === CounterOwnershipType::VendorOperated) {
            $agreementIds = $activePaid->pluck('business_agreement_id')->filter()->unique()->all();
            $agreementsById = $agreementIds !== []
                ? BusinessAgreement::query()->whereIn('id', $agreementIds)->get()->keyBy('id')
                : collect();

            foreach ($activePaid as $order) {
                if ($order->ownership_type !== CounterOwnershipType::VendorOperated) {
                    continue;
                }

                /** @var BusinessAgreement|null $agreement */
                $agreement = $order->business_agreement_id !== null
                    ? $agreementsById->get($order->business_agreement_id)
                    : $counter->effectiveAgreementForDate($order->created_at);

                if ($agreement !== null) {
                    $commissionCents += $this->calculateCommissionForOrder($order, $agreement);
                }
            }

            $governingAgreement = $counter->effectiveAgreementForDate($to)
                ?? $counter->effectiveAgreementForDate($from)
                ?? $counter->activeAgreement()->first();

            $fixedRentCents = $fixedRentOverrideCents
                ?? ($governingAgreement !== null ? $this->calculateFixedRentForPeriod($governingAgreement, $from, $to) : 0);
        }

        $universityChargesCents = $commissionCents + $fixedRentCents;
        $vendorRemainingIncomeCents = $ownership === CounterOwnershipType::VendorOperated
            ? $netSalesCents - $cogsCents - $operatingExpensesCents - $universityChargesCents
            : 0;
        $netPlatformSettlementCents = $ownership === CounterOwnershipType::VendorOperated
            ? $platformCollectedCents - $universityChargesCents
            : 0;

        return [
            'counter_id' => $counter->id,
            'counter_name' => $counter->name,
            'ownership_type' => $ownership,
            'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
            'period_start' => $startDate,
            'period_end' => $endDate,
            'orders_count' => $activePaid->count(),
            'cancelled_orders_count' => $cancelledPaid->count(),
            'gross_sales_cents' => $grossSalesCents,
            'discounts_cents' => $discountsCents,
            'refunds_cents' => $refundsCents,
            'net_sales_cents' => $netSalesCents,
            'wallet_collected_cents' => $walletCents,
            'khqr_real_collected_cents' => $khqrRealCents,
            'khqr_sandbox_collected_cents' => $khqrSandboxCents,
            'cash_collected_cents' => $cashCents,
            'platform_collected_cents' => $platformCollectedCents,
            'cogs_cents' => $cogsCents,
            'inventory_loss_cents' => $inventoryLossCents,
            'operating_expenses_cents' => $operatingExpensesCents,
            'operating_profit_cents' => $operatingProfitCents,
            'commission_cents' => $commissionCents,
            'fixed_rent_cents' => $fixedRentCents,
            'university_charges_cents' => $universityChargesCents,
            'vendor_remaining_income_cents' => $vendorRemainingIncomeCents,
            'net_platform_settlement_cents' => $netPlatformSettlementCents,
            'governing_agreement_id' => $governingAgreement?->id,
        ];
    }

    /**
     * Aggregate financial performance across the entire platform while keeping
     * University-owned sales/profit strictly separate from Vendor-owned sales.
     *
     * @return array{
     *     university_counters: list<array<string, mixed>>,
     *     vendor_counters: list<array<string, mixed>>,
     *     university_net_sales_cents: int,
     *     university_cogs_cents: int,
     *     university_expenses_cents: int,
     *     university_unallocated_expenses_cents: int,
     *     university_counter_profit_cents: int,
     *     university_commission_income_cents: int,
     *     university_rent_income_cents: int,
     *     university_total_operating_profit_cents: int,
     *     vendor_net_sales_cents: int,
     *     vendor_cogs_cents: int,
     *     vendor_expenses_cents: int,
     *     vendor_remaining_income_cents: int,
     *     real_khqr_collected_cents: int,
     *     sandbox_khqr_collected_cents: int,
     *     wallet_collected_cents: int,
     *     cash_collected_cents: int,
     * }
     */
    public function summarizePlatform(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $counters = Counter::query()->with('vendor:id,name,slug')->orderBy('name')->get();

        $universityCounters = [];
        $vendorCounters = [];

        $uniNetSales = 0;
        $uniCogs = 0;
        $uniExpenses = 0;
        $uniCounterProfit = 0;

        $vendorNetSales = 0;
        $vendorCogs = 0;
        $vendorExpenses = 0;
        $vendorRemainingIncome = 0;
        $commissionIncome = 0;
        $rentIncome = 0;

        $realKhqr = 0;
        $sandboxKhqr = 0;
        $wallet = 0;
        $cash = 0;

        foreach ($counters as $counter) {
            $row = $this->summarizeCounter($counter, $from, $to);
            $realKhqr += $row['khqr_real_collected_cents'];
            $sandboxKhqr += $row['khqr_sandbox_collected_cents'];
            $wallet += $row['wallet_collected_cents'];
            $cash += $row['cash_collected_cents'];

            if ($row['ownership_type'] === CounterOwnershipType::UniversityOwned) {
                $universityCounters[] = $row;
                $uniNetSales += $row['net_sales_cents'];
                $uniCogs += $row['cogs_cents'];
                $uniExpenses += $row['operating_expenses_cents'];
                $uniCounterProfit += $row['operating_profit_cents'];
            } else {
                $counterVendor = $counter->vendor;
                $row['vendor_name'] = $counterVendor !== null ? $counterVendor->name : 'Vendor';
                $vendorCounters[] = $row;
                $vendorNetSales += $row['net_sales_cents'];
                $vendorCogs += $row['cogs_cents'];
                $vendorExpenses += $row['operating_expenses_cents'];
                $vendorRemainingIncome += $row['vendor_remaining_income_cents'];
                $commissionIncome += $row['commission_cents'];
                $rentIncome += $row['fixed_rent_cents'];
            }
        }

        // Unallocated direct university expenses (counter_id IS NULL and not already split to children)
        $unallocatedUniExpenses = (int) Expense::query()
            ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
            ->whereNull('counter_id')
            ->whereDoesntHave('allocations')
            ->where('status', '!=', ExpenseStatus::Void->value)
            ->whereDate('incurred_on', '>=', $from->toDateString())
            ->whereDate('incurred_on', '<=', $to->toDateString())
            ->sum('amount');

        $universityTotalOperatingProfit = ($uniCounterProfit - $unallocatedUniExpenses)
            + $commissionIncome
            + $rentIncome;

        return [
            'university_counters' => $universityCounters,
            'vendor_counters' => $vendorCounters,
            'university_net_sales_cents' => $uniNetSales,
            'university_cogs_cents' => $uniCogs,
            'university_expenses_cents' => $uniExpenses + $unallocatedUniExpenses,
            'university_unallocated_expenses_cents' => $unallocatedUniExpenses,
            'university_counter_profit_cents' => $uniCounterProfit,
            'university_commission_income_cents' => $commissionIncome,
            'university_rent_income_cents' => $rentIncome,
            'university_total_operating_profit_cents' => $universityTotalOperatingProfit,
            'vendor_net_sales_cents' => $vendorNetSales,
            'vendor_cogs_cents' => $vendorCogs,
            'vendor_expenses_cents' => $vendorExpenses,
            'vendor_remaining_income_cents' => $vendorRemainingIncome,
            'real_khqr_collected_cents' => $realKhqr,
            'sandbox_khqr_collected_cents' => $sandboxKhqr,
            'wallet_collected_cents' => $wallet,
            'cash_collected_cents' => $cash,
        ];
    }

    /**
     * Summarize financial performance across one vendor's accessible counters.
     *
     * @return array{
     *     counters: list<array<string, mixed>>,
     *     net_sales_cents: int,
     *     cogs_cents: int,
     *     operating_expenses_cents: int,
     *     commission_cents: int,
     *     fixed_rent_cents: int,
     *     remaining_business_income_cents: int,
     *     payable_to_vendor_cents: int,
     *     receivable_from_vendor_cents: int,
     * }
     */
    public function summarizeVendor(Vendor $vendor, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $counters = $vendor->counters()->orderBy('name')->get();
        $rows = [];
        $netSales = 0;
        $cogs = 0;
        $opex = 0;
        $commission = 0;
        $rent = 0;
        $remainingIncome = 0;

        foreach ($counters as $counter) {
            $summary = $this->summarizeCounter($counter, $from, $to);
            $rows[] = $summary;
            $netSales += $summary['net_sales_cents'];
            $cogs += $summary['cogs_cents'];
            $opex += $summary['operating_expenses_cents'];
            $commission += $summary['commission_cents'];
            $rent += $summary['fixed_rent_cents'];
            $remainingIncome += $summary['vendor_remaining_income_cents'];
        }

        $openSettlements = CounterSettlement::query()
            ->where('vendor_id', $vendor->id)
            ->whereIn('status', [
                SettlementStatus::Finalized->value,
                SettlementStatus::PartiallySettled->value,
            ])
            ->get();

        $payableToVendor = 0;
        $receivableFromVendor = 0;
        foreach ($openSettlements as $settlement) {
            $balance = $settlement->remainingSettlementBalanceCents();
            if ($settlement->isPayableToVendor()) {
                $payableToVendor += $balance;
            } elseif ($settlement->isReceivableFromVendor()) {
                $receivableFromVendor += $balance;
            }
        }

        return [
            'counters' => $rows,
            'net_sales_cents' => $netSales,
            'cogs_cents' => $cogs,
            'operating_expenses_cents' => $opex,
            'commission_cents' => $commission,
            'fixed_rent_cents' => $rent,
            'remaining_business_income_cents' => $remainingIncome,
            'payable_to_vendor_cents' => $payableToVendor,
            'receivable_from_vendor_cents' => $receivableFromVendor,
        ];
    }

    public function calculateCommissionForOrder(Order $order, BusinessAgreement $agreement): int
    {
        $netOrderCents = max(0, (int) round((float) $order->total_amount));
        $type = $agreement->commission_type;
        $rateBps = max(0, $agreement->commission_rate_bps);
        $fixedCents = max(0, (int) round((float) $agreement->commission_fixed_amount));

        $pctFee = $type->usesPercentage()
            ? (int) round(($netOrderCents * $rateBps) / 10000)
            : 0;

        $fixedFee = $type->usesFixedPerOrder()
            ? $fixedCents
            : 0;

        return $pctFee + $fixedFee;
    }

    public function calculateFixedRentForPeriod(
        BusinessAgreement $agreement,
        CarbonImmutable $from,
        CarbonImmutable $to,
    ): int {
        $baseRent = max(0, (int) round((float) $agreement->fixed_rent_amount));
        if ($baseRent === 0) {
            return 0;
        }

        return match ($agreement->rent_cycle->value) {
            'none' => 0,
            'daily' => $baseRent * ((int) $from->diffInDays($to) + 1),
            default => $baseRent,
        };
    }
}
