<?php

namespace App\Http\Requests\Finance;

use App\Enums\SupplierPaymentMethod;
use App\Models\CounterSettlement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecordSettlementPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $settlement = $this->route('settlement');

        return $settlement instanceof CounterSettlement
            && $user !== null
            && $user->can('recordPayment', $settlement);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::enum(SupplierPaymentMethod::class)],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $settlement = $this->route('settlement');
            if (! $settlement instanceof CounterSettlement || ! $this->filled('amount')) {
                return;
            }

            $remaining = $settlement->remainingSettlementBalanceCents();
            if ($this->integer('amount') > $remaining) {
                $validator->errors()->add('amount', "Payment amount cannot exceed remaining balance ({$remaining} cents).");
            }
        });
    }
}
