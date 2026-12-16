<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\SettlementDirection;
use App\Enums\SettlementStatus;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CounterSettlement extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'settlement_code',
        'counter_id',
        'vendor_id',
        'business_agreement_id',
        'period_start',
        'period_end',
        'status',
        'gross_sales_amount',
        'discounts_amount',
        'refunds_amount',
        'net_sales_amount',
        'wallet_collected_amount',
        'khqr_real_collected_amount',
        'khqr_sandbox_collected_amount',
        'cash_collected_amount',
        'cogs_amount',
        'operating_expenses_amount',
        'commission_amount',
        'fixed_rent_amount',
        'adjustments_amount',
        'net_settlement_amount',
        'amount_settled',
        'notes',
        'generated_by',
        'finalized_by',
        'finalized_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'status' => SettlementStatus::class,
        'period_start' => 'immutable_date',
        'period_end' => 'immutable_date',
        'gross_sales_amount' => 'integer',
        'discounts_amount' => 'integer',
        'refunds_amount' => 'integer',
        'net_sales_amount' => 'integer',
        'wallet_collected_amount' => 'integer',
        'khqr_real_collected_amount' => 'integer',
        'khqr_sandbox_collected_amount' => 'integer',
        'cash_collected_amount' => 'integer',
        'cogs_amount' => 'integer',
        'operating_expenses_amount' => 'integer',
        'commission_amount' => 'integer',
        'fixed_rent_amount' => 'integer',
        'adjustments_amount' => 'integer',
        'net_settlement_amount' => 'integer',
        'amount_settled' => 'integer',
        'finalized_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $settlement): void {
            $settlement->status ??= SettlementStatus::Draft;
        });

        static::saving(function (self $settlement): void {
            if ($settlement->period_end->lt($settlement->period_start)) {
                throw new DomainException('Settlement period end date must be on or after start date.');
            }

            $counter = $settlement->relationLoaded('counter')
                ? $settlement->counter
                : Counter::find($settlement->counter_id);

            if ($counter !== null) {
                if (! $counter->isVendorOperated() || $counter->vendor_id === null) {
                    throw new DomainException('Vendor settlements apply only to vendor-operated counters.');
                }

                $settlement->vendor_id = $counter->vendor_id;
            }

            if ($settlement->business_agreement_id !== null) {
                $agreement = $settlement->relationLoaded('agreement')
                    ? $settlement->agreement
                    : BusinessAgreement::find($settlement->business_agreement_id);
                if ($agreement !== null && $agreement->counter_id !== $settlement->counter_id) {
                    throw new DomainException('Selected business agreement does not belong to this counter.');
                }
            }

            if ($settlement->amount_settled < 0 || $settlement->amount_settled > abs($settlement->net_settlement_amount)) {
                throw new DomainException('Settled amount cannot exceed the absolute net settlement obligation.');
            }

            if ($settlement->status !== SettlementStatus::Void) {
                $overlap = self::query()
                    ->where('counter_id', $settlement->counter_id)
                    ->where('status', '!=', SettlementStatus::Void->value)
                    ->when($settlement->exists, fn (Builder $q) => $q->whereKeyNot($settlement->id))
                    ->whereDate('period_start', '<=', $settlement->period_end->toDateString())
                    ->whereDate('period_end', '>=', $settlement->period_start->toDateString())
                    ->exists();

                if ($overlap) {
                    throw new DomainException('A non-void settlement already exists for this counter during the selected period.');
                }
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedNetSales(): Attribute
    {
        return $this->money('net_sales_amount');
    }

    /** @return Attribute<string, string> */
    protected function formattedNetSettlement(): Attribute
    {
        return $this->money('net_settlement_amount');
    }

    /** @return Attribute<string, string> */
    protected function formattedAmountSettled(): Attribute
    {
        return $this->money('amount_settled');
    }

    public function isPayableToVendor(): bool
    {
        return $this->net_settlement_amount > 0;
    }

    public function isReceivableFromVendor(): bool
    {
        return $this->net_settlement_amount < 0;
    }

    public function expectedDirection(): ?SettlementDirection
    {
        if ($this->net_settlement_amount > 0) {
            return SettlementDirection::ToVendor;
        }

        if ($this->net_settlement_amount < 0) {
            return SettlementDirection::FromVendor;
        }

        return null;
    }

    public function remainingSettlementBalanceCents(): int
    {
        return max(0, abs($this->net_settlement_amount) - $this->amount_settled);
    }

    public function vendorRemainingBusinessIncomeCents(): int
    {
        return $this->net_sales_amount
            - $this->cogs_amount
            - $this->operating_expenses_amount
            - $this->fixed_rent_amount
            - $this->commission_amount;
    }

    public function universityChargeTotalCents(): int
    {
        return $this->commission_amount + $this->fixed_rent_amount;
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
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(BusinessAgreement::class, 'business_agreement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /** @return HasMany<SettlementPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SettlementPayment::class)->latest('paid_at')->latest('id');
    }

    /** @return HasMany<FinancialTransaction, $this> */
    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }
}
