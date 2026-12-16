<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Http\Controllers\Controller;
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
        Vendor $vendor,
        FinancialSummaryService $summaries,
        SettlementService $settlementService,
        ExpenseService $expenses,
    ): View {
        Gate::authorize('viewFinancials', $vendor);

        $from = $request->filled('from')
            ? CarbonImmutable::parse($request->string('from')->value())
            : CarbonImmutable::today()->startOfMonth();
        $to = $request->filled('to')
            ? CarbonImmutable::parse($request->string('to')->value())
            : CarbonImmutable::today();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $categories = $expenses->ensureDefaultCategories(CounterOwnershipType::VendorOperated, $vendor->id);
        $vendorSummary = $summaries->summarizeVendor($vendor, $from, $to);
        $outstandingBalances = $settlementService->outstandingBalanceForVendor($vendor);

        $vendorCounters = $vendor->counters()->orderBy('name')->get(['id', 'name', 'slug']);
        $vendorSuppliers = Supplier::query()
            ->forOwner(CounterOwnershipType::VendorOperated, $vendor->id)
            ->active()
            ->orderBy('name')
            ->get(['id', 'supplier_code', 'name']);

        $settlements = $vendor->settlements()
            ->with(['counter:id,name', 'agreement:id,agreement_code'])
            ->latest('period_end')
            ->latest('id')
            ->limit(15)
            ->get();

        $recentExpenses = Expense::query()
            ->with(['counter:id,name', 'category:id,code,name'])
            ->where('ownership_type', CounterOwnershipType::VendorOperated->value)
            ->where('vendor_id', $vendor->id)
            ->whereNull('parent_expense_id')
            ->latest('incurred_on')
            ->latest('id')
            ->limit(15)
            ->get();

        $recentTransactions = FinancialTransaction::query()
            ->with('counter:id,name')
            ->where('vendor_id', $vendor->id)
            ->whereBetween('occurred_at', [$from->startOfDay(), $to->endOfDay()])
            ->latest('occurred_at')
            ->latest('id')
            ->limit(25)
            ->get();

        $allocationMethods = ExpenseAllocationMethod::cases();

        return view('vendor.finance.index', compact(
            'vendor',
            'from',
            'to',
            'vendorSummary',
            'outstandingBalances',
            'categories',
            'vendorCounters',
            'vendorSuppliers',
            'settlements',
            'recentExpenses',
            'recentTransactions',
            'allocationMethods',
        ));
    }

    public function storeCategory(StoreExpenseCategoryRequest $request, Vendor $vendor, ExpenseService $expenses): RedirectResponse
    {
        try {
            $category = $expenses->createCategory(
                CounterOwnershipType::VendorOperated,
                $vendor->id,
                $request->validated(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.finance.index', $vendor)
            ->with('success', "Expense category {$category->name} added.");
    }

    public function storeExpense(StoreExpenseRequest $request, Vendor $vendor, ExpenseService $expenses): RedirectResponse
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
                $expense = $expenses->recordDirectExpense($counter, $category, $validated, $user, $supplier, true);
            } else {
                /** @var list<int> $counterIds */
                $counterIds = array_values(array_map('intval', $validated['counter_ids'] ?? []));
                $expense = $expenses->recordAllocatedExpense(
                    ownership: CounterOwnershipType::VendorOperated,
                    vendorId: $vendor->id,
                    category: $category,
                    method: $method,
                    counterIds: $counterIds,
                    data: $validated,
                    actor: $user,
                    supplier: $supplier,
                    autoApprove: true,
                );
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.finance.index', $vendor)
            ->with('success', "Expense {$expense->expense_code} recorded.");
    }

    public function voidExpense(
        VoidExpenseRequest $request,
        Vendor $vendor,
        Expense $expense,
        ExpenseService $expenses,
    ): RedirectResponse {
        $validated = $request->validated();

        try {
            $expenses->voidExpense($expense, (string) $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.finance.index', $vendor)
            ->with('success', "Expense {$expense->expense_code} voided.");
    }

    public function showSettlement(Vendor $vendor, CounterSettlement $settlement): View
    {
        if ($settlement->vendor_id !== $vendor->id) {
            abort(404);
        }

        Gate::authorize('view', $settlement);

        $settlement->load([
            'counter:id,name,slug',
            'agreement:id,agreement_code,title,commission_type,commission_rate_bps,commission_fixed_amount,fixed_rent_amount,rent_cycle',
            'payments.recorder:id,name',
        ]);

        return view('vendor.finance.settlements.show', compact('vendor', 'settlement'));
    }
}
