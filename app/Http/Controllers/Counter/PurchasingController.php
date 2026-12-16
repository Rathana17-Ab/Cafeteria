<?php

namespace App\Http\Controllers\Counter;

use App\Enums\CounterOwnershipType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\ConvertPurchaseRequestRequest;
use App\Http\Requests\Counter\ReceiveGoodsRequest;
use App\Http\Requests\Counter\RecordSupplierPaymentRequest;
use App\Http\Requests\Counter\RejectPurchaseRequestRequest;
use App\Http\Requests\Counter\StorePurchaseOrderRequest;
use App\Http\Requests\Counter\StorePurchaseRequestRequest;
use App\Http\Requests\Counter\StoreSupplierInvoiceRequest;
use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\PurchasingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PurchasingController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('viewAny', [PurchaseOrder::class, $counter]);

        $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;

        $purchaseRequests = $counter->purchaseRequests()
            ->with(['supplier:id,name', 'requester:id,name', 'reviewer:id,name', 'items.ingredient:id,sku,name,base_unit'])
            ->latest('created_at')
            ->latest('id')
            ->limit(15)
            ->get();

        $purchaseOrders = $counter->purchaseOrders()
            ->with(['supplier:id,name,supplier_code', 'creator:id,name'])
            ->withCount(['items', 'goodsReceipts'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $recentReceipts = $counter->goodsReceipts()
            ->with(['supplier:id,name', 'purchaseOrder:id,po_number', 'receiver:id,name'])
            ->latest('received_at')
            ->latest('id')
            ->limit(10)
            ->get();

        $activeSuppliers = Supplier::query()
            ->forOwner($ownership, $vendorId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'supplier_code', 'name', 'payment_terms_days']);

        $ownerIngredients = Ingredient::query()
            ->forOwner($ownership, $vendorId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_unit', 'standard_unit_cost']);

        $unpaidApCents = (int) $counter->supplierInvoices()
            ->whereIn('status', [
                SupplierInvoiceStatus::Pending->value,
                SupplierInvoiceStatus::PartiallyPaid->value,
                SupplierInvoiceStatus::Overdue->value,
            ])
            ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
            ->value('balance');

        $summary = [
            'pending_requests' => $counter->purchaseRequests()->where('status', PurchaseRequestStatus::Submitted->value)->count(),
            'active_pos' => $counter->purchaseOrders()->whereIn('status', [
                PurchaseOrderStatus::Issued->value,
                PurchaseOrderStatus::InDelivery->value,
                PurchaseOrderStatus::PartiallyReceived->value,
            ])->count(),
            'receipts_count' => $counter->goodsReceipts()->count(),
            'unpaid_ap_cents' => $unpaidApCents,
        ];

        $canCreateRequest = $user->can('create', [PurchaseRequest::class, $counter]);
        $canManagePurchasing = $user->can('create', [PurchaseOrder::class, $counter]);

        return view('counter.purchasing.index', compact(
            'counter',
            'purchaseRequests',
            'purchaseOrders',
            'recentReceipts',
            'activeSuppliers',
            'ownerIngredients',
            'summary',
            'canCreateRequest',
            'canManagePurchasing',
        ));
    }

    public function storeRequest(StorePurchaseRequestRequest $request, Counter $counter, PurchasingService $purchasing): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $supplier = ! empty($validated['supplier_id'])
            ? Supplier::find((int) $validated['supplier_id'])
            : null;

        /** @var list<array{ingredient_id: int, quantity_requested: float|int|string, estimated_unit_cost?: int|null, notes?: string|null}> $lines */
        $lines = [];
        foreach ($validated['lines'] as $line) {
            $lines[] = [
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity_requested' => $line['quantity_requested'],
                'estimated_unit_cost' => isset($line['estimated_unit_cost']) ? (int) $line['estimated_unit_cost'] : null,
                'notes' => isset($line['notes']) ? (string) $line['notes'] : null,
            ];
        }

        try {
            $pr = $purchasing->createRequest(
                counter: $counter,
                lines: $lines,
                actor: $user,
                supplier: $supplier,
                meta: [
                    'needed_by_date' => $validated['needed_by_date'] ?? null,
                    'justification' => $validated['justification'] ?? null,
                ],
                submitImmediately: $request->boolean('submit_immediately', true),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.index', $counter)
            ->with('success', "Purchase request {$pr->request_code} saved.");
    }

    public function submitRequest(Counter $counter, PurchaseRequest $purchaseRequest, PurchasingService $purchasing): RedirectResponse
    {
        if ($purchaseRequest->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('submit', $purchaseRequest);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $purchasing->submitRequest($purchaseRequest, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.index', $counter)
            ->with('success', "{$purchaseRequest->request_code} submitted for manager approval.");
    }

    public function approveRequest(Counter $counter, PurchaseRequest $purchaseRequest, PurchasingService $purchasing): RedirectResponse
    {
        if ($purchaseRequest->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('approve', $purchaseRequest);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $purchasing->approveRequest($purchaseRequest, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.index', $counter)
            ->with('success', "{$purchaseRequest->request_code} approved.");
    }

    public function rejectRequest(
        RejectPurchaseRequestRequest $request,
        Counter $counter,
        PurchaseRequest $purchaseRequest,
        PurchasingService $purchasing,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        try {
            $purchasing->rejectRequest($purchaseRequest, $user, (string) $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.index', $counter)
            ->with('success', "{$purchaseRequest->request_code} rejected.");
    }

    public function cancelRequest(Counter $counter, PurchaseRequest $purchaseRequest, PurchasingService $purchasing): RedirectResponse
    {
        if ($purchaseRequest->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('cancel', $purchaseRequest);

        try {
            $purchasing->cancelRequest($purchaseRequest);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.index', $counter)
            ->with('success', "{$purchaseRequest->request_code} cancelled.");
    }

    public function convertRequest(
        ConvertPurchaseRequestRequest $request,
        Counter $counter,
        PurchaseRequest $purchaseRequest,
        PurchasingService $purchasing,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $supplier = Supplier::findOrFail((int) $validated['supplier_id']);

        /** @var array<int, int> $unitCostOverrides */
        $unitCostOverrides = [];
        if (isset($validated['unit_costs']) && is_array($validated['unit_costs'])) {
            foreach ($validated['unit_costs'] as $ingId => $cost) {
                if ($cost !== null && $cost !== '') {
                    $unitCostOverrides[(int) $ingId] = (int) $cost;
                }
            }
        }

        try {
            $po = $purchasing->createOrderFromRequest(
                request: $purchaseRequest,
                supplier: $supplier,
                actor: $user,
                unitCostOverridesByIngredientId: $unitCostOverrides,
                meta: [
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                    'tax_amount' => (int) ($validated['tax_amount'] ?? 0),
                    'notes' => $validated['notes'] ?? null,
                ],
                issueImmediately: $request->boolean('issue_immediately', true),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.orders.show', [$counter, $po])
            ->with('success', "Purchase order {$po->po_number} generated from {$purchaseRequest->request_code}.");
    }

    public function storeOrder(StorePurchaseOrderRequest $request, Counter $counter, PurchasingService $purchasing): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $supplier = Supplier::findOrFail((int) $validated['supplier_id']);

        /** @var list<array{ingredient_id: int, quantity_ordered: float|int|string, unit_cost?: int|null, notes?: string|null}> $lines */
        $lines = [];
        foreach ($validated['lines'] as $line) {
            $lines[] = [
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity_ordered' => $line['quantity_ordered'],
                'unit_cost' => isset($line['unit_cost']) ? (int) $line['unit_cost'] : null,
                'notes' => isset($line['notes']) ? (string) $line['notes'] : null,
            ];
        }

        try {
            $po = $purchasing->createOrder(
                counter: $counter,
                supplier: $supplier,
                lines: $lines,
                actor: $user,
                meta: [
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                    'delivery_reference' => $validated['delivery_reference'] ?? null,
                    'tax_amount' => (int) ($validated['tax_amount'] ?? 0),
                    'notes' => $validated['notes'] ?? null,
                ],
                issueImmediately: $request->boolean('issue_immediately', true),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.orders.show', [$counter, $po])
            ->with('success', "Purchase order {$po->po_number} created.");
    }

    public function showOrder(Counter $counter, PurchaseOrder $purchaseOrder): View
    {
        if ($purchaseOrder->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('view', $purchaseOrder);

        $purchaseOrder->load([
            'supplier',
            'purchaseRequest:id,request_code',
            'creator:id,name',
            'approver:id,name',
            'items.ingredient:id,sku,name,base_unit',
            'goodsReceipts' => fn ($q) => $q->with(['receiver:id,name', 'items.ingredient:id,sku,name,base_unit'])->latest('received_at'),
            'invoices' => fn ($q) => $q->with('supplier:id,name')->latest('invoice_date'),
        ]);

        return view('counter.purchasing.orders.show', compact('counter', 'purchaseOrder'));
    }

    public function issueOrder(Counter $counter, PurchaseOrder $purchaseOrder, PurchasingService $purchasing): RedirectResponse
    {
        if ($purchaseOrder->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('issue', $purchaseOrder);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $purchasing->issueOrder($purchaseOrder, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.orders.show', [$counter, $purchaseOrder])
            ->with('success', "Purchase order {$purchaseOrder->po_number} issued to supplier.");
    }

    public function markInDelivery(Request $request, Counter $counter, PurchaseOrder $purchaseOrder, PurchasingService $purchasing): RedirectResponse
    {
        if ($purchaseOrder->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('markInDelivery', $purchaseOrder);

        $validated = $request->validate([
            'delivery_reference' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $purchasing->markInDelivery($purchaseOrder, $validated['delivery_reference'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.orders.show', [$counter, $purchaseOrder])
            ->with('success', "{$purchaseOrder->po_number} marked in delivery. Post a Goods Receipt upon arrival.");
    }

    public function receiveGoods(
        ReceiveGoodsRequest $request,
        Counter $counter,
        PurchaseOrder $purchaseOrder,
        PurchasingService $purchasing,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        /** @var list<array{purchase_order_item_id: int, quantity_received: float|int|string, quantity_rejected?: float|int|string|null, unit_cost?: int|null, notes?: string|null}> $lines */
        $lines = [];
        foreach ($validated['lines'] as $line) {
            $lines[] = [
                'purchase_order_item_id' => (int) $line['purchase_order_item_id'],
                'quantity_received' => $line['quantity_received'],
                'quantity_rejected' => $line['quantity_rejected'] ?? 0,
                'unit_cost' => isset($line['unit_cost']) ? (int) $line['unit_cost'] : null,
                'notes' => isset($line['notes']) ? (string) $line['notes'] : null,
            ];
        }

        try {
            $receipt = $purchasing->receiveGoods(
                order: $purchaseOrder,
                lines: $lines,
                receiver: $user,
                deliveryNoteNumber: $validated['delivery_note_number'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.orders.show', [$counter, $purchaseOrder])
            ->with('success', "Goods receipt {$receipt->receipt_code} posted to counter stock.");
    }

    public function cancelOrder(Counter $counter, PurchaseOrder $purchaseOrder, PurchasingService $purchasing): RedirectResponse
    {
        if ($purchaseOrder->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('cancel', $purchaseOrder);

        $user = request()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $purchasing->cancelOrder($purchaseOrder, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.orders.show', [$counter, $purchaseOrder])
            ->with('success', "Purchase order {$purchaseOrder->po_number} cancelled.");
    }

    public function invoicesIndex(Request $request, Counter $counter): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('viewAny', [SupplierInvoice::class, $counter]);

        $ownership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;

        $invoices = $counter->supplierInvoices()
            ->with(['supplier:id,name,supplier_code', 'purchaseOrder:id,po_number', 'goodsReceipt:id,receipt_code'])
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $activeSuppliers = Supplier::query()
            ->forOwner($ownership, $vendorId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'supplier_code', 'name', 'payment_terms_days']);

        $recentOrders = $counter->purchaseOrders()
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'po_number', 'supplier_id', 'total_amount']);

        $unpaidBalanceCents = (int) $counter->supplierInvoices()
            ->whereIn('status', [
                SupplierInvoiceStatus::Pending->value,
                SupplierInvoiceStatus::PartiallyPaid->value,
                SupplierInvoiceStatus::Overdue->value,
            ])
            ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
            ->value('balance');

        $canCreateInvoice = $user->can('create', [SupplierInvoice::class, $counter]);

        return view('counter.purchasing.invoices.index', compact(
            'counter',
            'invoices',
            'activeSuppliers',
            'recentOrders',
            'unpaidBalanceCents',
            'canCreateInvoice',
        ));
    }

    public function storeInvoice(StoreSupplierInvoiceRequest $request, Counter $counter, PurchasingService $purchasing): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $supplier = Supplier::findOrFail((int) $validated['supplier_id']);
        $po = ! empty($validated['purchase_order_id']) ? PurchaseOrder::find((int) $validated['purchase_order_id']) : null;
        $receipt = ! empty($validated['goods_receipt_id']) ? GoodsReceipt::find((int) $validated['goods_receipt_id']) : null;

        try {
            $invoice = $purchasing->recordInvoice($counter, $supplier, $validated, $user, $po, $receipt);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('counter.purchasing.invoices.show', [$counter, $invoice])
            ->with('success', "Supplier invoice {$invoice->internal_code} recorded.");
    }

    public function showInvoice(Counter $counter, SupplierInvoice $supplierInvoice): View
    {
        if ($supplierInvoice->counter_id !== $counter->id) {
            abort(404);
        }

        Gate::authorize('view', $supplierInvoice);

        $supplierInvoice->load([
            'supplier',
            'purchaseOrder:id,po_number',
            'goodsReceipt:id,receipt_code',
            'recorder:id,name',
            'payments' => fn ($q) => $q->with('recorder:id,name')->latest('paid_at'),
        ]);

        $paymentMethods = SupplierPaymentMethod::cases();

        return view('counter.purchasing.invoices.show', compact('counter', 'supplierInvoice', 'paymentMethods'));
    }

    public function recordPayment(
        RecordSupplierPaymentRequest $request,
        Counter $counter,
        SupplierInvoice $supplierInvoice,
        PurchasingService $purchasing,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();
        $method = SupplierPaymentMethod::from((string) $validated['payment_method']);

        try {
            $payment = $purchasing->recordPayment(
                invoice: $supplierInvoice,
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
            ->route('counter.purchasing.invoices.show', [$counter, $supplierInvoice])
            ->with('success', "Payment {$payment->payment_code} recorded.");
    }
}
