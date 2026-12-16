<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'description',
        'reference',
        'balance_before',
        'balance_after',
    ];

    protected $casts = [
        'type' => WalletTransactionType::class,
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    use FormatsMoney;

    /** Amount as a currency string. */
    /** @return Attribute<string, string> */
    protected function formattedAmount(): Attribute
    {
        return $this->money('amount');
    }

    /** Balance this entry left behind, as a currency string. */
    /** @return Attribute<string, string> */
    protected function formattedBalanceAfter(): Attribute
    {
        return $this->money('balance_after');
    }

    /** @return BelongsTo<Wallet, $this> */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /** Whether this entry added funds rather than taking them away. */
    public function isCredit(): bool
    {
        return $this->type->isCredit();
    }
}
