<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\FinancialDirection;
use App\Enums\FinancialTransactionCategory;
use App\Enums\SettlementDirection;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SettlementPayment;
use App\Models\SupplierPayment;
use App\Models\User;

/**
 * Append-only immutable financial ledger writer distinguishing real collections,
 * Bakong sandbox simulations, operating expenses, supplier payouts, and vendor settlements.
 */
class FinancialLedgerService
{
    public function __construct(
        private readonly InventoryService $inventory,
    ) {}

    public function recordOrderCollection(Order $order, ?Payment $payment = null, ?User $actor = null): ?FinancialTransaction
    {
        $amount = (int) round((float) $order->total_amount);
        if ($amount <= 0) {
            return null;
        }

        $existing = FinancialTransaction::query()
            ->where('order_id', $order->id)
            ->where('category', FinancialTransactionCategory::OrderCollection->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $resolvedPayment = $payment ?? ($order->payment_id !== null ? $order->payment : null);
        $isSandbox = $resolvedPayment !== null && $resolvedPayment->isSandboxSimulated();

        return FinancialTransaction::create([
            'transaction_code' => $this->nextTransactionCode(),
            'ownership_type' => $order->ownership_type ?? CounterOwnershipType::UniversityOwned,
            'vendor_id' => $order->ownership_type === CounterOwnershipType::VendorOperated ? $order->vendor_id : null,
            'counter_id' => $order->counter_id,
            'category' => FinancialTransactionCategory::OrderCollection,
            'direction' => FinancialDirection::Inflow,
            'amount' => $amount,
            'payment_method' => $order->payment_method,
            'is_sandbox' => $isSandbox,
            'reference_no' => $resolvedPayment !== null ? $resolvedPayment->reference : $order->reference_no,
            'description' => "Order collection {$order->reference_no}".($isSandbox ? ' (Sandbox)' : ''),
            'order_id' => $order->id,
            'payment_id' => $resolvedPayment !== null ? $resolvedPayment->id : null,
            'recorded_by' => $actor?->id,
            'occurred_at' => $order->paid_at ?? now(),
        ]);
    }

    public function recordOrderRefund(Order $order, ?User $actor = null, ?string $referenceNo = null): ?FinancialTransaction
    {
        $amount = (int) round((float) $order->total_amount);
        if ($amount <= 0) {
            return null;
        }

        $existing = FinancialTransaction::query()
            ->where('order_id', $order->id)
            ->where('category', FinancialTransactionCategory::OrderRefund->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $payment = $order->payment_id !== null ? $order->payment : null;

        return FinancialTransaction::create([
            'transaction_code' => $this->nextTransactionCode(),
            'ownership_type' => $order->ownership_type ?? CounterOwnershipType::UniversityOwned,
            'vendor_id' => $order->ownership_type === CounterOwnershipType::VendorOperated ? $order->vendor_id : null,
            'counter_id' => $order->counter_id,
            'category' => FinancialTransactionCategory::OrderRefund,
            'direction' => FinancialDirection::Outflow,
            'amount' => $amount,
            'payment_method' => $order->payment_method,
            'is_sandbox' => $payment !== null && $payment->isSandboxSimulated(),
            'reference_no' => $referenceNo ?? $order->reference_no,
            'description' => "Order refund {$order->reference_no}",
            'order_id' => $order->id,
            'payment_id' => $payment?->id,
            'recorded_by' => $actor?->id,
            'occurred_at' => now(),
        ]);
    }

    public function recordExpense(Expense $expense, ?User $actor = null): ?FinancialTransaction
    {
        if ($expense->amount <= 0 || $expense->parent_expense_id !== null) {
            return null;
        }

        $existing = FinancialTransaction::query()
            ->where('expense_id', $expense->id)
            ->where('category', FinancialTransactionCategory::OperatingExpense->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return FinancialTransaction::create([
            'transaction_code' => $this->nextTransactionCode(),
            'ownership_type' => $expense->ownership_type ?? CounterOwnershipType::UniversityOwned,
            'vendor_id' => $expense->isVendorOwned() ? $expense->vendor_id : null,
            'counter_id' => $expense->counter_id,
            'category' => FinancialTransactionCategory::OperatingExpense,
            'direction' => FinancialDirection::Outflow,
            'amount' => $expense->amount,
            'payment_method' => $expense->payment_method,
            'is_sandbox' => false,
            'reference_no' => $expense->reference_no ?? $expense->expense_code,
            'description' => "Expense {$expense->expense_code}: {$expense->title}",
            'expense_id' => $expense->id,
            'recorded_by' => $actor !== null ? $actor->id : $expense->recorded_by,
            'occurred_at' => now(),
        ]);
    }

    public function recordSupplierPayment(SupplierPayment $payment, ?User $actor = null): FinancialTransaction
    {
        $existing = FinancialTransaction::query()
            ->where('supplier_payment_id', $payment->id)
            ->where('category', FinancialTransactionCategory::SupplierPayment->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return FinancialTransaction::create([
            'transaction_code' => $this->nextTransactionCode(),
            'ownership_type' => $payment->ownership_type ?? CounterOwnershipType::UniversityOwned,
            'vendor_id' => $payment->ownership_type === CounterOwnershipType::VendorOperated ? $payment->vendor_id : null,
            'counter_id' => $payment->counter_id,
            'category' => FinancialTransactionCategory::SupplierPayment,
            'direction' => FinancialDirection::Outflow,
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method->value,
            'is_sandbox' => false,
            'reference_no' => $payment->reference_no ?? $payment->payment_code,
            'description' => "Supplier payment {$payment->payment_code}",
            'supplier_payment_id' => $payment->id,
            'recorded_by' => $actor !== null ? $actor->id : $payment->recorded_by,
            'occurred_at' => $payment->paid_at ?? now(),
        ]);
    }

    public function recordSettlementPayment(
        CounterSettlement $settlement,
        SettlementPayment $payment,
        ?User $actor = null,
    ): FinancialTransaction {
        $existing = FinancialTransaction::query()
            ->where('settlement_payment_id', $payment->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $isToVendor = $payment->direction === SettlementDirection::ToVendor;

        return FinancialTransaction::create([
            'transaction_code' => $this->nextTransactionCode(),
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $settlement->vendor_id,
            'counter_id' => $settlement->counter_id,
            'category' => $isToVendor
                ? FinancialTransactionCategory::SettlementPayout
                : FinancialTransactionCategory::SettlementCollection,
            'direction' => $isToVendor ? FinancialDirection::Outflow : FinancialDirection::Inflow,
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method->value,
            'is_sandbox' => false,
            'reference_no' => $payment->reference_no ?? $payment->payment_code,
            'description' => "Settlement {$settlement->settlement_code} ({$payment->direction->label()})",
            'counter_settlement_id' => $settlement->id,
            'settlement_payment_id' => $payment->id,
            'recorded_by' => $actor !== null ? $actor->id : $payment->recorded_by,
            'occurred_at' => $payment->paid_at ?? now(),
        ]);
    }

    private function nextTransactionCode(): string
    {
        return $this->inventory->nextSequentialCode(FinancialTransaction::class, 'transaction_code', 'FIN', 5);
    }
}
