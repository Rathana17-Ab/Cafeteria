<?php

namespace App\Notifications;

use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PurchaseOrderIssuedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly PurchaseOrder $purchaseOrder,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $counter = $this->purchaseOrder->counter;
        $supplier = $this->purchaseOrder->supplier;
        $counterName = $counter !== null ? $counter->name : 'Counter';
        $supplierName = $supplier !== null ? $supplier->name : 'Supplier';

        return [
            'type' => 'purchase_order_issued',
            'title' => 'Purchase Order Issued',
            'message' => "{$this->purchaseOrder->po_number} issued to {$supplierName} for {$counterName} ({$this->purchaseOrder->formatted_total}).",
            'purchase_order_id' => $this->purchaseOrder->id,
            'counter_id' => $this->purchaseOrder->counter_id,
            'url' => $counter !== null ? route('counter.purchasing.orders.show', [$counter, $this->purchaseOrder]) : route('menu.index'),
        ];
    }
}
