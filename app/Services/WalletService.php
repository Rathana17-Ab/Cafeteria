<?php

namespace App\Services;

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientFunds;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The only place a wallet balance changes.
 *
 * Every movement writes a matching ledger entry recording the balance on both
 * sides of it, so the statement can be reconstructed from the entries alone.
 * Having one implementation is deliberate: this logic used to be copy-pasted
 * across four controllers, and the copies drifted until they disagreed with the
 * database and every insert failed.
 */
class WalletService
{
    /**
     * Add funds to a wallet.
     */
    public function credit(
        User $user,
        float $amount,
        string $description,
        ?string $reference = null,
    ): WalletTransaction {
        return $this->record($user, WalletTransactionType::Credit, $amount, $description, $reference);
    }

    /**
     * Take funds out of a wallet.
     *
     * @throws InsufficientFunds when the balance would go negative
     */
    public function debit(
        User $user,
        float $amount,
        string $description,
        ?string $reference = null,
    ): WalletTransaction {
        return $this->record($user, WalletTransactionType::Debit, $amount, $description, $reference);
    }

    public function balance(User $user): float
    {
        return (float) ($user->wallet()->value('balance') ?? 0);
    }

    /**
     * A reference the ledger and the order can both be traced by.
     */
    public static function reference(string $prefix): string
    {
        return strtoupper($prefix).'-'.Str::upper(Str::random(10));
    }

    private function record(
        User $user,
        WalletTransactionType $type,
        float $amount,
        string $description,
        ?string $reference,
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('A wallet movement must be a positive amount.');
        }

        // Nested calls join the caller's transaction through a savepoint, so a
        // debit taken as part of placing an order still rolls back with it.
        // The notification is deliberately not sent here: it is raised by
        // whichever service committed the change.
        return DB::transaction(function () use ($user, $type, $amount, $description, $reference): WalletTransaction {
            $wallet = $user->wallet()->lockForUpdate()->first();

            if (! $wallet) {
                $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 0]);
            }

            $before = (float) $wallet->balance;
            $after = round($before + ($amount * $type->sign()), 2);

            if ($after < 0) {
                throw InsufficientFunds::for($amount, $before);
            }

            $wallet->forceFill(['balance' => $after])->save();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
                'reference' => $reference,
                'balance_before' => $before,
                'balance_after' => $after,
            ]);
        });
    }
}
