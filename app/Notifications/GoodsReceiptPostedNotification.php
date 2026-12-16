<?php

namespace App\Notifications;

use App\Models\GoodsReceipt;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GoodsReceiptPostedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly GoodsReceipt $goodsReceipt,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $counter = $this->goodsReceipt->counter;
        $supplier = $this->goodsReceipt->supplier;
        $counterName = $counter !== null ? $counter->name : 'Counter';
        $supplierName = $supplier !== null ? $supplier->name : 'Supplier';

        return [
            'type' => 'goods_receipt_posted',
            'title' => 'Goods Receipt Posted',
            'message' => "{$this->goodsReceipt->receipt_code} received from {$supplierName} at {$counterName} ({$this->goodsReceipt->formatted_total_value}).",
            'goods_receipt_id' => $this->goodsReceipt->id,
            'counter_id' => $this->goodsReceipt->counter_id,
            'url' => $counter !== null ? route('counter.purchasing.orders.show', [$counter, $this->goodsReceipt->purchase_order_id]) : route('menu.index'),
        ];
    }
}
