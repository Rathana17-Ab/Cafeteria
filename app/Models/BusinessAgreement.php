<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\AgreementStatus;
use App\Enums\CommissionType;
use App\Enums\RentCycle;
use Carbon\CarbonInterface;
use Database\Factories\BusinessAgreementFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BusinessAgreement extends Model
{
    use FormatsMoney;

    /** @use HasFactory<BusinessAgreementFactory> */
    use HasFactory;

    protected $fillable = [
        'agreement_code',
        'counter_id',
        'vendor_id',
        'title',
        'effective_from',
        'effective_to',
        'fixed_rent_amount',
        'rent_cycle',
        'commission_type',
        'commission_rate_bps',
        'commission_fixed_amount',
        'status',
        'terms_summary',
        'created_by',
        'approved_by',
        'approved_at',
        'terminated_by',
        'terminated_at',
        'termination_reason',
        'superseded_by_id',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'effective_from' => 'immutable_date',
        'effective_to' => 'immutable_date',
        'fixed_rent_amount' => 'decimal:2',
        'commission_fixed_amount' => 'decimal:2',
        'commission_rate_bps' => 'integer',
        'rent_cycle' => RentCycle::class,
        'commission_type' => CommissionType::class,
        'status' => AgreementStatus::class,
        'approved_at' => 'datetime',
        'terminated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $agreement): void {
            $agreement->agreement_code ??= self::generateCode();
            $agreement->status ??= AgreementStatus::Draft;
            $agreement->rent_cycle ??= RentCycle::Monthly;
            $agreement->commission_type ??= CommissionType::None;
        });

        static::saving(function (self $agreement): void {
            if ($agreement->effective_to !== null && $agreement->effective_to->lt($agreement->effective_from)) {
                throw new DomainException('Agreement end date must be on or after its effective start date.');
            }

            // Column is unsignedInteger in schema; check upper bound (0%..100%).
            if ($agreement->commission_rate_bps > 10000) {
                throw new DomainException('Commission rate in basis points must be between 0 and 10000 (0% to 100%).');
            }

            if ($agreement->status === AgreementStatus::Active) {
                $conflict = self::query()
                    ->where('counter_id', $agreement->counter_id)
                    ->where('status', AgreementStatus::Active->value)
                    ->when($agreement->exists, fn (Builder $q) => $q->whereKeyNot($agreement->id))
                    ->overlappingDates($agreement->effective_from, $agreement->effective_to)
                    ->exists();

                if ($conflict) {
                    throw new DomainException('An active business agreement already exists for this counter during the selected date range.');
                }
            }
        });
    }

    public static function generateCode(): string
    {
        $year = now()->format('Y');

        do {
            $code = 'AGR-'.$year.'-'.Str::upper(Str::random(6));
        } while (self::where('agreement_code', $code)->exists());

        return $code;
    }

    /** @return Attribute<string, string> */
    protected function formattedFixedRent(): Attribute
    {
        return $this->money('fixed_rent_amount');
    }

    /** @return Attribute<string, string> */
    protected function formattedCommissionFixed(): Attribute
    {
        return $this->money('commission_fixed_amount');
    }

    public function commissionPercentLabel(): string
    {
        return number_format($this->commission_rate_bps / 100, 2).'%';
    }

    public function isEffectiveOn(?CarbonInterface $date = null): bool
    {
        if ($this->status !== AgreementStatus::Active) {
            return false;
        }

        $target = ($date ?? now())->toDateString();
        $from = $this->effective_from->toDateString();
        $to = $this->effective_to?->toDateString();

        return $from <= $target && ($to === null || $to >= $target);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveOn(Builder $query, ?CarbonInterface $date = null): Builder
    {
        $target = ($date ?? now())->toDateString();

        return $query
            ->where('status', AgreementStatus::Active->value)
            ->whereDate('effective_from', '<=', $target)
            ->where(function (Builder $q) use ($target): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $target);
            });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverlappingDates(Builder $query, CarbonInterface $from, ?CarbonInterface $to = null): Builder
    {
        $fromDate = $from->toDateString();
        $toDate = $to?->toDateString();

        return $query
            ->when($toDate !== null, fn (Builder $q) => $q->whereDate('effective_from', '<=', $toDate))
            ->where(function (Builder $q) use ($fromDate): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $fromDate);
            });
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function terminator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terminated_by');
    }

    /** @return BelongsTo<self, $this> */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_id');
    }

    /** @return HasMany<BusinessAgreementLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(BusinessAgreementLog::class)->latest('created_at')->latest('id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<CounterSettlement, $this> */
    public function settlements(): HasMany
    {
        return $this->hasMany(CounterSettlement::class);
    }
}
