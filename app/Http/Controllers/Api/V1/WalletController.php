<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TopUpWalletRequest;
use App\Models\User;
use App\Notifications\WalletTransactionNotification;
use App\Services\WalletService;
use App\Support\ApiPayload;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    /**
     * Return the authenticated user's wallet balance.
     */
    public function balance(Request $request): JsonResponse
    {
        $wallet = $request->user()?->wallet;

        if (! $wallet) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        $cents = (int) round((float) $wallet->balance);

        return response()->json([
            'balance' => $wallet->balance,
            'balance_cents' => $cents,
            'balance_usd' => Money::toMajorUnits($cents),
            'balance_khr' => ApiPayload::centsToKhr($cents),
            'formatted_balance' => Money::format($cents),
            'formatted_balance_khr' => Money::formatKhr($cents, ApiPayload::KHR_RATE),
        ]);
    }

    /**
     * Credit a wallet via an authorized administrative adjustment.
     *
     * Unverified student self-top-ups are strictly rejected so arbitrary
     * client requests cannot mint wallet balance.
     */
    public function topup(TopUpWalletRequest $request, WalletService $wallets): JsonResponse
    {
        $actor = $request->user();

        if (! $actor || ! $actor->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Administrative approval or verified payment is required to credit a wallet.',
            ], 403);
        }

        $validated = $request->validated();

        $target = isset($validated['user_id'])
            ? User::findOrFail((int) $validated['user_id'])
            : $actor;

        if (! $target->wallet()->exists()) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        $description = isset($validated['description']) && trim((string) $validated['description']) !== ''
            ? trim((string) $validated['description'])
            : "Administrative wallet credit by {$actor->name}";

        $reference = WalletService::reference('ADM');
        $transaction = $wallets->credit($target, (float) $validated['amount'], $description, $reference);

        $target->notify(new WalletTransactionNotification($transaction));

        return response()->json([
            'message' => 'Wallet topped up successfully.',
            'user_id' => $target->id,
            'reference' => $reference,
            'new_balance' => $wallets->balance($target),
        ]);
    }

    /**
     * Return the wallet transaction history.
     */
    public function transactions(Request $request): JsonResponse
    {
        $wallet = $request->user()?->wallet;

        if (! $wallet) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        $transactions = $wallet->transactions()->latest()->get();

        return response()->json($transactions);
    }
}
