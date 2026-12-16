<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\SettlementStatus;
use App\Enums\SupplierPaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\GenerateSettlementRequest;
use App\Http\Requests\Finance\RecordSettlementPaymentRequest;
use App\Http\Requests\Finance\StoreExpenseCategoryRequest;
use App\Http\Requests\Finance\StoreExpenseRequest;
use App\Http\Requests\Finance\VoidExpenseRequest;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ExpenseService;
use App\Services\FinancialSummaryService;
use App\Services\SettlementService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FinanceController extends Controller
{
    public function index(
        Request $request,
        FinancialSummaryService $summaries,
        ExpenseService $expenses,
    ): View {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('manage-university-finance');

        [$from, $to] = $this->resolvePeriod($request);

        $categories = $expenses->ensureDefaultCategories(CounterOwnershipType::UniversityOwned);
        $platformSummary = $summaries->summarizePlatform($from, $to);

        $universityCounters = Counter::query()
            ->universityOwned()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'status']);

        $universitySuppliers = Supplier::query()
            ->forOwner(CounterOwnershipType::UniversityOwned)
            ->active()
            ->orderBy('name')
            ->get(['id', 'supplier_code', 'name']);

        $recentExpenses = Expense::query()
            ->with(['counter:id,name', 'category:id,code,name', 'recorder:id,name', 'allocations:id,parent_expense_id,counter_id,amount'])
            ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
            ->whereNull('parent_expense_id')
            ->latest('incurred_on')
            ->latest('id')
            ->limit(20)
            ->get();

        $ledgerQuery = FinancialTransaction::query()
            ->with(['counter:id,name', 'vendor:id,name', 'recorder:id,name'])
            ->whereBetween('occurred_at', [$from->startOfDay(), $to->endOfDay()]);

        if (! $user->isSuperAdmin() || $request->string('scope')->value() !== 'all') {
            $ledgerQuery->where('ownership_type', CounterOwnershipType::UniversityOwned->value);
        }

        $recentTransactions = $ledgerQuery
            ->latest('occurred_at')
            ->latest('id')
            ->limit(25)
            ->get();

        $openSettlementPayables = (int) CounterSettlement::query()
            ->whereIn('status', [SettlementStatus::Finalized->value, SettlementStatus::PartiallySettled->value])
            ->where('net_settlement_amount', '>', 0)
            ->selectRaw('COALESCE(SUM(net_settlement_amount - amount_settled), 0) as balance')
            ->value('balance');

        $openSettlementReceivables = (int) CounterSettlement::query()
            ->whereIn('status', [SettlementStatus::Finalized->value, SettlementStatus::PartiallySettled->value])
            ->where('net_settlement_amount', '<', 0)
            ->selectRaw('COALESCE(SUM(ABS(net_settlement_amount) - amount_settled), 0) as balance')
            ->value('balance');

        $allocationMethods = ExpenseAllocationMethod::cases();

        return view('admin.finance.index', compact(
            'from',
            'to',
            'platformSummary',
            'categories',
            'universityCounters',
            'universitySuppliers',
            'recentExpenses',
            'recentTransactions',
            'openSettlementPayables',
            'openSettlementReceivables',
            'allocationMethods',
        ));
    }

    public function storeCategory(StoreExpenseCategoryRequest $request, ExpenseService $expenses): RedirectResponse
    {
        $validated = $request->validated();
        $ownership = isset($validated['ownership_type'])
            ? CounterOwnershipType::from((string) $validated['ownership_type'])
            : CounterOwnershipType::UniversityOwned;
        $vendorId = $ownership === CounterOwnershipType::VendorOperated && ! empty($validated['vendor_id'])
            ? (int) $validated['vendor_id']
            : null;

        try {
            $category = $expenses->createCategory($ownership, $vendorId, $validated);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.finance.index')
            ->with('success', "Expense category {$category->name} ({$category->code}) added.");
    }

    public function storeExpense(StoreExpenseRequest $request, ExpenseService $expenses): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $category = ExpenseCategory::findOrFail((int) $validated['expense_category_id']);
        $supplier = ! empty($validated['supplier_id']) ? Supplier::find((int) $validated['supplier_id']) : null;
        $method = isset($validated['allocation_method'])
            ? ExpenseAllocationMethod::from((string) $validated['allocation_method'])
            : ExpenseAllocationMethod::Direct;

        try {
            if ($method === ExpenseAllocationMethod::Direct) {
                $counter = Counter::findOrFail((int) $validated['counter_id']);
                $expense = $expenses->recordDirectExpense(
                    counter: $counter,
                    category: $category,
                    data: $validated,
                    actor: $user,
                    supplier: $supplier,
                    autoApprove: $request->boolean('auto_approve', true),
                );
            } else {
                $ownership = isset($validated['ownership_type'])
                    ? CounterOwnershipType::from((string) $validated['ownership_type'])
                    : CounterOwnershipType::UniversityOwned;
                $vendorId = $ownership === CounterOwnershipType::VendorOperated && ! empty($validated['vendor_id'])
                    ? (int) $validated['vendor_id']
                    : null;

                /** @var list<int> $counterIds */
                $counterIds = array_values(array_map('intval', $validated['counter_ids'] ?? []));

                $expense = $expenses->recordAllocatedExpense(
                    ownership: $ownership,
                    vendorId: $vendorId,
                    category: $category,
                    method: $method,
                    counterIds: $counterIds,
                    data: $validated,
                    actor: $user,
                    supplier: $supplier,
                    autoApprove: $request->boolean('auto_approve', true),
                );
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.finance.index')
            ->with('success', "Expense {$expense->expense_code} recorded.");
    }

    public function approveExpense(Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        Gate::authorize('approve', $expense);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $expenses->approveExpense($expense, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Expense {$expense->expense_code} approved.");
    }

    public function voidExpense(VoidExpenseRequest $request, Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $expenses->voidExpense($expense, (string) $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Expense {$expense->expense_code} voided.");
    }

    public function settlementsIndex(Request $request): View
    {
        Gate::authorize('manage-university-finance');

        $settlementsQuery = CounterSettlement::query()
            ->with(['counter:id,name,slug', 'vendor:id,name,slug', 'agreement:id,agreement_code'])
            ->latest('period_end')
            ->latest('id');

        if ($request->filled('vendor_id')) {
            $settlementsQuery->where('vendor_id', $request->integer('vendor_id'));
        }

        if ($request->filled('status')) {
            $settlementsQuery->where('status', $request->string('status')->value());
        }

        $settlements = $settlementsQuery->paginate(20)->withQueryString();

        $vendorCounters = Counter::query()
            ->vendorOperated()
            ->with('vendor:id,name,slug')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'vendor_id']);

        $vendors = Vendor::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $statuses = SettlementStatus::cases();

        return view('admin.finance.settlements.index', compact(
            'settlements',
            'vendorCounters',
            'vendors',
            'statuses',
        ));
    }

    public function generateSettlement(GenerateSettlementRequest $request, SettlementService $settlements): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $counter = Counter::findOrFail((int) $validated['counter_id']);

        try {
            $settlement = $settlements->generateSettlement(
                counter: $counter,
                from: CarbonImmutable::parse((string) $validated['period_start']),
                to: CarbonImmutable::parse((string) $validated['period_end']),
                actor: $user,
                fixedRentOverrideCents: isset($validated['fixed_rent_override']) && $validated['fixed_rent_override'] !== ''
                    ? (int) $validated['fixed_rent_override']
                    : null,
                adjustmentsCents: (int) ($validated['adjustments_amount'] ?? 0),
                notes: $validated['notes'] ?? null,
                finalizeImmediately: $request->boolean('finalize_immediately'),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.finance.settlements.show', $settlement)
            ->with('success', "Settlement statement {$settlement->settlement_code} generated.");
    }

    public function showSettlement(CounterSettlement $settlement): View
    {
        Gate::authorize('view', $settlement);

        $settlement->load([
            'counter:id,name,slug',
            'vendor:id,name,slug',
            'agreement:id,agreement_code,title,commission_type,commission_rate_bps,commission_fixed_amount,fixed_rent_amount,rent_cycle',
            'generator:id,name',
            'finalizer:id,name',
            'payments.recorder:id,name',
        ]);

        $paymentMethods = SupplierPaymentMethod::cases();

        return view('admin.finance.settlements.show', compact('settlement', 'paymentMethods'));
    }

    public function finalizeSettlement(CounterSettlement $settlement, SettlementService $settlements): RedirectResponse
    {
        Gate::authorize('finalize', $settlement);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $settlements->finalize($settlement, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.finance.settlements.show', $settlement)
            ->with('success', "Settlement {$settlement->settlement_code} finalized.");
    }

    public function voidSettlement(Request $request, CounterSettlement $settlement, SettlementService $settlements): RedirectResponse
    {
        Gate::authorize('void', $settlement);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $settlements->void($settlement, (string) $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.finance.settlements.show', $settlement)
            ->with('success', "Settlement {$settlement->settlement_code} voided.");
    }

    public function recordSettlementPayment(
        RecordSettlementPaymentRequest $request,
        CounterSettlement $settlement,
        SettlementService $settlements,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $method = SupplierPaymentMethod::from((string) $validated['payment_method']);

        try {
            $payment = $settlements->recordPayment(
                settlement: $settlement,
                amountCents: (int) $validated['amount'],
                method: $method,
                actor: $user,
                referenceNo: $validated['reference_no'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.finance.settlements.show', $settlement)
            ->with('success', "Settlement payment {$payment->payment_code} recorded.");
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolvePeriod(Request $request): array
    {
        $from = $request->filled('from')
            ? CarbonImmutable::parse($request->string('from')->value())
            : CarbonImmutable::today()->startOfMonth();
        $to = $request->filled('to')
            ? CarbonImmutable::parse($request->string('to')->value())
            : CarbonImmutable::today();

        if ($to->lt($from)) {
            return [$to, $from];
        }

        return [$from, $to];
    }
}
