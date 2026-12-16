<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\InventoryState;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'counter_id',
        'ownership_type',
        'vendor_id',
        'business_agreement_id',
        'inventory_state',
        'inventory_deducted_at',
        'total_amount',
        'status',
        'notes',
        'pickup_slot',
        'service_mode',
        'payment_method',
        'promo_code',
        'discount_amount',
        'points_redeemed',
        'points_earned',
        'payment_status',
        'payment_id',
        'paid_at',
    ];

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_AWAITING = 'awaiting_payment';

    public const PAYMENT_CASH_DUE = 'cash_due';

    public const PAYMENT_EXPIRED = 'expired';

    public const PAYMENT_VOID = 'void';

    /**
     * Hide tickets the kitchen must not start yet: a KHQR bill nobody has paid,
     * or one that lapsed. Cash-due tickets stay visible so the counter can cook
     * and collect at handover.
     */
    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeKitchenVisible(Builder $query): Builder
    {
        return $query->whereNotIn('payment_status', [self::PAYMENT_AWAITING, self::PAYMENT_EXPIRED]);
    }

    public function isAwaitingPayment(): bool
    {
        return $this->payment_status === self::PAYMENT_AWAITING;
    }

    public function isCashDue(): bool
    {
        return $this->payment_status === self::PAYMENT_CASH_DUE;
    }

    public function isPaid(): bool
    {
        return ($this->payment_status ?? self::PAYMENT_PAID) === self::PAYMENT_PAID;
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status ?? self::PAYMENT_PAID) {
            self::PAYMENT_AWAITING => 'Awaiting KHQR payment',
            self::PAYMENT_CASH_DUE => 'Cash due at counter',
            self::PAYMENT_EXPIRED => 'Payment expired',
            self::PAYMENT_VOID => 'Voided',
            default => 'Paid',
        };
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * Supported service modes matching the student Order Details selector.
     *
     * @return array<string, string>
     */
    public static function serviceModeOptions(): array
    {
        return [
            'pickup' => 'Express Pickup',
            'dine_in' => 'Dine In',
            'take_away' => 'Take Away',
        ];
    }

    /**
     * Supported demo & live payment methods for campus checkout.
     *
     * @return array<string, string>
     */
    public static function paymentMethodOptions(): array
    {
        return [
            'campus_wallet' => 'Campus Wallet',
            'khqr_demo' => 'Bakong KHQR',
            'counter_cash' => 'Cash at Counter',
        ];
    }

    public function serviceModeLabel(): string
    {
        return self::serviceModeOptions()[$this->service_mode ?? 'pickup'] ?? 'Express Pickup';
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method ?? 'campus_wallet') {
            'khqr_demo', 'khqr' => 'Bakong KHQR',
            'counter_cash', 'cash' => 'Cash at Counter',
            'campus_wallet', 'wallet' => 'Campus Wallet',
            default => self::paymentMethodOptions()[$this->payment_method ?? 'campus_wallet'] ?? 'Campus Wallet',
        };
    }

    /**
     * Resolve canonical and legacy stored payment_method values for reporting filters.
     *
     * @return list<string>
     */
    public static function paymentMethodFilterValues(string $method): array
    {
        return match ($method) {
            'campus_wallet', 'wallet' => ['campus_wallet', 'wallet'],
            'khqr_demo', 'khqr' => ['khqr_demo', 'khqr'],
            'counter_cash', 'cash' => ['counter_cash', 'cash'],
            default => [$method],
        };
    }

    /**
     * Resolve canonical and legacy stored service_mode values for reporting filters.
     *
     * @return list<string>
     */
    public static function serviceModeFilterValues(string $mode): array
    {
        return match ($mode) {
            'take_away', 'takeaway' => ['take_away', 'takeaway'],
            default => [$mode],
        };
    }

    /**
     * Supported campus break / pickup windows shown on student checkout.
     *
     * @return array<string, string>
     */
    public static function pickupSlotOptions(): array
    {
        return [
            'asap' => 'ASAP (Ready as prepared)',
            '09:30' => '09:30 AM Morning Break',
            '12:00' => '12:00 PM Lunch Break',
            '14:30' => '02:30 PM Afternoon Break',
            '17:00' => '05:00 PM Evening',
        ];
    }

    /**
     * Short display badge for the selected pickup window.
     */
    public function pickupSlotLabel(): string
    {
        return match ($this->pickup_slot) {
            '09:30' => '09:30 AM Break',
            '12:00' => '12:00 PM Lunch',
            '14:30' => '02:30 PM Break',
            '17:00' => '05:00 PM Evening',
            default => 'ASAP',
        };
    }

    /**
     * Short, TV-scannable pickup code (e.g. A-042 for Asian Kitchen) paired with the
     * full internal reference_no so students can spot their order from across the hall.
     */
    public function pickupCode(): string
    {
        $counterName = trim((string) ($this->counter->name ?? 'Main'));
        $prefix = strtoupper(preg_replace('/[^A-Za-z]/', '', $counterName)[0] ?? 'M');
        $num = str_pad((string) ($this->id % 1000), 3, '0', STR_PAD_LEFT);

        return "{$prefix}-{$num}";
    }

    /**
     * Measure active in-flight queue depth and estimated prep wait per counter.
     *
     * @param  array<int, int>  $counterIds
     * @return \Illuminate\Support\Collection<int, array{orders_ahead: int, est_wait_mins: int}>
     */
    public static function liveQueueMetricsForCounters(array $counterIds): \Illuminate\Support\Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $counterIds))));

        $counts = empty($ids)
            ? collect()
            : static::query()
                ->whereIn('counter_id', $ids)
                ->kitchenVisible()
                ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Preparing->value])
                ->selectRaw('counter_id, COUNT(*) as active_count')
                ->groupBy('counter_id')
                ->pluck('active_count', 'counter_id');

        return collect($ids)->mapWithKeys(function (int $cid) use ($counts): array {
            $ahead = (int) ($counts->get($cid, 0));

            return [
                $cid => [
                    'orders_ahead' => $ahead,
                    'est_wait_mins' => max(4, ($ahead + 1) * 3),
                ],
            ];
        });
    }

    protected $casts = [
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'points_redeemed' => 'integer',
        'points_earned' => 'integer',
        'status' => OrderStatus::class,
        'ownership_type' => CounterOwnershipType::class,
        'inventory_state' => InventoryState::class,
        'inventory_deducted_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * Give every order a reference a student can quote at the counter, and
     * freeze the counter's ownership/vendor/agreement snapshot at placement time.
     *
     * Generated here rather than in a controller so no code path can create an
     * order without one.
     */
    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            $order->reference_no ??= self::generateReference();

            if ($order->counter_id !== null) {
                $counter = $order->relationLoaded('counter')
                    ? $order->counter
                    : Counter::find($order->counter_id);

                if ($counter) {
                    $order->ownership_type ??= $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;

                    if ($order->ownership_type === CounterOwnershipType::VendorOperated) {
                        $order->vendor_id ??= $counter->vendor_id;

                        if ($order->business_agreement_id === null) {
                            $agreement = $counter->effectiveAgreementForDate();

                            if ($agreement !== null) {
                                $order->businessAgreement()->associate($agreement);
                            }
                        }
                    } else {
                        $order->vendor_id = null;
                        $order->business_agreement_id = null;
                    }
                }
            }

            $order->ownership_type ??= CounterOwnershipType::UniversityOwned;
            $order->inventory_state ??= InventoryState::None;
        });

        static::updating(function (self $order): void {
            if (
                $order->getOriginal('ownership_type') !== null
                && $order->isDirty(['ownership_type', 'vendor_id', 'business_agreement_id'])
            ) {
                throw new LogicException('Historical order ownership snapshots are immutable.');
            }
        });
    }

    use FormatsMoney;

    /** Total as a currency string, e.g. $42.50. */
    /** @return Attribute<string, string> */
    protected function formattedTotal(): Attribute
    {
        return $this->money('total_amount');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<BusinessAgreement, $this> */
    public function businessAgreement(): BelongsTo
    {
        return $this->belongsTo(BusinessAgreement::class);
    }

    public function isUniversityOwned(): bool
    {
        return ($this->ownership_type ?? CounterOwnershipType::UniversityOwned) === CounterOwnershipType::UniversityOwned;
    }

    public function isVendorOperated(): bool
    {
        return $this->ownership_type === CounterOwnershipType::VendorOperated;
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * A reference a student can quote at the counter, e.g. ORD-7K2M9QXB.
     *
     * Public because bulk paths such as the seeder write orders without firing
     * model events, and they need references from the same scheme.
     */
    public static function generateReference(): string
    {
        do {
            $reference = 'ORD-'.Str::upper(Str::random(8));
        } while (self::where('reference_no', $reference)->exists());

        return $reference;
    }
}
