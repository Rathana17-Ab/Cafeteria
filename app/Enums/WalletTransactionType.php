<?php

namespace App\Enums;

/**
 * The two directions money can move in a wallet.
 *
 * Every entry in the ledger is one of these, and the column's check constraint
 * is the database's copy of the same rule. The enum is the application's copy.
 */
enum WalletTransactionType: string
{
    case Credit = 'credit';
    case Debit = 'debit';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Credit',
            self::Debit => 'Debit',
        };
    }

    /** Multiplier for working out the effect on a balance. */
    public function sign(): int
    {
        return $this === self::Credit ? 1 : -1;
    }

    public function isCredit(): bool
    {
        return $this === self::Credit;
    }
}
