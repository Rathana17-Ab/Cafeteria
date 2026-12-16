<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CashierSessionStatus;
use App\Enums\CounterOwnershipType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class CashierSession extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'session_code',
        'counter_id',
        'ownership_type',
        'vendor_id',
        'opened_by',
        'closed_by',
        'approved_by',
        'shift_label',
        'business_date',
        'status',
        'opening_cash',
        'cash_sales',
        'cash_refunds',
        'cash_paid_in',
        'cash_paid_out',
        'expected_cash',
        'actual_cash',
        'discrepancy_amount',
        'discrepancy_explanation',
        'opening_notes',
        'closing_notes',
        'approval_notes',
        'opened_at',
        'closed_at',
        'approved_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'business_date' => 'immutable_date',
        'status' => CashierSessionStatus::class,
        'opening_cash' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'cash_refunds' => 'decimal:2',
        'cash_paid_in' => 'decimal:2',
        'cash_paid_out' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_cash' => 'decimal:2',
        'discrepancy_amount' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $session): void {
            if ($session->getRawOriginal('status') === CashierSessionStatus::Approved->value) {
                throw new LogicException('Approved cashier sessions are financially locked and cannot be modified.');
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedOpeningCash(): Attribute
    {
        return $this->money('opening_cash');
    }

    /** @return Attribute<string, string> */
    protected function formattedCashSales(): Attribute
    {
        return $this->money('cash_sales');
    }

    /** @return Attribute<string, string> */
    protected function formattedCashRefunds(): Attribute
    {
        return $this->money('cash_refunds');
    }

    /** @return Attribute<string, string> */
    protected function formattedCashPaidIn(): Attribute
    {
        return $this->money('cash_paid_in');
    }

    /** @return Attribute<string, string> */
    protected function formattedCashPaidOut(): Attribute
    {
        return $this->money('cash_paid_out');
    }

    /** @return Attribute<string, string> */
    protected function formattedExpectedCash(): Attribute
    {
        return $this->money('expected_cash');
    }

    /** @return Attribute<string, string> */
    protected function formattedActualCash(): Attribute
    {
        return $this->money('actual_cash');
    }

    /** @return Attribute<string, string> */
    protected function formattedDiscrepancy(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if ($this->discrepancy_amount === null) {
                    return 'Pending';
                }

                $cents = (int) round((float) $this->discrepancy_amount);
                if ($cents === 0) {
                    return '$0.00 (Balanced)';
                }

                $absFormatted = Money::format(abs($cents));

                return $cents > 0 ? "+{$absFormatted} Overage" : "-{$absFormatted} Shortage";
            },
        );
    }

    /**
     * Expected Cash = Opening Cash + Cash Sales + Cash Paid-In - Cash Refunds - Cash Paid-Out
     */
    public function computeExpectedCashCents(): int
    {
        return (int) round((float) $this->opening_cash)
            + (int) round((float) $this->cash_sales)
            + (int) round((float) $this->cash_paid_in)
            - (int) round((float) $this->cash_refunds)
            - (int) round((float) $this->cash_paid_out);
    }

    public function isOpen(): bool
    {
        return $this->status === CashierSessionStatus::Open;
    }

    public function isClosed(): bool
    {
        return $this->status === CashierSessionStatus::Closed || $this->status === CashierSessionStatus::Flagged;
    }

    public function isApproved(): bool
    {
        return $this->status === CashierSessionStatus::Approved;
    }

    public function discrepancyCents(): ?int
    {
        return $this->discrepancy_amount !== null ? (int) round((float) $this->discrepancy_amount) : null;
    }

    public function hasShortage(): bool
    {
        return ($this->discrepancyCents() ?? 0) < 0;
    }

    public function hasOverage(): bool
    {
        return ($this->discrepancyCents() ?? 0) > 0;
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
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<CashMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class)->latest('occurred_at')->latest('id');
    }
}
