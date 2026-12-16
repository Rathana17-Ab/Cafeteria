<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSupplierInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        return $counter instanceof Counter
            && $user !== null
            && $user->can('create', [SupplierInvoice::class, $counter]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],
            'goods_receipt_id' => ['nullable', 'integer', 'exists:goods_receipts,id'],
            'invoice_number' => ['required', 'string', 'max:80'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'subtotal_amount' => ['required', 'integer', 'min:0'],
            'tax_amount' => ['nullable', 'integer', 'min:0'],
            'total_amount' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = $this->route('counter');
            if (! $counter instanceof Counter) {
                return;
            }

            $supplier = $this->filled('supplier_id') ? Supplier::find($this->integer('supplier_id')) : null;
            if ($supplier instanceof Supplier) {
                if (! $supplier->matchesCounterOwnership($counter)) {
                    $validator->errors()->add('supplier_id', 'Selected supplier does not belong to this counter\'s owner.');
                }

                $invNumber = trim($this->string('invoice_number')->value());
                if ($invNumber !== '' && SupplierInvoice::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('invoice_number', $invNumber)
                    ->exists()) {
                    $validator->errors()->add('invoice_number', 'This invoice number is already recorded for the selected supplier.');
                }
            }

            if ($this->filled('purchase_order_id')) {
                $po = PurchaseOrder::find($this->integer('purchase_order_id'));
                if ($po instanceof PurchaseOrder && ($po->counter_id !== $counter->id || ($supplier instanceof Supplier && $po->supplier_id !== $supplier->id))) {
                    $validator->errors()->add('purchase_order_id', 'Selected purchase order does not match this counter and supplier.');
                }
            }

            if ($this->filled('goods_receipt_id')) {
                $grn = GoodsReceipt::find($this->integer('goods_receipt_id'));
                if ($grn instanceof GoodsReceipt && ($grn->counter_id !== $counter->id || ($supplier instanceof Supplier && $grn->supplier_id !== $supplier->id))) {
                    $validator->errors()->add('goods_receipt_id', 'Selected goods receipt does not match this counter and supplier.');
                }
            }

            $subtotal = $this->integer('subtotal_amount');
            $tax = $this->integer('tax_amount');
            $total = $this->filled('total_amount') ? $this->integer('total_amount') : ($subtotal + $tax);
            if ($total <= 0) {
                $validator->errors()->add('total_amount', 'Invoice total must be greater than zero.');
            }
        });
    }
}
