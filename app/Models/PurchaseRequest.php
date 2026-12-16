<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\CounterOwnershipType;
use App\Enums\PurchaseRequestStatus;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseRequest extends Model
{
    use FormatsMoney;

    protected $fillable = [
        'request_code',
        'ownership_type',
        'vendor_id',
        'counter_id',
        'supplier_id',
        'status',
        'needed_by_date',
        'estimated_total',
        'justification',
        'rejection_reason',
        'requested_by',
        'reviewed_by',
        'submitted_at',
        'reviewed_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ownership_type' => CounterOwnershipType::class,
        'status' => PurchaseRequestStatus::class,
        'needed_by_date' => 'date',
        'estimated_total' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            $request->status ??= PurchaseRequestStatus::Draft;
        });

        static::saving(function (self $request): void {
            $counter = $request->relationLoaded('counter')
                ? $request->counter
                : Counter::find($request->counter_id);

            if ($counter !== null) {
                $request->ownership_type = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
                $request->vendor_id = $counter->isVendorOperated() ? $counter->vendor_id : null;

                if ($request->supplier_id !== null) {
                    $supplier = $request->relationLoaded('supplier')
                        ? $request->supplier
                        : Supplier::find($request->supplier_id);
                    if ($supplier !== null && ! $supplier->matchesCounterOwnership($counter)) {
                        throw new DomainException('Selected supplier does not belong to this counter\'s owner.');
                    }
                }
            }

            if ($request->estimated_total < 0) {
                throw new DomainException('Estimated purchase request total cannot be negative.');
            }
        });
    }

    /** @return Attribute<string, string> */
    protected function formattedEstimatedTotal(): Attribute
    {
        return $this->money('estimated_total');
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

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return HasMany<PurchaseRequestItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    /** @return HasOne<PurchaseOrder, $this> */
    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }
}
