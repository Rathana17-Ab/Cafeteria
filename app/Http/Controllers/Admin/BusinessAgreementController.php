<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AgreementStatus;
use App\Enums\CounterOwnershipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusinessAgreementRequest;
use App\Http\Requests\Admin\UpdateBusinessAgreementRequest;
use App\Models\BusinessAgreement;
use App\Models\Counter;
use App\Models\Vendor;
use App\Services\AgreementService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BusinessAgreementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', BusinessAgreement::class);

        $query = BusinessAgreement::query()
            ->with(['counter:id,name,slug', 'vendor:id,name,slug', 'approver:id,name']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('agreement_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('counter', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $statusFilter = $request->string('status')->value();
        if ($statusFilter !== '' && AgreementStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->integer('vendor_id'));
        }

        if ($request->filled('counter_id')) {
            $query->where('counter_id', $request->integer('counter_id'));
        }

        $agreements = $query->latest('effective_from')->latest('id')->paginate(15)->withQueryString();

        $summary = [
            'active' => BusinessAgreement::where('status', AgreementStatus::Active->value)->count(),
            'pending' => BusinessAgreement::where('status', AgreementStatus::PendingApproval->value)->count(),
            'draft' => BusinessAgreement::where('status', AgreementStatus::Draft->value)->count(),
            'terminated' => BusinessAgreement::whereIn('status', [AgreementStatus::Terminated->value, AgreementStatus::Expired->value])->count(),
        ];

        $vendors = Vendor::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.agreements.index', compact('agreements', 'summary', 'vendors'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', BusinessAgreement::class);

        $vendorCounters = Counter::query()
            ->where('ownership_type', CounterOwnershipType::VendorOperated->value)
            ->whereNotNull('vendor_id')
            ->with('vendor:id,name,slug')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'vendor_id']);

        $selectedCounterId = $request->integer('counter_id') ?: null;
        $selectedVendorId = $request->integer('vendor_id') ?: null;

        return view('admin.agreements.create', compact('vendorCounters', 'selectedCounterId', 'selectedVendorId'));
    }

    public function store(StoreBusinessAgreementRequest $request, AgreementService $agreements): RedirectResponse
    {
        $validated = $request->validated();
        $counter = Counter::findOrFail((int) $validated['counter_id']);
        $vendor = Vendor::findOrFail((int) $validated['vendor_id']);

        try {
            $agreement = $agreements->createDraft(
                counter: $counter,
                vendor: $vendor,
                data: $validated,
                actor: $request->user(),
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.agreements.show', $agreement)
            ->with('success', "Draft agreement {$agreement->agreement_code} created.");
    }

    public function show(BusinessAgreement $agreement): View
    {
        Gate::authorize('view', $agreement);

        $agreement->load([
            'counter:id,name,slug,ownership_type,vendor_id',
            'vendor:id,name,slug,contact_name,contact_email',
            'creator:id,name',
            'approver:id,name',
            'terminator:id,name',
            'supersededBy:id,agreement_code,title',
            'logs.actor:id,name',
        ]);

        $ordersCount = $agreement->orders()->count();

        return view('admin.agreements.show', compact('agreement', 'ordersCount'));
    }

    public function edit(BusinessAgreement $agreement): View
    {
        Gate::authorize('update', $agreement);

        $agreement->load(['counter:id,name,slug', 'vendor:id,name']);

        return view('admin.agreements.edit', compact('agreement'));
    }

    public function update(
        UpdateBusinessAgreementRequest $request,
        BusinessAgreement $agreement,
        AgreementService $agreements,
    ): RedirectResponse {
        try {
            $agreements->updateDraft(
                agreement: $agreement,
                data: $request->validated(),
                actor: $request->user(),
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.agreements.show', $agreement)
            ->with('success', "Agreement {$agreement->agreement_code} updated.");
    }

    public function submit(Request $request, BusinessAgreement $agreement, AgreementService $agreements): RedirectResponse
    {
        Gate::authorize('submit', $agreement);

        try {
            $agreements->submitForApproval(
                agreement: $agreement,
                actor: $request->user(),
                notes: $request->string('notes')->trim()->value() ?: null,
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Agreement {$agreement->agreement_code} submitted for approval.");
    }

    public function approve(Request $request, BusinessAgreement $agreement, AgreementService $agreements): RedirectResponse
    {
        Gate::authorize('approve', $agreement);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        try {
            $agreements->approveAndActivate(
                agreement: $agreement,
                approver: $user,
                notes: $request->string('notes')->trim()->value() ?: null,
                supersedeOverlapping: $request->boolean('supersede_overlapping'),
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Agreement {$agreement->agreement_code} approved and activated.");
    }

    public function terminate(Request $request, BusinessAgreement $agreement, AgreementService $agreements): RedirectResponse
    {
        Gate::authorize('terminate', $agreement);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validate([
            'termination_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $agreements->terminate(
                agreement: $agreement,
                actor: $user,
                reason: (string) $validated['termination_reason'],
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Agreement {$agreement->agreement_code} terminated.");
    }
}
