<?php

namespace App\Http\Requests\Counter;

use App\Http\Requests\Counter\Concerns\ValidatesCounterIngredientLines;
use App\Models\Counter;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseOrderRequest extends FormRequest
{
    use ValidatesCounterIngredientLines;
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        return $counter instanceof Counter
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
            'delivery_reference' => ['nullable', 'string', 'max:80'],
            'tax_amount' => ['nullable', 'integer', 'min:0'],
            'issue_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,id', 'distinct'],
            'lines.*.quantity_ordered' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['nullable', 'integer', 'min:0'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = $this->route('counter');
            if (! $counter instanceof Counter) {
                return;
            }

            if ($this->filled('supplier_id')) {
                $supplier = Supplier::find($this->integer('supplier_id'));
                if ($supplier instanceof Supplier) {
                    if (! $supplier->matchesCounterOwnership($counter)) {
                        $validator->errors()->add('supplier_id', 'Selected supplier does not belong to this counter\'s owner.');
                    } elseif (! $supplier->isActive()) {
                        $validator->errors()->add('supplier_id', 'Selected supplier is inactive.');
                    }
                }
            }

            $this->validateLineIngredientsForCounter($validator, $counter);
        });
    }
}
