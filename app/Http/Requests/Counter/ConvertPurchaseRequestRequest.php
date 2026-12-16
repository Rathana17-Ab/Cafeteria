<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ConvertPurchaseRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $purchaseRequest = $this->route('purchaseRequest');
        $user = $this->user();

        return $counter instanceof Counter
            && $purchaseRequest instanceof PurchaseRequest
            && $purchaseRequest->counter_id === $counter->id
            && $user !== null
            && $user->can('create', [PurchaseOrder::class, $counter]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'expected_delivery_date' => ['nullable', 'date'],
            'tax_amount' => ['nullable', 'integer', 'min:0'],
            'issue_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'unit_costs' => ['nullable', 'array'],
            'unit_costs.*' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = $this->route('counter');
            if (! $counter instanceof Counter || ! $this->filled('supplier_id')) {
                return;
            }

            $supplier = Supplier::find($this->integer('supplier_id'));
            if (! $supplier instanceof Supplier) {
                return;
            }

            if (! $supplier->matchesCounterOwnership($counter)) {
                $validator->errors()->add('supplier_id', 'Selected supplier does not belong to this counter\'s owner.');
            } elseif (! $supplier->isActive()) {
                $validator->errors()->add('supplier_id', 'Selected supplier is inactive.');
            }
        });
    }
}
