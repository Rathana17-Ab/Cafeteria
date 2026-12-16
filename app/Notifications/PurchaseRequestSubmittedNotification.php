<?php

namespace App\Notifications;

use App\Models\PurchaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PurchaseRequestSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly PurchaseRequest $purchaseRequest,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $counter = $this->purchaseRequest->counter;
        $counterName = $counter !== null ? $counter->name : 'Counter';

        return [
            'type' => 'purchase_request_submitted',
            'title' => 'Purchase Request Submitted',
            'message' => "{$this->purchaseRequest->request_code} for {$counterName} ({$this->purchaseRequest->formatted_estimated_total}) awaits manager review.",
            'purchase_request_id' => $this->purchaseRequest->id,
            'counter_id' => $this->purchaseRequest->counter_id,
            'url' => $counter !== null ? route('counter.purchasing.index', $counter) : route('menu.index'),
        ];
    }
}
