<?php

namespace App\Http\Requests\Counter;

use App\Enums\CounterOwnershipType;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\StockTransfer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $fromCounter = $this->route('counter');
        $user = $this->user();

        if (! $fromCounter instanceof Counter || $user === null) {
            return false;
        }

        if ($this->filled('to_counter_id')) {
            $toCounter = Counter::find($this->integer('to_counter_id'));
            if ($toCounter instanceof Counter) {
                return $user->can('create', [StockTransfer::class, $fromCounter, $toCounter]);
            }
        }

        return $user->can('create', [StockTransfer::class, $fromCounter]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to_counter_id' => ['required', 'integer', 'exists:counters,id'],
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $fromCounter = $this->route('counter');
            if (! $fromCounter instanceof Counter) {
                return;
            }

            if ($this->filled('to_counter_id')) {
                $toCounter = Counter::find($this->integer('to_counter_id'));
                if ($toCounter instanceof Counter) {
                    if ($toCounter->id === $fromCounter->id) {
                        $validator->errors()->add('to_counter_id', 'Destination counter must be different from the source counter.');
                    } elseif (($fromCounter->ownership_type ?? CounterOwnershipType::UniversityOwned) !== ($toCounter->ownership_type ?? CounterOwnershipType::UniversityOwned)
                        || $fromCounter->vendor_id !== $toCounter->vendor_id) {
                        $validator->errors()->add('to_counter_id', 'Stock transfers cannot cross university and vendor ownership boundaries.');
                    }
                }
            }

            if ($this->filled('ingredient_id')) {
                $ingredient = Ingredient::find($this->integer('ingredient_id'));
                if ($ingredient instanceof Ingredient && ! $ingredient->matchesCounterOwnership($fromCounter)) {
                    $validator->errors()->add('ingredient_id', 'Selected ingredient does not belong to this counter\'s owner.');
                }
            }
        });
    }
}
