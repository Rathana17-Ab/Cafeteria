<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates the complete counter purchasing lifecycle:
 * Purchase Request -> Manager Approval -> Purchase Order -> Supplier Delivery ->
 * Goods Receipt (posts physical stock) -> Supplier Invoice -> Supplier Payment.
 */
class PurchasingService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly NotificationDispatcher $notifications,
        private readonly FinancialLedgerService $ledger,
    ) {}

    /**
     * Create a purchase request (draft or immediately submitted) without adding stock.
     *
     * @param  list<array{ingredient_id: int, quantity_requested: float|int|string, estimated_unit_cost?: int|null, notes?: string|null}>  $lines
     * @param  array<string, mixed>  $meta
     */
    public function createRequest(
        Counter $counter,
        array $lines,
        User $actor,
        ?Supplier $supplier = null,
        array $meta = [],
        bool $submitImmediately = false,
    ): PurchaseRequest {
        if ($lines === []) {
            throw new DomainException('A purchase request must contain at least one ingredient line.');
        }

        if ($supplier !== null && ! $supplier->matchesCounterOwnership($counter)) {
            throw new DomainException('Selected supplier does not belong to this counter\'s owner.');
        }

        $request = DB::transaction(function () use ($counter, $lines, $actor, $supplier, $meta, $submitImmediately): PurchaseRequest {
            $seenIds = [];
            $resolvedLines = [];
            $estimatedTotal = 0;

            foreach ($lines as $line) {
                $ingredientId = (int) $line['ingredient_id'];
                if (isset($seenIds[$ingredientId])) {
                    throw new DomainException('Duplicate ingredients are not allowed on the same purchase request.');
                }
                $seenIds[$ingredientId] = true;

                $ingredient = Ingredient::findOrFail($ingredientId);
                if (! $ingredient->matchesCounterOwnership($counter)) {
                    throw new DomainException("Ingredient '{$ingredient->name}' does not belong to this counter's owner.");
                }

                $qty = (float) $line['quantity_requested'];
                if ($qty <= 0) {
                    throw new DomainException('Requested quantity must be greater than zero.');
                }

                $unitCost = isset($line['estimated_unit_cost'])
                    ? (int) $line['estimated_unit_cost']
                    : (int) round((float) $ingredient->standard_unit_cost);
                if ($unitCost < 0) {
                    throw new DomainException('Estimated unit cost cannot be negative.');
                }

                $estimatedTotal += (int) round($qty * $unitCost);
                $resolvedLines[] = [
                    'ingredient_id' => $ingredientId,
                    'quantity_requested' => number_format($qty, 3, '.', ''),
                    'estimated_unit_cost' => $unitCost,
                    'notes' => $this->nullableTrim($line['notes'] ?? null),
                ];
            }

            $pr = PurchaseRequest::create([
                'request_code' => $this->inventory->nextSequentialCode(PurchaseRequest::class, 'request_code', 'PR', 4),
                'ownership_type' => $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
                'counter_id' => $counter->id,
                'supplier_id' => $supplier?->id,
                'status' => $submitImmediately ? PurchaseRequestStatus::Submitted : PurchaseRequestStatus::Draft,
                'needed_by_date' => $meta['needed_by_date'] ?? null,
                'estimated_total' => $estimatedTotal,
                'justification' => $this->nullableTrim($meta['justification'] ?? null),
                'requested_by' => $actor->id,
                'submitted_at' => $submitImmediately ? now() : null,
            ]);

            foreach ($resolvedLines as $resolved) {
                PurchaseRequestItem::create([
                    'purchase_request_id' => $pr->id,
                    ...$resolved,
                ]);
            }

            return $pr->fresh(['items.ingredient', 'supplier', 'counter', 'requester']) ?? $pr;
        });

        if ($submitImmediately) {
            $this->notifications->notifyPurchaseRequestSubmitted($request);
        }

        return $request;
    }

    public function submitRequest(PurchaseRequest $request, User $actor): PurchaseRequest
    {
        $submitted = DB::transaction(function () use ($request): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PurchaseRequestStatus::Draft) {
                throw new DomainException('Only draft purchase requests can be submitted for approval.');
            }

            if (! $locked->items()->exists()) {
                throw new DomainException('Cannot submit an empty purchase request.');
            }

            $locked->update([
                'status' => PurchaseRequestStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $locked->fresh(['items.ingredient', 'supplier', 'counter', 'requester']) ?? $locked;
        });

        $this->notifications->notifyPurchaseRequestSubmitted($submitted);

        return $submitted;
    }

    public function approveRequest(PurchaseRequest $request, User $approver): PurchaseRequest
    {
        return DB::transaction(function () use ($request, $approver): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $counter = $locked->counter;

            if ($counter === null || ! $this->canApproveCounterPurchasing($approver, $counter)) {
                throw new DomainException('Only authorized counter or business managers can approve purchase requests.');
            }

            if ($locked->status !== PurchaseRequestStatus::Submitted) {
                throw new DomainException('Only submitted purchase requests can be approved.');
            }

            $locked->update([
                'status' => PurchaseRequestStatus::Approved,
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            return $locked->fresh(['items.ingredient', 'supplier', 'counter', 'reviewer']) ?? $locked;
        });
    }

    public function rejectRequest(PurchaseRequest $request, User $reviewer, string $reason): PurchaseRequest
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($request, $reviewer, $trimmedReason): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $counter = $locked->counter;

            if ($counter === null || ! $this->canApproveCounterPurchasing($reviewer, $counter)) {
                throw new DomainException('Only authorized counter or business managers can reject purchase requests.');
            }

            if ($locked->status !== PurchaseRequestStatus::Submitted) {
                throw new DomainException('Only submitted purchase requests can be rejected.');
            }

            $locked->update([
                'status' => PurchaseRequestStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $trimmedReason,
            ]);

            return $locked->fresh(['items.ingredient', 'supplier', 'counter', 'reviewer']) ?? $locked;
        });
    }

    public function cancelRequest(PurchaseRequest $request): PurchaseRequest
    {
        return DB::transaction(function () use ($request): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [
                PurchaseRequestStatus::Draft,
                PurchaseRequestStatus::Submitted,
                PurchaseRequestStatus::Approved,
            ], true)) {
                throw new DomainException('This purchase request can no longer be cancelled.');
            }

            if ($locked->purchaseOrder()->exists()) {
                throw new DomainException('Cannot cancel a purchase request that already has a purchase order.');
            }

            $locked->update([
                'status' => PurchaseRequestStatus::Cancelled,
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    /**
     * Convert an approved purchase request into a formal purchase order (never alters stock).
     *
     * @param  array<int, int>  $unitCostOverridesByIngredientId
     * @param  array<string, mixed>  $meta
     */
    public function createOrderFromRequest(
        PurchaseRequest $request,
        Supplier $supplier,
        User $actor,
        array $unitCostOverridesByIngredientId = [],
        array $meta = [],
        bool $issueImmediately = true,
    ): PurchaseOrder {
        if (! $supplier->isActive()) {
            throw new DomainException('Cannot issue a purchase order to an inactive supplier.');
        }

        $po = DB::transaction(function () use ($request, $supplier, $actor, $unitCostOverridesByIngredientId, $meta, $issueImmediately): PurchaseOrder {
            $locked = PurchaseRequest::query()
                ->with(['items', 'counter'])
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PurchaseRequestStatus::Approved) {
                throw new DomainException('Only approved purchase requests can be converted into purchase orders.');
            }

            $counter = $locked->counter;
            if ($counter === null) {
                throw new DomainException('Purchase request counter no longer exists.');
            }

            if (! $this->canApproveCounterPurchasing($actor, $counter)) {
                throw new DomainException('Only authorized managers can create or issue purchase orders.');
            }

            if (! $supplier->matchesCounterOwnership($counter)) {
                throw new DomainException('Selected supplier does not belong to this counter\'s owner.');
            }

            $lines = [];
            foreach ($locked->items as $item) {
                $unitCost = $unitCostOverridesByIngredientId[$item->ingredient_id] ?? $item->estimated_unit_cost;
                $lines[] = [
                    'ingredient_id' => $item->ingredient_id,
                    'quantity_ordered' => (float) $item->quantity_requested,
                    'unit_cost' => $unitCost,
                    'notes' => $item->notes,
                ];
            }

            $order = $this->persistPurchaseOrder(
                counter: $counter,
                supplier: $supplier,
                lines: $lines,
                actor: $actor,
                meta: $meta,
                issueImmediately: $issueImmediately,
                purchaseRequest: $locked,
            );

            $locked->update([
                'status' => PurchaseRequestStatus::Converted,
                'supplier_id' => $supplier->id,
            ]);

            return $order;
        });

        if ($issueImmediately) {
            $this->notifications->notifyPurchaseOrderIssued($po);
        }

        return $po;
    }

    /**
     * Create a direct purchase order (without adding stock until GoodsReceipt is posted).
     *
     * @param  list<array{ingredient_id: int, quantity_ordered: float|int|string, unit_cost?: int|null, notes?: string|null}>  $lines
     * @param  array<string, mixed>  $meta
     */
    public function createOrder(
        Counter $counter,
        Supplier $supplier,
        array $lines,
        User $actor,
        array $meta = [],
        bool $issueImmediately = true,
    ): PurchaseOrder {
        if (! $supplier->isActive()) {
            throw new DomainException('Cannot create a purchase order for an inactive supplier.');
        }

        if (! $supplier->matchesCounterOwnership($counter)) {
            throw new DomainException('Selected supplier does not belong to this counter\'s owner.');
        }

        if (! $this->canApproveCounterPurchasing($actor, $counter)) {
            throw new DomainException('Only authorized managers can create purchase orders.');
        }

        $po = DB::transaction(fn (): PurchaseOrder => $this->persistPurchaseOrder(
            counter: $counter,
            supplier: $supplier,
            lines: $lines,
            actor: $actor,
            meta: $meta,
            issueImmediately: $issueImmediately,
            purchaseRequest: null,
        ));

        if ($issueImmediately) {
            $this->notifications->notifyPurchaseOrderIssued($po);
        }

        return $po;
    }

    public function issueOrder(PurchaseOrder $order, User $approver): PurchaseOrder
    {
        $issued = DB::transaction(function () use ($order, $approver): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $counter = $locked->counter;

            if ($counter === null || ! $this->canApproveCounterPurchasing($approver, $counter)) {
                throw new DomainException('Only authorized managers can issue purchase orders.');
            }

            if ($locked->status !== PurchaseOrderStatus::Draft) {
                throw new DomainException('Only draft purchase orders can be issued.');
            }

            if (! $locked->items()->exists()) {
                throw new DomainException('Cannot issue an empty purchase order.');
            }

            $locked->update([
                'status' => PurchaseOrderStatus::Issued,
                'approved_by' => $approver->id,
                'issued_at' => now(),
            ]);

            return $locked->fresh(['items.ingredient', 'supplier', 'counter']) ?? $locked;
        });

        $this->notifications->notifyPurchaseOrderIssued($issued);

        return $issued;
    }

    /**
     * Record supplier delivery dispatch / transit tracking (still does NOT add stock).
     */
    public function markInDelivery(PurchaseOrder $order, ?string $deliveryReference = null): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $deliveryReference): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PurchaseOrderStatus::Issued) {
                throw new DomainException('Only issued purchase orders can be marked as in delivery.');
            }

            $locked->update([
                'status' => PurchaseOrderStatus::InDelivery,
                'dispatched_at' => now(),
                'delivery_reference' => $this->nullableTrim($deliveryReference) ?? $locked->delivery_reference,
            ]);

            return $locked->fresh(['items.ingredient', 'supplier', 'counter']) ?? $locked;
        });
    }

    public function cancelOrder(PurchaseOrder $order, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $actor): PurchaseOrder {
            $locked = PurchaseOrder::query()->with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $counter = $locked->counter;

            if ($counter === null || ! $this->canApproveCounterPurchasing($actor, $counter)) {
                throw new DomainException('Only authorized managers can cancel purchase orders.');
            }

            if (! in_array($locked->status, [
                PurchaseOrderStatus::Draft,
                PurchaseOrderStatus::Issued,
                PurchaseOrderStatus::InDelivery,
            ], true)) {
                throw new DomainException('Purchase orders with received stock or cancelled status cannot be cancelled.');
            }

            if ($locked->items->contains(fn (PurchaseOrderItem $item): bool => (float) $item->quantity_received > 0)) {
                throw new DomainException('Cannot cancel a purchase order after physical goods have already been received.');
            }

            $locked->update([
                'status' => PurchaseOrderStatus::Cancelled,
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    /**
     * Record physical delivery via Goods Receipt and post stock increments atomically.
     * Supports partial and multiple deliveries against a single PurchaseOrder.
     *
     * @param  list<array{purchase_order_item_id: int, quantity_received: float|int|string, quantity_rejected?: float|int|string|null, unit_cost?: int|null, notes?: string|null}>  $lines
     */
    public function receiveGoods(
        PurchaseOrder $order,
        array $lines,
        User $receiver,
        ?string $deliveryNoteNumber = null,
        ?string $notes = null,
    ): GoodsReceipt {
        if ($lines === []) {
            throw new DomainException('A goods receipt must record at least one line item.');
        }

        $receipt = DB::transaction(function () use ($order, $lines, $receiver, $deliveryNoteNumber, $notes): GoodsReceipt {
            $lockedPo = PurchaseOrder::query()
                ->with(['counter', 'supplier'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedPo->status->canReceiveGoods()) {
                throw new DomainException('Goods can only be received on issued, in-delivery, or partially received purchase orders.');
            }

            $counter = $lockedPo->counter;
            if ($counter === null) {
                throw new DomainException('Purchase order counter no longer exists.');
            }

            $poItems = PurchaseOrderItem::query()
                ->where('purchase_order_id', $lockedPo->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $seenPoItemIds = [];
            $receiptLines = [];
            $totalReceivedValue = 0;

            foreach ($lines as $line) {
                $poItemId = (int) $line['purchase_order_item_id'];
                if (isset($seenPoItemIds[$poItemId])) {
                    throw new DomainException('Duplicate purchase order lines are not allowed in the same goods receipt.');
                }
                $seenPoItemIds[$poItemId] = true;

                /** @var PurchaseOrderItem|null $poItem */
                $poItem = $poItems->get($poItemId);
                if ($poItem === null) {
                    throw new DomainException('Selected purchase order line does not belong to this purchase order.');
                }

                $qtyReceived = round((float) $line['quantity_received'], 3);
                $qtyRejected = round((float) ($line['quantity_rejected'] ?? 0), 3);

                if ($qtyReceived <= 0 && $qtyRejected <= 0) {
                    throw new DomainException('Each receipt line must specify a positive received or rejected quantity.');
                }

                if ($qtyReceived < 0 || $qtyRejected < 0) {
                    throw new DomainException('Received and rejected quantities cannot be negative.');
                }

                $remaining = $poItem->remainingQuantity();
                if (round($qtyReceived - $remaining, 3) > 0) {
                    $poIngredient = $poItem->ingredient;
                    $ingredientName = $poIngredient !== null ? $poIngredient->name : "item #{$poItem->id}";
                    throw new DomainException("Received quantity ({$qtyReceived}) exceeds remaining ordered quantity ({$remaining}) for {$ingredientName}.");
                }

                $unitCostCents = isset($line['unit_cost']) ? (int) $line['unit_cost'] : $poItem->unit_cost;
                if ($unitCostCents < 0) {
                    throw new DomainException('Received unit cost cannot be negative.');
                }

                $lineTotal = (int) round($qtyReceived * $unitCostCents);
                $totalReceivedValue += $lineTotal;

                $receiptLines[] = [
                    'po_item' => $poItem,
                    'qty_received' => $qtyReceived,
                    'qty_rejected' => $qtyRejected,
                    'unit_cost' => $unitCostCents,
                    'line_total' => $lineTotal,
                    'notes' => $this->nullableTrim($line['notes'] ?? null),
                ];
            }

            $receipt = GoodsReceipt::create([
                'receipt_code' => $this->inventory->nextSequentialCode(GoodsReceipt::class, 'receipt_code', 'GRN', 4),
                'ownership_type' => $lockedPo->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $lockedPo->vendor_id,
                'counter_id' => $lockedPo->counter_id,
                'supplier_id' => $lockedPo->supplier_id,
                'purchase_order_id' => $lockedPo->id,
                'delivery_note_number' => $this->nullableTrim($deliveryNoteNumber),
                'received_by' => $receiver->id,
                'received_at' => now(),
                'total_received_value' => $totalReceivedValue,
                'notes' => $this->nullableTrim($notes),
            ]);

            foreach ($receiptLines as $entry) {
                /** @var PurchaseOrderItem $poItem */
                $poItem = $entry['po_item'];
                $ingredient = Ingredient::findOrFail($poItem->ingredient_id);
                $qtyReceived = $entry['qty_received'];

                GoodsReceiptItem::create([
                    'goods_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $poItem->id,
                    'ingredient_id' => $ingredient->id,
                    'quantity_received' => number_format($qtyReceived, 3, '.', ''),
                    'quantity_rejected' => number_format($entry['qty_rejected'], 3, '.', ''),
                    'unit_cost' => $entry['unit_cost'],
                    'line_total' => $entry['line_total'],
                    'notes' => $entry['notes'],
                ]);

                if ($qtyReceived > 0) {
                    $newReceivedTotal = round((float) $poItem->quantity_received + $qtyReceived, 3);
                    $poItem->update([
                        'quantity_received' => number_format($newReceivedTotal, 3, '.', ''),
                    ]);

                    $this->inventory->receiveStock(
                        counter: $counter,
                        ingredient: $ingredient,
                        quantity: $qtyReceived,
                        unitCostCents: $entry['unit_cost'],
                        actor: $receiver,
                        reason: "Goods receipt {$receipt->receipt_code} (PO {$lockedPo->po_number})",
                        reference: $receipt->delivery_note_number ?? $receipt->receipt_code,
                        notes: $entry['notes'],
                        goodsReceiptId: $receipt->id,
                    );
                }
            }

            $allReceived = PurchaseOrderItem::query()
                ->where('purchase_order_id', $lockedPo->id)
                ->get()
                ->every(fn (PurchaseOrderItem $item): bool => $item->remainingQuantity() <= 0);

            $lockedPo->update([
                'status' => $allReceived ? PurchaseOrderStatus::Received : PurchaseOrderStatus::PartiallyReceived,
                'received_at' => $allReceived ? now() : $lockedPo->received_at,
            ]);

            return $receipt->fresh(['items.ingredient', 'purchaseOrder', 'supplier', 'counter', 'receiver']) ?? $receipt;
        });

        $this->notifications->notifyGoodsReceiptPosted($receipt);

        return $receipt;
    }

    /**
     * Record a supplier invoice for received or ordered purchasing obligations.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordInvoice(
        Counter $counter,
        Supplier $supplier,
        array $data,
        User $actor,
        ?PurchaseOrder $po = null,
        ?GoodsReceipt $receipt = null,
    ): SupplierInvoice {
        if (! $supplier->matchesCounterOwnership($counter)) {
            throw new DomainException('Selected supplier does not belong to this counter\'s owner.');
        }

        if ($po !== null && ($po->counter_id !== $counter->id || $po->supplier_id !== $supplier->id)) {
            throw new DomainException('Purchase order does not match this invoice\'s counter and supplier.');
        }

        if ($receipt !== null && ($receipt->counter_id !== $counter->id || $receipt->supplier_id !== $supplier->id)) {
            throw new DomainException('Goods receipt does not match this invoice\'s counter and supplier.');
        }

        $invoiceNumber = trim((string) ($data['invoice_number'] ?? ''));
        if ($invoiceNumber === '') {
            throw new DomainException('Supplier invoice number is required.');
        }

        $subtotal = (int) ($data['subtotal_amount'] ?? 0);
        $tax = (int) ($data['tax_amount'] ?? 0);
        $total = array_key_exists('total_amount', $data) && $data['total_amount'] !== null
            ? (int) $data['total_amount']
            : ($subtotal + $tax);

        if ($subtotal < 0 || $tax < 0 || $total <= 0) {
            throw new DomainException('Invoice total must be greater than zero and amounts cannot be negative.');
        }

        $invoiceDate = ! empty($data['invoice_date'])
            ? CarbonImmutable::parse((string) $data['invoice_date'])
            : CarbonImmutable::today();

        $dueDate = ! empty($data['due_date'])
            ? CarbonImmutable::parse((string) $data['due_date'])
            : $invoiceDate->addDays(max(0, $supplier->payment_terms_days));

        return DB::transaction(function () use ($counter, $supplier, $po, $receipt, $invoiceNumber, $invoiceDate, $dueDate, $subtotal, $tax, $total, $data, $actor): SupplierInvoice {
            $duplicate = SupplierInvoice::query()
                ->where('supplier_id', $supplier->id)
                ->where('invoice_number', $invoiceNumber)
                ->exists();

            if ($duplicate) {
                throw new DomainException("Invoice number '{$invoiceNumber}' has already been recorded for {$supplier->name}.");
            }

            return SupplierInvoice::create([
                'internal_code' => $this->inventory->nextSequentialCode(SupplierInvoice::class, 'internal_code', 'INV', 4),
                'invoice_number' => $invoiceNumber,
                'ownership_type' => $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
                'counter_id' => $counter->id,
                'supplier_id' => $supplier->id,
                'purchase_order_id' => $po !== null
                    ? $po->id
                    : ($receipt !== null ? $receipt->purchase_order_id : null),
                'goods_receipt_id' => $receipt !== null ? $receipt->id : null,
                'status' => SupplierInvoiceStatus::Pending,
                'invoice_date' => $invoiceDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'subtotal_amount' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'amount_paid' => 0,
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'recorded_by' => $actor->id,
            ]);
        });
    }

    /**
     * Record a payment against a supplier invoice atomically while preventing overpayment.
     */
    public function recordPayment(
        SupplierInvoice $invoice,
        int $amountCents,
        SupplierPaymentMethod $method,
        User $actor,
        ?string $referenceNo = null,
        ?string $notes = null,
    ): SupplierPayment {
        if ($amountCents <= 0) {
            throw new DomainException('Supplier payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($invoice, $amountCents, $method, $actor, $referenceNo, $notes): SupplierPayment {
            $locked = SupplierInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [SupplierInvoiceStatus::Void, SupplierInvoiceStatus::Paid], true)) {
                throw new DomainException('Payments cannot be recorded on paid or void invoices.');
            }

            $remaining = $locked->remainingBalanceCents();
            if ($amountCents > $remaining) {
                throw new DomainException("Payment exceeds remaining unpaid balance ({$remaining} cents).");
            }

            $payment = SupplierPayment::create([
                'payment_code' => $this->inventory->nextSequentialCode(SupplierPayment::class, 'payment_code', 'SPAY', 4),
                'ownership_type' => $locked->ownership_type ?? CounterOwnershipType::UniversityOwned,
                'vendor_id' => $locked->vendor_id,
                'supplier_id' => $locked->supplier_id,
                'supplier_invoice_id' => $locked->id,
                'counter_id' => $locked->counter_id,
                'amount' => $amountCents,
                'payment_method' => $method,
                'reference_no' => $this->nullableTrim($referenceNo),
                'paid_at' => now(),
                'notes' => $this->nullableTrim($notes),
                'recorded_by' => $actor->id,
            ]);

            $newAmountPaid = $locked->amount_paid + $amountCents;
            $locked->update([
                'amount_paid' => $newAmountPaid,
                'status' => $newAmountPaid >= $locked->total_amount
                    ? SupplierInvoiceStatus::Paid
                    : SupplierInvoiceStatus::PartiallyPaid,
            ]);

            $this->ledger->recordSupplierPayment($payment, $actor);

            return $payment->fresh(['invoice', 'supplier', 'counter']) ?? $payment;
        });
    }

    /**
     * @param  list<array{ingredient_id: int, quantity_ordered: float|int|string, unit_cost?: int|null, notes?: string|null}>  $lines
     * @param  array<string, mixed>  $meta
     */
    private function persistPurchaseOrder(
        Counter $counter,
        Supplier $supplier,
        array $lines,
        User $actor,
        array $meta,
        bool $issueImmediately,
        ?PurchaseRequest $purchaseRequest,
    ): PurchaseOrder {
        if ($lines === []) {
            throw new DomainException('A purchase order must contain at least one ingredient line.');
        }

        $seenIds = [];
        $resolvedLines = [];
        $subtotal = 0;

        foreach ($lines as $line) {
            $ingredientId = (int) $line['ingredient_id'];
            if (isset($seenIds[$ingredientId])) {
                throw new DomainException('Duplicate ingredients are not allowed on the same purchase order.');
            }
            $seenIds[$ingredientId] = true;

            $ingredient = Ingredient::findOrFail($ingredientId);
            if (! $ingredient->matchesCounterOwnership($counter)) {
                throw new DomainException("Ingredient '{$ingredient->name}' does not belong to this counter's owner.");
            }

            $qty = round((float) $line['quantity_ordered'], 3);
            if ($qty <= 0) {
                throw new DomainException('Ordered quantity must be greater than zero.');
            }

            $unitCost = isset($line['unit_cost'])
                ? (int) $line['unit_cost']
                : (int) round((float) $ingredient->standard_unit_cost);
            if ($unitCost < 0) {
                throw new DomainException('Purchase order unit cost cannot be negative.');
            }

            $lineTotal = (int) round($qty * $unitCost);
            $subtotal += $lineTotal;

            $resolvedLines[] = [
                'ingredient_id' => $ingredientId,
                'quantity_ordered' => number_format($qty, 3, '.', ''),
                'unit_cost' => $unitCost,
                'line_total' => $lineTotal,
                'notes' => $this->nullableTrim($line['notes'] ?? null),
            ];
        }

        $taxAmount = max(0, (int) ($meta['tax_amount'] ?? 0));
        $totalAmount = $subtotal + $taxAmount;

        $po = PurchaseOrder::create([
            'po_number' => $this->inventory->nextSequentialCode(PurchaseOrder::class, 'po_number', 'PO', 4),
            'ownership_type' => $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
            'vendor_id' => $counter->isVendorOperated() ? $counter->vendor_id : null,
            'counter_id' => $counter->id,
            'supplier_id' => $supplier->id,
            'purchase_request_id' => $purchaseRequest !== null ? $purchaseRequest->id : null,
            'status' => $issueImmediately ? PurchaseOrderStatus::Issued : PurchaseOrderStatus::Draft,
            'expected_delivery_date' => $meta['expected_delivery_date'] ?? null,
            'delivery_reference' => $this->nullableTrim($meta['delivery_reference'] ?? null),
            'subtotal_amount' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'notes' => $this->nullableTrim($meta['notes'] ?? null),
            'created_by' => $actor->id,
            'approved_by' => $issueImmediately ? $actor->id : null,
            'issued_at' => $issueImmediately ? now() : null,
        ]);

        foreach ($resolvedLines as $resolved) {
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                ...$resolved,
            ]);
        }

        return $po->fresh(['items.ingredient', 'supplier', 'counter', 'purchaseRequest']) ?? $po;
    }

    private function canApproveCounterPurchasing(User $user, Counter $counter): bool
    {
        if ($user->isCounterAdmin($counter)) {
            return true;
        }

        $vendor = $counter->vendor;

        return $counter->isVendorOperated()
            && $vendor !== null
            && $user->isVendorManager($vendor)
            && $user->hasCounterAccess($counter);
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
