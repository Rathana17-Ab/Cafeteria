<?php

namespace App\Models;

use App\Enums\VendorUserRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class VendorUser extends Pivot
{
    protected $table = 'vendor_users';

    public $incrementing = true;

    protected $fillable = [
        'vendor_id',
        'user_id',
        'role',
        'is_active',
        'assigned_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'role' => VendorUserRole::class,
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
