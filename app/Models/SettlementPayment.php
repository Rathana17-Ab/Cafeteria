<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\SettlementDirection;
use App\Enums\SupplierPaymentMethod;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SettlementPayment extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'payment_code',
        'counter_settlement_id',
        'counter_id',
        'vendor_id',
        'direction',
        'amount',
        'payment_method',
        'reference_no',
        'paid_at',
        'notes',
        'recorded_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'direction' => SettlementDirection::class,
        'payment_method' => SupplierPaymentMethod::class,
        'amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            if ($payment->amount <= 0) {
                throw new DomainException('Settlement payment amount must be greater than zero.');
            }

            $payment->paid_at ??= now();
            $payment->payment_method ??= SupplierPaymentMethod::BankTransfer;

            $settlement = $payment->relationLoaded('settlement')
                ? $payment->settlement
                : CounterSettlement::find($payment->counter_settlement_id);

            if ($settlement !== null) {
                $payment->counter_id = $settlement->counter_id;
                $payment->vendor_id = $settlement->vendor_id;

                $expected = $settlement->expectedDirection();
                if ($expected !== null && $payment->direction !== $expected) {
                    throw new DomainException('Settlement payment direction does not match the settlement balance direction.');
                }
            }
        });

        static::updating(function (): void {
            throw new LogicException('Posted settlement payments are immutable financial records.');
        });

        static::deleting(function (): void {
            throw new LogicException('Posted settlement payments cannot be deleted.');
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedAmount(): Attribute
    {
        return $this->money('amount');
    }

    /** @return BelongsTo<CounterSettlement, $this> */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CounterSettlement::class, 'counter_settlement_id');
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

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
