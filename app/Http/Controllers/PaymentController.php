<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BakongKhqrService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function show(Payment $payment, BakongKhqrService $khqr, PaymentService $payments): View|RedirectResponse
    {
        if ($payment->user_id !== Auth::id()) {
            abort(403);
        }

        if ($payment->isPaid()) {
            return redirect()
                ->to($payments->postSettlementUrl($payment->load('orders')))
                ->with('success', 'Payment already confirmed! Your order is in the kitchen queue.');
        }

        if ($payment->hasExpired()) {
            $payments->expirePayment($payment);
            $payment->refresh();
        }

        $payment->load('orders.counter', 'orders.items.menuItem');

        $qrSvg = $payment->khqr_payload
            ? $khqr->renderSvg($payment->khqr_payload, 240)
            : null;

        return view('payments.khqr', [
            'payment' => $payment,
            'qrSvg' => $qrSvg,
            'isLiveConfigured' => $khqr->isLiveConfigured(),
            'isSandboxAvailable' => $khqr->isSandboxAvailable(),
            'secondsRemaining' => $payment->secondsRemaining(),
        ]);
    }

    public function status(Payment $payment, PaymentService $payments): JsonResponse
    {
        if ($payment->user_id !== Auth::id()) {
            abort(403);
        }

        $result = $payments->syncKhqrPayment($payment);
        $payment->refresh();

        return response()->json([
            'status' => $result['status'],
            'payment_status' => $payment->status,
            'seconds_remaining' => $payment->secondsRemaining(),
            'redirect_url' => $result['redirect_url'] ?? null,
            'message' => $result['message'] ?? null,
        ]);
    }

    /**
     * Local sandbox-only helper to simulate a confirmed Bakong KHQR transfer when
     * no live NBC Bakong Open API token is configured.
     */
    public function simulate(Payment $payment, BakongKhqrService $khqr, PaymentService $payments): RedirectResponse
    {
        if ($payment->user_id !== Auth::id()) {
            abort(403);
        }

        if (! $khqr->isSandboxAvailable()) {
            abort(403, 'Sandbox payment simulation is disabled.');
        }

        if ($payment->hasExpired()) {
            $payments->expirePayment($payment);

            return redirect()
                ->route('payments.khqr.show', $payment)
                ->with('error', 'This KHQR bill has expired. Please place a new order.');
        }

        $payments->markKhqrPaid(
            $payment,
            bankHash: 'SANDBOX-'.strtoupper(substr(md5($payment->reference.now()->timestamp), 0, 12)),
            payerAccount: Auth::user()->email.' (Sandbox)',
            confirmedBy: Auth::user(),
        );

        return redirect()
            ->to($payments->postSettlementUrl($payment->fresh('orders')))
            ->with('success', 'Bakong KHQR payment confirmed! Your ticket has been sent to the kitchen.');
    }

    public function cancel(Payment $payment, PaymentService $payments): RedirectResponse
    {
        if ($payment->user_id !== Auth::id()) {
            abort(403);
        }

        $payments->cancelPayment($payment);

        return redirect()
            ->route('menu.index')
            ->with('success', 'Pending KHQR payment cancelled.');
    }
}
