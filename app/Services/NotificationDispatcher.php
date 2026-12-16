<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Counter;
use App\Models\GoodsReceipt;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notifications\AdminActivityNotification;
use App\Notifications\AnnouncementPublishedNotification;
use App\Notifications\BitePointsEarnedNotification;
use App\Notifications\CounterNewOrderNotification;
use App\Notifications\CounterOrderCancelledNotification;
use App\Notifications\CounterPaymentReceivedNotification;
use App\Notifications\GoodsReceiptPostedNotification;
use App\Notifications\IngredientLowStockNotification;
use App\Notifications\MenuItemStockAlertNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderReadyNotification;
use App\Notifications\OrderStatusNotification;
use App\Notifications\PaymentStatusNotification;
use App\Notifications\PurchaseOrderIssuedNotification;
use App\Notifications\PurchaseRequestSubmittedNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Role-aware notification fan-out with short-window deduplication so retries
 * or double submissions never flood users with duplicate alerts.
 */
class NotificationDispatcher
{
    public function notifyOrderPlaced(Order $order): void
    {
        $order->loadMissing('user', 'counter.users');

        if ($order->user) {
            $this->sendOnce($order->user, new OrderPlacedNotification($order), "order-placed:{$order->id}");
        }

        // Notify assigned stall owners / counter staff
        foreach ($this->counterStaffFor($order) as $staff) {
            if ($staff->id !== $order->user_id) {
                $this->sendOnce($staff, new CounterNewOrderNotification($order), "counter-new-order:{$order->id}");
            }
        }

        // Notify administrators
        foreach ($this->admins() as $admin) {
            if ($admin->id !== $order->user_id) {
                $this->sendOnce(
                    $admin,
                    new AdminActivityNotification(
                        title: 'New Order Placed',
                        message: "Order {$order->reference_no} ({$order->formatted_total}) placed at ".($order->counter?->name ?? 'Main Counter').'.',
                        url: route('admin.orders.show', $order),
                        category: 'order',
                    ),
                    "admin-new-order:{$order->id}",
                );
            }
        }
    }

    public function notifyOrderTransition(Order $order, OrderStatus $target, bool $byCustomer = false): void
    {
        $order->loadMissing('user', 'counter.users');

        if ($order->user) {
            if ($target === OrderStatus::Ready) {
                $this->sendOnce(
                    $order->user,
                    new OrderReadyNotification($order, $order->counter?->name),
                    "order-ready:{$order->id}",
                );
            } elseif (in_array($target, [OrderStatus::Preparing, OrderStatus::Completed, OrderStatus::Cancelled], true)) {
                $this->sendOnce(
                    $order->user,
                    new OrderStatusNotification($order, $target),
                    "order-status:{$order->id}:{$target->value}",
                );

                if ($target === OrderStatus::Completed && (int) ($order->points_earned ?? 0) > 0) {
                    $this->sendOnce(
                        $order->user,
                        new BitePointsEarnedNotification($order, (int) $order->points_earned),
                        "points-earned:{$order->id}",
                    );
                }
            }
        }

        if ($target === OrderStatus::Cancelled) {
            foreach ($this->counterStaffFor($order) as $staff) {
                if ($byCustomer || $staff->id !== auth()->id()) {
                    $this->sendOnce(
                        $staff,
                        new CounterOrderCancelledNotification($order),
                        "counter-cancel:{$order->id}",
                    );
                }
            }

            foreach ($this->admins() as $admin) {
                if ($admin->id !== auth()->id()) {
                    $this->sendOnce(
                        $admin,
                        new AdminActivityNotification(
                            title: 'Order Cancelled',
                            message: "Order {$order->reference_no} ({$order->formatted_total}) was cancelled.",
                            url: route('admin.orders.show', $order),
                            category: 'order',
                        ),
                        "admin-cancel:{$order->id}",
                    );
                }
            }
        }
    }

    public function notifyPaymentSettled(Order $order, string $methodLabel): void
    {
        $order->loadMissing('user', 'counter.users');

        if ($order->user) {
            $this->sendOnce(
                $order->user,
                new PaymentStatusNotification($order, 'confirmed', $methodLabel),
                "payment-confirmed:{$order->id}",
            );
        }

        foreach ($this->counterStaffFor($order) as $staff) {
            $this->sendOnce(
                $staff,
                new CounterPaymentReceivedNotification($order, $methodLabel),
                "counter-payment:{$order->id}",
            );
        }

        foreach ($this->admins() as $admin) {
            if ($admin->id !== $order->user_id) {
                $this->sendOnce(
                    $admin,
                    new AdminActivityNotification(
                        title: 'Payment Settled',
                        message: "{$order->formatted_total} settled via {$methodLabel} for {$order->reference_no}.",
                        url: route('admin.orders.show', $order),
                        category: 'payment',
                    ),
                    "admin-payment:{$order->id}",
                );
            }
        }
    }

    public function notifyPaymentExpired(Order $order): void
    {
        $order->loadMissing('user');

        if ($order->user) {
            $this->sendOnce(
                $order->user,
                new PaymentStatusNotification($order, 'expired', 'Bakong KHQR'),
                "payment-expired:{$order->id}",
            );
        }
    }

    public function notifyStockAlert(MenuItem $menuItem, string $state = 'out_of_stock'): void
    {
        $menuItem->loadMissing('counter.users');

        $recipients = $menuItem->counter ? $menuItem->counter->users : collect();

        foreach ($recipients as $staff) {
            $this->sendOnce(
                $staff,
                new MenuItemStockAlertNotification($menuItem, $state),
                "stock:{$menuItem->id}:{$state}",
            );
        }
    }

