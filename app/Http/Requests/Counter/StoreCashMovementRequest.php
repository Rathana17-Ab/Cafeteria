<?php

namespace App\Http\Requests\Counter;

use App\Enums\CashMovementType;
use App\Models\CashierSession;
use App\Models\Counter;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCashMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $session = $this->route('cashierSession');
        $user = $this->user();

        return $counter instanceof Counter
            && $session instanceof CashierSession
            && $session->counter_id === $counter->id
            && $user !== null
            && $user->can('recordMovement', $session);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([
                CashMovementType::PaidIn->value,
                CashMovementType::PaidOut->value,
                CashMovementType::Refund->value,
            ])],
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('order_id')) {
                return;
            }

            $counter = $this->route('counter');
            $order = Order::find($this->integer('order_id'));

            if (! $counter instanceof Counter || ! $order instanceof Order) {
                return;
            }

            if ($order->counter_id !== $counter->id) {
                $validator->errors()->add('order_id', 'Selected order does not belong to this counter.');

                return;
            }

            if ($this->string('type')->value() === CashMovementType::Refund->value
                && ($order->payment_method !== 'counter_cash' || ! $order->isPaid())) {
                $validator->errors()->add('order_id', 'Cash refunds apply only to paid counter cash orders.');
            }
        });
    }
}
