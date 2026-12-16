<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only audit entry recording lifecycle and term changes for a business agreement.
 */
class BusinessAgreementLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'business_agreement_id',
        'actor_id',
        'action',
        'previous_status',
        'new_status',
        'old_values',
        'new_values',
        'notes',
        'ip_address',
        'created_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            $log->created_at ??= now();
        });

        static::updating(function (): void {
            throw new LogicException('Business agreement audit logs are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Business agreement audit logs cannot be deleted.');
        });
    }

    /** @return BelongsTo<BusinessAgreement, $this> */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(BusinessAgreement::class, 'business_agreement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