    public function notifyIngredientLowStock(InventoryItem $inventoryItem): void
    {
        $inventoryItem->loadMissing('counter.users', 'counter.vendor.owners', 'ingredient');

        $counter = $inventoryItem->counter;
        if ($counter === null) {
            return;
        }

        $recipients = $counter->users;
        if ($counter->isVendorOperated() && $counter->vendor !== null) {
            $recipients = $recipients->merge($counter->vendor->owners)->unique('id');
        }

        foreach ($recipients as $staff) {
            $this->sendOnce(
                $staff,
                new IngredientLowStockNotification($inventoryItem),
                "ingredient-low:{$inventoryItem->id}",
            );
        }
    }

    public function notifyPurchaseRequestSubmitted(PurchaseRequest $purchaseRequest): void
    {
        $purchaseRequest->loadMissing('counter.admins', 'counter.vendor.owners');
        $counter = $purchaseRequest->counter;
        if ($counter === null) {
            return;
        }

        foreach ($this->counterApproversFor($counter) as $approver) {
            if ($approver->id !== $purchaseRequest->requested_by) {
                $this->sendOnce(
                    $approver,
                    new PurchaseRequestSubmittedNotification($purchaseRequest),
                    "pr-submitted:{$purchaseRequest->id}",
                );
            }
        }
    }

    public function notifyPurchaseOrderIssued(PurchaseOrder $purchaseOrder): void
    {
        $purchaseOrder->loadMissing('counter.users', 'counter.vendor.owners', 'supplier');
        $counter = $purchaseOrder->counter;
        if ($counter === null) {
            return;
        }

        $recipients = $counter->users->merge($this->counterApproversFor($counter))->unique('id');
        foreach ($recipients as $recipient) {
            $this->sendOnce(
                $recipient,
                new PurchaseOrderIssuedNotification($purchaseOrder),
                "po-issued:{$purchaseOrder->id}",
            );
        }
    }

    public function notifyGoodsReceiptPosted(GoodsReceipt $goodsReceipt): void
    {
        $goodsReceipt->loadMissing('counter.users', 'counter.vendor.owners', 'supplier');
        $counter = $goodsReceipt->counter;
        if ($counter === null) {
            return;
        }

        $recipients = $counter->users->merge($this->counterApproversFor($counter))->unique('id');
        foreach ($recipients as $recipient) {
            if ($recipient->id !== $goodsReceipt->received_by) {
                $this->sendOnce(
                    $recipient,
                    new GoodsReceiptPostedNotification($goodsReceipt),
                    "grn-posted:{$goodsReceipt->id}",
                );
            }
        }
    }

    public function notifyAnnouncement(Announcement $announcement): int
    {
        $recipients = match ($announcement->audience) {
            Announcement::AUDIENCE_CUSTOMERS => User::query()
                ->where('is_admin', false)
                ->whereDoesntHave('counters')
                ->whereDoesntHave('activeVendors')
                ->get(),
            Announcement::AUDIENCE_STALL_OWNERS => User::query()
                ->where(function ($query): void {
                    $query->whereHas('counters')
                        ->orWhereHas('activeVendors');
                })
                ->get(),
            Announcement::AUDIENCE_ADMINS => $this->admins(),
            default => User::query()->get(),
        };

        $sent = 0;
        foreach ($recipients as $user) {
            if ($this->sendOnce(
                $user,
                new AnnouncementPublishedNotification($announcement),
                "announcement:{$announcement->id}",
            )) {
                $sent++;
            }
        }

        return $sent;
    }

    public function notifyAdminsNewRegistration(User $customer): void
    {
        foreach ($this->admins() as $admin) {
            $this->sendOnce(
                $admin,
                new AdminActivityNotification(
                    title: 'New Customer Registered',
                    message: "{$customer->name} ({$customer->email}) joined Campus Dining.",
                    url: route('admin.users.show', $customer),
                    category: 'system',
                ),
                "admin-new-user:{$customer->id}",
            );
        }
    }

    public function notifyAdminsNewCounter(Counter $counter): void
    {
        foreach ($this->admins() as $admin) {
            if ($admin->id !== auth()->id()) {
                $this->sendOnce(
                    $admin,
                    new AdminActivityNotification(
                        title: 'New Stall Created',
                        message: "Stall '{$counter->name}' was registered in Campus Dining.",
                        url: route('admin.counters.show', $counter),
                        category: 'system',
                    ),
                    "admin-new-counter:{$counter->id}",
                );
            }
        }
    }

    private function sendOnce(User $recipient, Notification $notification, string $dedupKey): bool
    {
        $cacheKey = "notif:{$recipient->id}:{$dedupKey}";

        if (! Cache::add($cacheKey, true, now()->addSeconds(15))) {
            return false;
        }

        $recipient->notify($notification);

        return true;
    }

    /** @return Collection<int, User> */
    private function counterStaffFor(Order $order): Collection
    {
        if (! $order->counter) {
            return collect();
        }

        return $order->counter->users;
    }

    /** @return Collection<int, User> */
    private function counterApproversFor(Counter $counter): Collection
    {
        if ($counter->isVendorOperated() && $counter->vendor !== null) {
            return $counter->vendor->owners->merge($counter->admins)->unique('id');
        }

        $uniManagers = User::query()->where('university_role', \App\Enums\UniversityRole::UniversityManager->value)->get();

        return $counter->admins->merge($uniManagers)->merge($this->admins())->unique('id');
    }

    /** @return Collection<int, User> */
    private function admins(): Collection
    {
        return User::query()->where('is_admin', true)->get();
    }
}
