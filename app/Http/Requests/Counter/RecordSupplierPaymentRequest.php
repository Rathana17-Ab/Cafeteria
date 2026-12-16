<?php

namespace App\Http\Requests\Counter;

use App\Enums\SupplierPaymentMethod;
use App\Models\Counter;
use App\Models\SupplierInvoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecordSupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $invoice = $this->route('supplierInvoice');
        $user = $this->user();

        return $counter instanceof Counter
            && $invoice instanceof SupplierInvoice
            && $invoice->counter_id === $counter->id
            && $user !== null
            && $user->can('recordPayment', $invoice);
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
            $invoice = $this->route('supplierInvoice');
            if (! $invoice instanceof SupplierInvoice || ! $this->filled('amount')) {
                return;
            }

            $remaining = $invoice->remainingBalanceCents();
            if ($this->integer('amount') > $remaining) {
                $validator->errors()->add('amount', "Payment amount cannot exceed remaining balance ({$remaining} cents).");
            }
        });
    }
}
