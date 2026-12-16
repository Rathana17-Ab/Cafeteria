<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\ExpenseStatus;
use App\Models\Counter;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manages expense categories, counter-level operating expenses, and shared-overhead allocation
 * strictly inside university or independent vendor ownership boundaries.
 */
class ExpenseService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly FinancialLedgerService $ledger,
    ) {}

    /**
     * Seed baseline categories for an owner if none exist yet.
     *
     * @return Collection<int, ExpenseCategory>
     */
    public function ensureDefaultCategories(CounterOwnershipType $ownership, ?int $vendorId = null): Collection
    {
        $resolvedVendorId = $ownership === CounterOwnershipType::VendorOperated ? $vendorId : null;

        if ($ownership === CounterOwnershipType::VendorOperated && $resolvedVendorId === null) {
            throw new DomainException('A vendor must be specified for vendor expense categories.');
        }

        if (ExpenseCategory::query()->forOwner($ownership, $resolvedVendorId)->exists()) {
            return ExpenseCategory::query()->forOwner($ownership, $resolvedVendorId)->orderBy('name')->get();
        }

        $defaults = $ownership === CounterOwnershipType::UniversityOwned
            ? [
                ['code' => 'UTILITIES', 'name' => 'Electricity, Water & Gas'],
                ['code' => 'PAYROLL', 'name' => 'Kitchen & Cashier Staff Wages'],
                ['code' => 'SUPPLIES', 'name' => 'Packaging & Kitchen Consumables'],
                ['code' => 'MAINTENANCE', 'name' => 'Equipment Maintenance & Repairs'],
                ['code' => 'CLEANING', 'name' => 'Sanitation & Cleaning'],
            ]
            : [
                ['code' => 'STAFF', 'name' => 'Vendor Staff Wages'],
                ['code' => 'PACKAGING', 'name' => 'Cups, Boxes & Takeaway Supplies'],
                ['code' => 'UTILITIES', 'name' => 'Stall Utilities & Gas'],
                ['code' => 'MAINTENANCE', 'name' => 'Equipment Repair & Upkeep'],
                ['code' => 'MISC', 'name' => 'General Stall Operating Expense'],
            ];

        foreach ($defaults as $row) {
            ExpenseCategory::create([
                'ownership_type' => $ownership,
                'vendor_id' => $resolvedVendorId,
                'code' => $row['code'],
                'name' => $row['name'],
                'is_active' => true,
            ]);
        }

        return ExpenseCategory::query()->forOwner($ownership, $resolvedVendorId)->orderBy('name')->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(
        CounterOwnershipType $ownership,
        ?int $vendorId,
        array $data,
    ): ExpenseCategory {
        return ExpenseCategory::create([
            'ownership_type' => $ownership,
            'vendor_id' => $ownership === CounterOwnershipType::VendorOperated ? $vendorId : null,
            'code' => (string) ($data['code'] ?? ''),
            'name' => trim((string) ($data['name'] ?? '')),
            'is_direct_cogs_overhead' => (bool) ($data['is_direct_cogs_overhead'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
        ]);
    }

    /**
     * Record a direct operating expense charged to a single counter.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordDirectExpense(
        Counter $counter,
        ExpenseCategory $category,
        array $data,
        User $actor,
        ?Supplier $supplier = null,
        bool $autoApprove = false,
    ): Expense {
        if (! $category->matchesCounterOwnership($counter)) {
            throw new DomainException('Expense category ownership does not match the target counter.');
        }

        if ($supplier !== null && ! $supplier->matchesCounterOwnership($counter)) {
            throw new DomainException('Supplier ownership does not match the target counter.');
        }

        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw new DomainException('Expense amount must be greater than zero.');
        }

        return DB::transaction(function () use ($counter, $category, $data, $actor, $supplier, $autoApprove, $amount): Expense {
            $expense = Expense::create([
                'expense_code' => $this->inventory->nextSequentialCode(Expense::class, 'expense_code', 'EXP', 4),
                'ownership_type' => $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
                'counter_id' => $counter->id,
                'expense_category_id' => $category->id,
                'supplier_id' => $supplier?->id,
                'allocation_method' => ExpenseAllocationMethod::Direct,
                'title' => trim((string) ($data['title'] ?? '')),
                'amount' => $amount,
                'incurred_on' => ! empty($data['incurred_on'])
                    ? CarbonImmutable::parse((string) $data['incurred_on'])->toDateString()
                    : CarbonImmutable::today()->toDateString(),
                'payment_method' => (string) ($data['payment_method'] ?? 'cash'),
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'status' => $autoApprove ? ExpenseStatus::Approved : ExpenseStatus::Recorded,
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'recorded_by' => $actor->id,
                'approved_by' => $autoApprove ? $actor->id : null,
                'approved_at' => $autoApprove ? now() : null,
            ]);

            $this->ledger->recordExpense($expense, $actor);

            return $expense->fresh(['counter', 'category', 'supplier', 'recorder']) ?? $expense;
        });
    }

    /**
     * Record a shared overhead expense and allocate its cost atomically across multiple
     * counters sharing the same owner (equal split or sales pro-rata).
     *
     * @param  list<int>  $counterIds
     * @param  array<string, mixed>  $data
     */
    public function recordAllocatedExpense(
        CounterOwnershipType $ownership,
        ?int $vendorId,
        ExpenseCategory $category,
        ExpenseAllocationMethod $method,
        array $counterIds,
        array $data,
        User $actor,
        ?Supplier $supplier = null,
        bool $autoApprove = true,
    ): Expense {
        if ($method === ExpenseAllocationMethod::Direct) {
            throw new DomainException('Use recordDirectExpense for single-counter direct expenses.');
        }

        $uniqueCounterIds = array_values(array_unique(array_filter(array_map('intval', $counterIds))));
        if (count($uniqueCounterIds) < 2) {
            throw new DomainException('Shared expense allocation requires at least two counters.');
        }

        $resolvedVendorId = $ownership === CounterOwnershipType::VendorOperated ? $vendorId : null;
        if (! $category->matchesOwner($ownership, $resolvedVendorId)) {
            throw new DomainException('Expense category ownership does not match the allocation owner.');
        }

        $counters = Counter::query()->whereIn('id', $uniqueCounterIds)->orderBy('id')->get();
        if ($counters->count() !== count($uniqueCounterIds)) {
            throw new DomainException('One or more target counters could not be found.');
        }

        foreach ($counters as $counter) {
            $counterOwnership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
            $counterVendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;
            if ($counterOwnership !== $ownership || $counterVendorId !== $resolvedVendorId) {
                throw new DomainException('Shared expense allocations cannot cross university and vendor ownership boundaries.');
            }
        }

        if ($supplier !== null
            && ($supplier->ownership_type !== $ownership || $supplier->vendor_id !== $resolvedVendorId)) {
            throw new DomainException('Supplier ownership does not match the allocation owner.');
        }

        $totalAmount = (int) ($data['amount'] ?? 0);
        if ($totalAmount <= 0) {
            throw new DomainException('Allocated expense amount must be greater than zero.');
        }

        $incurredDate = ! empty($data['incurred_on'])
            ? CarbonImmutable::parse((string) $data['incurred_on'])
            : CarbonImmutable::today();

        $splits = $this->computeCounterAllocations($counters, $totalAmount, $method, $incurredDate);

        return DB::transaction(function () use ($ownership, $resolvedVendorId, $category, $method, $data, $actor, $supplier, $autoApprove, $totalAmount, $incurredDate, $splits): Expense {
            $status = $autoApprove ? ExpenseStatus::Approved : ExpenseStatus::Recorded;
            $approvedAt = $autoApprove ? now() : null;

            $parent = Expense::create([
                'expense_code' => $this->inventory->nextSequentialCode(Expense::class, 'expense_code', 'EXP', 4),
                'ownership_type' => $ownership,
                'vendor_id' => $resolvedVendorId,
                'counter_id' => null,
                'expense_category_id' => $category->id,
                'supplier_id' => $supplier?->id,
                'allocation_method' => $method,
                'title' => trim((string) ($data['title'] ?? '')),
                'amount' => $totalAmount,
                'incurred_on' => $incurredDate->toDateString(),
                'payment_method' => (string) ($data['payment_method'] ?? 'bank_transfer'),
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'status' => $status,
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'recorded_by' => $actor->id,
                'approved_by' => $autoApprove ? $actor->id : null,
                'approved_at' => $approvedAt,
            ]);

            foreach ($splits as $counterId => $allocatedCents) {
                if ($allocatedCents <= 0) {
                    continue;
                }

                Expense::create([
                    'expense_code' => $this->inventory->nextSequentialCode(Expense::class, 'expense_code', 'EXP', 4),
                    'ownership_type' => $ownership,
                    'vendor_id' => $resolvedVendorId,
                    'counter_id' => $counterId,
                    'expense_category_id' => $category->id,
                    'supplier_id' => $supplier?->id,
                    'parent_expense_id' => $parent->id,
                    'allocation_method' => $method,
                    'title' => trim((string) ($data['title'] ?? '')).' (Allocated)',
                    'amount' => $allocatedCents,
                    'incurred_on' => $incurredDate->toDateString(),
                    'payment_method' => (string) ($data['payment_method'] ?? 'bank_transfer'),
                    'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                    'status' => $status,
                    'notes' => $this->nullableTrim($data['notes'] ?? null),
                    'recorded_by' => $actor->id,
                    'approved_by' => $autoApprove ? $actor->id : null,
                    'approved_at' => $approvedAt,
                ]);
            }

            $this->ledger->recordExpense($parent, $actor);

            return $parent->fresh(['allocations.counter', 'category', 'supplier']) ?? $parent;
        });
    }

    public function approveExpense(Expense $expense, User $approver): Expense
    {
        return DB::transaction(function () use ($expense, $approver): Expense {
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ExpenseStatus::Void) {
                throw new DomainException('Voided expenses cannot be approved.');
            }

            if ($locked->status === ExpenseStatus::Approved) {
                return $locked;
            }

            $locked->update([
                'status' => ExpenseStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $locked->allocations()->update([
                'status' => ExpenseStatus::Approved->value,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            return $locked->fresh(['allocations', 'approver']) ?? $locked;
        });
    }

    public function voidExpense(Expense $expense, ?string $reason = null): Expense
    {
        return DB::transaction(function () use ($expense, $reason): Expense {
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ExpenseStatus::Void) {
                throw new DomainException('This expense has already been voided.');
            }

            $note = $reason !== null && trim($reason) !== ''
                ? trim(($locked->notes ? $locked->notes.' | ' : '').'Voided: '.trim($reason))
                : $locked->notes;

            $locked->update([
                'status' => ExpenseStatus::Void,
                'notes' => $note !== null ? mb_substr($note, 0, 500) : null,
            ]);

            $locked->allocations()->update([
                'status' => ExpenseStatus::Void->value,
            ]);

            return $locked->fresh(['allocations']) ?? $locked;
        });
    }

    /**
     * @param  Collection<int, Counter>  $counters
     * @return array<int, int>
     */
    private function computeCounterAllocations(
        Collection $counters,
        int $totalAmount,
        ExpenseAllocationMethod $method,
        CarbonImmutable $incurredDate,
    ): array {
        $ids = $counters->pluck('id')->all();

        $weights = [];
        if ($method === ExpenseAllocationMethod::SalesProRata) {
            $monthStart = $incurredDate->startOfMonth()->startOfDay();
            $monthEnd = $incurredDate->endOfMonth()->endOfDay();

            $salesByCounter = Order::query()
                ->whereIn('counter_id', $ids)
                ->where('payment_status', Order::PAYMENT_PAID)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->groupBy('counter_id')
                ->selectRaw('counter_id, COALESCE(SUM(total_amount), 0) as sales')
                ->pluck('sales', 'counter_id');

            foreach ($ids as $id) {
                $weights[$id] = max(0, (int) ($salesByCounter->get($id) ?? 0));
            }
        }

        $totalWeight = array_sum($weights);
        if ($totalWeight <= 0) {
            foreach ($ids as $id) {
                $weights[$id] = 1;
            }
            $totalWeight = count($ids);
        }

        $result = [];
        $allocatedSum = 0;
        $count = count($ids);

        foreach ($ids as $index => $id) {
            if ($index === $count - 1) {
                $result[$id] = $totalAmount - $allocatedSum;
            } else {
                $share = (int) floor(($totalAmount * $weights[$id]) / $totalWeight);
                $result[$id] = $share;
                $allocatedSum += $share;
            }
        }

        return $result;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
