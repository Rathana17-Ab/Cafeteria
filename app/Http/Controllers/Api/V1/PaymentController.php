<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\BakongKhqrService;
use App\Services\PaymentService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Poll a Bakong KHQR bill status and return current payment + linked orders.
     */
    public function status(
        Request $request,
        Payment $payment,
        PaymentService $payments,
        BakongKhqrService $khqr,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if ($payment->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $result = $payments->syncKhqrPayment($payment);
        $payment->refresh()->load('orders.items.menuItem', 'orders.counter', 'orders.user');
        $sandbox = $khqr->isSandboxAvailable();

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'] ?? null,
            'payment' => ApiPayload::payment($payment, $sandbox),
            'orders' => $payment->orders->map(fn (Order $o): array => ApiPayload::order($request, $o, $sandbox))->values(),
        ]);
    }

    /**
     * Confirm a KHQR transfer in local sandbox mode and release linked tickets to the kitchen.
     */
    public function simulate(
        Request $request,
        Payment $payment,
        BakongKhqrService $khqr,
        PaymentService $payments,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if ($payment->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! $khqr->isSandboxAvailable()) {
            return response()->json(['message' => 'Sandbox payment simulation is disabled.'], 403);
        }

        if ($payment->hasExpired()) {
            $payments->expirePayment($payment);

            return response()->json([
                'message' => 'This KHQR bill has expired. Please place a new order.',
            ], 422);
        }

        $payments->markKhqrPaid(
            $payment,
            bankHash: 'SANDBOX-'.strtoupper(substr(md5($payment->reference.now()->timestamp), 0, 12)),
            payerAccount: $user->email.' (Mobile Sandbox)',
            confirmedBy: $user,
        );

        $payment->refresh()->load('orders.items.menuItem', 'orders.counter', 'orders.user');
        $sandbox = $khqr->isSandboxAvailable();

        return response()->json([
            'message' => 'Bakong KHQR payment confirmed! Your order has been sent to the kitchen.',
            'payment' => ApiPayload::payment($payment, $sandbox),
            'orders' => $payment->orders->map(fn (Order $o): array => ApiPayload::order($request, $o, $sandbox))->values(),
        ]);
    }

    /**
     * Cancel a pending KHQR bill and void its unreleased order tickets.
     */
    public function cancel(
        Request $request,
        Payment $payment,
        PaymentService $payments,
        BakongKhqrService $khqr,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if ($payment->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $payments->cancelPayment($payment);
        $payment->refresh()->load('orders.items.menuItem', 'orders.counter', 'orders.user');
        $sandbox = $khqr->isSandboxAvailable();

        return response()->json([
            'message' => 'Pending KHQR payment cancelled.',
            'payment' => ApiPayload::payment($payment, $sandbox),
            'orders' => $payment->orders->map(fn (Order $o): array => ApiPayload::order($request, $o, $sandbox))->values(),
        ]);
    }
}
