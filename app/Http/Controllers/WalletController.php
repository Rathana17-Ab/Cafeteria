<?php

namespace App\Http\Controllers;

use App\Enums\WalletTransactionType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The student's wallet statement.
 *
 * The balance is shown elsewhere too, but a number on its own does not explain
 * itself: this is the page that answers "why is my balance this?", so it lists
 * every movement in the ledger with the balance each one left behind.
 */
class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // A user registered through the web never had a wallet created for them,
        // so the statement is built against a zero balance rather than a null.
        $wallet = $user->wallet ?? $user->wallet()->create(['balance' => 0]);

        $type = $this->filter($request);

        $scoped = $wallet->transactions()
            ->when($type !== null, fn ($query) => $query->where('type', $type));

        // Ordering by created_at alone leaves rows written in the same second in an
        // order the database picks for us, so an entry can appear on two pages at
        // once or on neither. The id breaks the tie and makes the pages stable.
        $transactions = (clone $scoped)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Totalled over the whole filtered ledger rather than the visible page,
        // so the cards describe the account instead of wherever the student
        // happens to be on the pagination.
        $totals = (clone $scoped)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) as credited")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) as debited")
            ->toBase()
            ->first();

        return view('wallet.index', [
            'balance' => $wallet->balance,
            'credited' => (float) $totals->credited,
            'debited' => (float) $totals->debited,
            'transactions' => $transactions,
            'type' => $request->string('type')->toString(),
        ]);
    }

    /**
     * The requested type filter, if it names one.
     *
     * An unrecognised value reads as no filter rather than being passed to the
     * query, so a hand-edited query string cannot quietly hide the whole ledger.
     */
    private function filter(Request $request): ?WalletTransactionType
    {
        $requested = $request->string('type')->toString();

        return $requested === ''
            ? null
            : WalletTransactionType::tryFrom($requested);
    }
}
