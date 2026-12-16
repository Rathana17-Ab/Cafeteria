<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CashMovementType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only ledger of physical cash drawer movements within a cashier session.
 */
class CashMovement extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'cashier_session_id',
        'counter_id',
        'order_id',
        'payment_id',
        'recorded_by',
        'type',
        'amount',
        'signed_amount',
        'reference',
        'reason',
        'notes',
        'occurred_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'type' => CashMovementType::class,
        'amount' => 'decimal:2',
        'signed_amount' => 'decimal:2',
        'occurred_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $movement): void {
            $movement->occurred_at ??= now();
        });

        static::updating(function (): void {
            throw new LogicException('Cash drawer movements are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Cash drawer movements cannot be deleted.');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedAmount(): Attribute
    {
        return $this->money('amount');
    }

    /** @return BelongsTo<CashierSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CashierSession::class, 'cashier_session_id');
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
