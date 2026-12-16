<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CounterOwnershipType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\StoreSupplierRequest;
use App\Http\Requests\Purchasing\UpdateSupplierRequest;
use App\Models\Counter;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Vendor;
use App\Services\SupplierService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('manage-university-purchasing');

        $requestedOwnership = $request->string('ownership')->value();
        $showVendorScope = $user->isSuperAdmin() && $requestedOwnership === CounterOwnershipType::VendorOperated->value;
        $selectedVendorId = $showVendorScope && $request->filled('vendor_id')
            ? $request->integer('vendor_id')
            : null;

        $suppliersQuery = Supplier::query()
            ->with('vendor:id,name,slug')
            ->withCount(['purchaseOrders', 'invoices']);

        if ($showVendorScope) {
            $suppliersQuery->where('ownership_type', CounterOwnershipType::VendorOperated->value);
            if ($selectedVendorId !== null) {
                $suppliersQuery->where('vendor_id', $selectedVendorId);
            }
        } else {
            $suppliersQuery
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->whereNull('vendor_id');
        }

        if ($request->filled('search')) {
            $term = '%'.trim($request->string('search')->value()).'%';
            $suppliersQuery->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('supplier_code', 'like', $term)
                    ->orWhere('contact_name', 'like', $term);
            });
        }

        $suppliers = $suppliersQuery->orderBy('name')->paginate(20)->withQueryString();

        $universityCounters = Counter::query()
            ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'status']);

        $pendingRequests = PurchaseRequest::query()
            ->with(['counter:id,name,slug', 'supplier:id,name', 'requester:id,name'])
            ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
            ->where('status', PurchaseRequestStatus::Submitted->value)
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        $unpaidBalanceCents = (int) SupplierInvoice::query()
            ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
            ->whereIn('status', [
                SupplierInvoiceStatus::Pending->value,
                SupplierInvoiceStatus::PartiallyPaid->value,
                SupplierInvoiceStatus::Overdue->value,
            ])
            ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
            ->value('balance');

        $summary = [
            'suppliers' => Supplier::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->count(),
            'active_suppliers' => Supplier::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->where('status', SupplierStatus::Active->value)
                ->count(),
            'pending_requests' => PurchaseRequest::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->where('status', PurchaseRequestStatus::Submitted->value)
                ->count(),
            'open_pos' => PurchaseOrder::query()
                ->where('ownership_type', CounterOwnershipType::UniversityOwned->value)
                ->whereIn('status', [
                    PurchaseOrderStatus::Issued->value,
                    PurchaseOrderStatus::InDelivery->value,
                    PurchaseOrderStatus::PartiallyReceived->value,
                ])
                ->count(),
            'unpaid_ap_cents' => $unpaidBalanceCents,
        ];

        $vendors = $user->isSuperAdmin()
            ? Vendor::query()->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

        return view('admin.purchasing.index', compact(
            'suppliers',
            'universityCounters',
            'pendingRequests',
            'summary',
            'vendors',
            'showVendorScope',
            'selectedVendorId',
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('create', [Supplier::class, CounterOwnershipType::UniversityOwned, null]);

        $statuses = SupplierStatus::cases();
        $vendors = $user->isSuperAdmin()
            ? Vendor::query()->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

        return view('admin.purchasing.create', compact('statuses', 'vendors'));
    }

    public function store(StoreSupplierRequest $request, SupplierService $suppliers): RedirectResponse
    {
        $validated = $request->validated();

        $ownership = isset($validated['ownership_type'])
            ? CounterOwnershipType::from((string) $validated['ownership_type'])
            : CounterOwnershipType::UniversityOwned;
        $vendorId = $ownership === CounterOwnershipType::VendorOperated && ! empty($validated['vendor_id'])
            ? (int) $validated['vendor_id']
            : null;

        try {
            $supplier = $suppliers->createSupplier($ownership, $vendorId, $validated, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.purchasing.index', $supplier->isVendorOwned()
                ? ['ownership' => CounterOwnershipType::VendorOperated->value, 'vendor_id' => $supplier->vendor_id]
                : [])
            ->with('success', "Supplier {$supplier->name} ({$supplier->supplier_code}) registered.");
    }

    public function edit(Supplier $supplier): View
    {
        Gate::authorize('update', $supplier);

        $statuses = SupplierStatus::cases();

        return view('admin.purchasing.edit', compact('supplier', 'statuses'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier, SupplierService $suppliers): RedirectResponse
    {
        try {
            $updated = $suppliers->updateSupplier($supplier, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.purchasing.index', $updated->isVendorOwned()
                ? ['ownership' => CounterOwnershipType::VendorOperated->value, 'vendor_id' => $updated->vendor_id]
                : [])
            ->with('success', "Supplier {$updated->name} updated.");
    }
}
