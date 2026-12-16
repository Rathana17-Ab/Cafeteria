<?php

namespace App\Http\Controllers\Counter;

use App\Enums\CashierSessionStatus;
use App\Enums\CashMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\ApproveCashierSessionRequest;
use App\Http\Requests\Counter\CloseCashierSessionRequest;
use App\Http\Requests\Counter\OpenCashierSessionRequest;
use App\Http\Requests\Counter\StoreCashMovementRequest;
use App\Models\CashierSession;
use App\Models\Counter;
use App\Models\Order;
use App\Services\CashierSessionService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CashierSessionController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        Gate::authorize('viewAny', [CashierSession::class, $counter]);

        $openSession = $counter->openCashierSession()
            ->with([
                'opener:id,name',
                'movements' => fn ($q) => $q->with(['recorder:id,name', 'order:id,reference_no'])->limit(25),
            ])
            ->first();

        $historyQuery = $counter->cashierSessions()
            ->with(['opener:id,name', 'closer:id,name', 'approver:id,name'])
            ->withCount('movements');

        $statusFilter = $request->string('status')->value();
        if ($statusFilter !== '' && CashierSessionStatus::tryFrom($statusFilter) !== null) {
            $historyQuery->where('status', $statusFilter);
        }

        if ($request->filled('date')) {
            $historyQuery->whereDate('business_date', $request->string('date')->value());
        }

        $sessions = $historyQuery->latest('opened_at')->latest('id')->paginate(15)->withQueryString();

        $cashOrdersForRefund = $counter->orders()
            ->where('payment_method', 'counter_cash')
            ->where('payment_status', Order::PAYMENT_PAID)
            ->latest('paid_at')
            ->limit(25)
            ->get(['id', 'reference_no', 'total_amount']);

        $summary = [
            'today_shifts' => $counter->cashierSessions()->whereDate('business_date', today())->count(),
            'flagged_count' => $counter->cashierSessions()->where('status', CashierSessionStatus::Flagged->value)->count(),
            'approved_count' => $counter->cashierSessions()->where('status', CashierSessionStatus::Approved->value)->count(),
        ];

        return view('counter.cash-sessions.index', compact(
            'counter',
            'openSession',
            'sessions',
            'cashOrdersForRefund',
            'summary',
        ));
    }

    public function store(OpenCashierSessionRequest $request, Counter $counter, CashierSessionService $cashSessions): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validated();
        $businessDate = ! empty($validated['business_date'])
            ? CarbonImmutable::parse((string) $validated['business_date'])
            : null;

        try {
            $session = $cashSessions->openSession(
                counter: $counter,
                actor: $user,
                openingCashCents: (int) $validated['opening_cash'],
                shiftLabel: (string) $validated['shift_label'],
                businessDate: $businessDate,
                notes: $validated['opening_notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.cash-sessions.index', $counter)
            ->with('success', "Cashier session {$session->session_code} opened ({$session->shift_label}).");
    }

    public function show(Counter $counter, CashierSession $cashierSession): View
    {
        if ($cashierSession->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('view', $cashierSession);

        $cashierSession->load([
            'opener:id,name,email',
            'closer:id,name,email',
            'approver:id,name,email',
            'movements' => fn ($q) => $q->with(['recorder:id,name', 'order:id,reference_no', 'payment:id,reference']),
        ]);

        return view('counter.cash-sessions.show', compact('counter', 'cashierSession'));
    }

    public function recordMovement(
        StoreCashMovementRequest $request,
        Counter $counter,
        CashierSession $cashierSession,
        CashierSessionService $cashSessions,
    ): RedirectResponse {
        if ($cashierSession->counter_id !== $counter->id) {
            abort(404);
        }

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validated();
        $type = CashMovementType::from((string) $validated['type']);
        $order = ! empty($validated['order_id']) ? Order::findOrFail((int) $validated['order_id']) : null;

        try {
            $cashSessions->recordManualMovement(
                session: $cashierSession,
                actor: $user,
                type: $type,
                amountCents: (int) $validated['amount'],
                reason: (string) $validated['reason'],
                order: $order,
                reference: $validated['reference'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$type->label()} recorded.");
    }

    public function close(
        CloseCashierSessionRequest $request,
        Counter $counter,
        CashierSession $cashierSession,
        CashierSessionService $cashSessions,
    ): RedirectResponse {
        if ($cashierSession->counter_id !== $counter->id) {
            abort(404);
        }

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validated();

        try {
            $closed = $cashSessions->closeSession(
                session: $cashierSession,
                closer: $user,
                actualCashCents: (int) $validated['actual_cash'],
                discrepancyExplanation: $validated['discrepancy_explanation'] ?? null,
                closingNotes: $validated['closing_notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $closed->status === CashierSessionStatus::Flagged
            ? "Session {$closed->session_code} closed with a discrepancy ({$closed->formatted_discrepancy}). Pending manager approval."
            : "Session {$closed->session_code} closed and balanced.";

        return redirect()
            ->route('counter.cash-sessions.show', [$counter, $closed])
            ->with('success', $message);
    }

    public function approve(
        ApproveCashierSessionRequest $request,
        Counter $counter,
        CashierSession $cashierSession,
        CashierSessionService $cashSessions,
    ): RedirectResponse {
        if ($cashierSession->counter_id !== $counter->id) {
            abort(404);
        }

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        try {
            $cashSessions->approveSession(
                session: $cashierSession,
                approver: $user,
                approvalNotes: $request->validated('approval_notes') ?? null,
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Session {$cashierSession->session_code} approved by manager.");
    }
}
