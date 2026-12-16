<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReceiveGoodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $purchaseOrder = $this->route('purchaseOrder');
        $user = $this->user();

        return $counter instanceof Counter
            && $purchaseOrder instanceof PurchaseOrder
            && $purchaseOrder->counter_id === $counter->id
            && $user !== null
            && $user->can('receiveGoods', $purchaseOrder);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_note_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.purchase_order_item_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity_received' => ['required', 'numeric', 'min:0'],
            'lines.*.quantity_rejected' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit_cost' => ['nullable', 'integer', 'min:0'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $purchaseOrder = $this->route('purchaseOrder');
            $rows = $this->input('lines');

            if (! $purchaseOrder instanceof PurchaseOrder || ! is_array($rows)) {
                return;
            }

            $poItems = $purchaseOrder->items()->get()->keyBy('id');

            foreach ($rows as $index => $row) {
                if (! is_array($row) || ! isset($row['purchase_order_item_id']) || ! is_numeric($row['purchase_order_item_id'])) {
                    continue;
                }

                /** @var PurchaseOrderItem|null $poItem */
                $poItem = $poItems->get((int) $row['purchase_order_item_id']);
                if ($poItem === null) {
                    $validator->errors()->add(
                        "lines.{$index}.purchase_order_item_id",
                        'Line item does not belong to this purchase order.',
                    );

                    continue;
                }

                $qtyReceived = round((float) ($row['quantity_received'] ?? 0), 3);
                $qtyRejected = round((float) ($row['quantity_rejected'] ?? 0), 3);

                if ($qtyReceived <= 0 && $qtyRejected <= 0) {
                    $validator->errors()->add(
                        "lines.{$index}.quantity_received",
                        'Specify a positive received or rejected quantity.',
                    );

                    continue;
                }

                $remaining = $poItem->remainingQuantity();
                if (round($qtyReceived - $remaining, 3) > 0) {
                    $validator->errors()->add(
                        "lines.{$index}.quantity_received",
                        "Received quantity exceeds remaining ordered quantity ({$remaining}).",
                    );
                }
            }
        });
    }
}
