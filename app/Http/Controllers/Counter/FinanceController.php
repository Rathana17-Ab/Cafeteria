<?php

namespace App\Http\Controllers\Counter;

use App\Enums\CounterOwnershipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreExpenseRequest;
use App\Http\Requests\Finance\VoidExpenseRequest;
use App\Models\Counter;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\FinancialSummaryService;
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
        Counter $counter,
        FinancialSummaryService $summaries,
        ExpenseService $expensesService,
    ): View {
        Gate::authorize('view-counter-financials', $counter);

        $from = $request->filled('from')
            ? CarbonImmutable::parse($request->string('from')->value())
            : CarbonImmutable::today()->startOfMonth();
        $to = $request->filled('to')
            ? CarbonImmutable::parse($request->string('to')->value())
            : CarbonImmutable::today();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;

        $summary = $summaries->summarizeCounter($counter, $from, $to);
        $categories = $expensesService->ensureDefaultCategories($ownership, $vendorId);

        $ownerSuppliers = Supplier::query()
            ->forOwner($ownership, $vendorId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'supplier_code', 'name']);

        $expenses = $counter->expenses()
            ->with(['category:id,code,name', 'supplier:id,name', 'recorder:id,name'])
            ->whereDate('incurred_on', '>=', $from->toDateString())
            ->whereDate('incurred_on', '<=', $to->toDateString())
            ->latest('incurred_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $transactions = FinancialTransaction::query()
            ->with('recorder:id,name')
            ->where('counter_id', $counter->id)
            ->whereBetween('occurred_at', [$from->startOfDay(), $to->endOfDay()])
            ->latest('occurred_at')
            ->latest('id')
            ->limit(25)
            ->get();

        $canManageExpenses = $request->user()?->can('create', [Expense::class, $counter]) ?? false;

        return view('counter.finance.index', compact(
            'counter',
            'from',
            'to',
            'summary',
            'categories',
            'ownerSuppliers',
            'expenses',
            'transactions',
            'canManageExpenses',
        ));
    }

    public function storeExpense(StoreExpenseRequest $request, Counter $counter, ExpenseService $expensesService): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $category = ExpenseCategory::findOrFail((int) $validated['expense_category_id']);
        $supplier = ! empty($validated['supplier_id']) ? Supplier::find((int) $validated['supplier_id']) : null;

        try {
            $expense = $expensesService->recordDirectExpense(
                counter: $counter,
                category: $category,
                data: $validated,
                actor: $user,
                supplier: $supplier,
                autoApprove: $request->boolean('auto_approve', $user->isCounterAdmin($counter)),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.finance.index', $counter)
            ->with('success', "Expense {$expense->expense_code} recorded.");
    }

    public function approveExpense(Counter $counter, Expense $expense, ExpenseService $expensesService): RedirectResponse
    {
        if ($expense->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('approve', $expense);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $expensesService->approveExpense($expense, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.finance.index', $counter)
            ->with('success', "Expense {$expense->expense_code} approved.");
    }

    public function voidExpense(
        VoidExpenseRequest $request,
        Counter $counter,
        Expense $expense,
        ExpenseService $expensesService,
    ): RedirectResponse {
        $validated = $request->validated();

        try {
            $expensesService->voidExpense($expense, (string) $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.finance.index', $counter)
            ->with('success', "Expense {$expense->expense_code} voided.");
    }
}
