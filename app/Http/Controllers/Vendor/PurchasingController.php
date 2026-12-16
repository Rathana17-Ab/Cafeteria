<?php

namespace App\Http\Controllers\Vendor;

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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PurchasingController extends Controller
{
    public function index(Request $request, Vendor $vendor): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('viewAny', [Supplier::class, CounterOwnershipType::VendorOperated, $vendor]);

        $vendorCounters = $vendor->counters()
            ->orderBy('name')
            ->get()
            ->filter(fn (Counter $counter): bool => $user->hasCounterAccess($counter))
            ->values();

        $accessibleCounterIds = $vendorCounters->pluck('id')->all();

        $suppliers = Supplier::query()
            ->forOwner(CounterOwnershipType::VendorOperated, $vendor->id)
            ->withCount(['purchaseOrders', 'invoices'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $recentOrders = $accessibleCounterIds === []
            ? collect()
            : PurchaseOrder::query()
                ->with(['counter:id,name,slug', 'supplier:id,name'])
                ->where('vendor_id', $vendor->id)
                ->whereIn('counter_id', $accessibleCounterIds)
                ->latest('created_at')
                ->latest('id')
                ->limit(12)
                ->get();

        $unpaidApCents = $accessibleCounterIds === []
            ? 0
            : (int) SupplierInvoice::query()
                ->where('vendor_id', $vendor->id)
                ->whereIn('counter_id', $accessibleCounterIds)
                ->whereIn('status', [
                    SupplierInvoiceStatus::Pending->value,
                    SupplierInvoiceStatus::PartiallyPaid->value,
                    SupplierInvoiceStatus::Overdue->value,
                ])
                ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
                ->value('balance');

        $summary = [
            'suppliers' => Supplier::query()->forOwner(CounterOwnershipType::VendorOperated, $vendor->id)->count(),
            'pending_requests' => $accessibleCounterIds === []
                ? 0
                : PurchaseRequest::query()
                    ->where('vendor_id', $vendor->id)
                    ->whereIn('counter_id', $accessibleCounterIds)
                    ->where('status', PurchaseRequestStatus::Submitted->value)
                    ->count(),
            'open_pos' => $accessibleCounterIds === []
                ? 0
                : PurchaseOrder::query()
                    ->where('vendor_id', $vendor->id)
                    ->whereIn('counter_id', $accessibleCounterIds)
                    ->whereIn('status', [
                        PurchaseOrderStatus::Issued->value,
                        PurchaseOrderStatus::InDelivery->value,
                        PurchaseOrderStatus::PartiallyReceived->value,
                    ])
                    ->count(),
            'unpaid_ap_cents' => $unpaidApCents,
        ];

        $canManageSuppliers = $user->can('create', [Supplier::class, CounterOwnershipType::VendorOperated, $vendor]);
        $statuses = SupplierStatus::cases();

        return view('vendor.purchasing.index', compact(
            'vendor',
            'vendorCounters',
            'suppliers',
            'recentOrders',
            'summary',
            'canManageSuppliers',
            'statuses',
        ));
    }

    public function storeSupplier(StoreSupplierRequest $request, Vendor $vendor, SupplierService $suppliers): RedirectResponse
    {
        try {
            $supplier = $suppliers->createSupplier(
                CounterOwnershipType::VendorOperated,
                $vendor->id,
                $request->validated(),
                $request->user(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.purchasing.index', $vendor)
            ->with('success', "Supplier {$supplier->name} ({$supplier->supplier_code}) registered.");
    }

    public function editSupplier(Vendor $vendor, Supplier $supplier): View
    {
        if (! $supplier->isVendorOwned() || $supplier->vendor_id !== $vendor->id) {
            abort(404);
        }

        Gate::authorize('update', $supplier);

        $statuses = SupplierStatus::cases();

        return view('vendor.purchasing.edit', compact('vendor', 'supplier', 'statuses'));
    }

    public function updateSupplier(
        UpdateSupplierRequest $request,
        Vendor $vendor,
        Supplier $supplier,
        SupplierService $suppliers,
    ): RedirectResponse {
        if (! $supplier->isVendorOwned() || $supplier->vendor_id !== $vendor->id) {
            abort(404);
        }

        try {
            $updated = $suppliers->updateSupplier($supplier, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vendor.purchasing.index', $vendor)
            ->with('success', "Supplier {$updated->name} updated.");
    }
}
