<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReceiveStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        return $counter instanceof Counter
            && $user !== null
            && $user->can('receive', [InventoryItem::class, $counter]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:80'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = $this->route('counter');
            if (! $counter instanceof Counter || ! $this->filled('ingredient_id')) {
                return;
            }

            $ingredient = Ingredient::find($this->integer('ingredient_id'));
            if (! $ingredient instanceof Ingredient) {
                return;
            }

            if (! $ingredient->matchesCounterOwnership($counter)) {
                $validator->errors()->add('ingredient_id', 'Selected ingredient does not belong to this counter\'s owner.');
            } elseif (! $ingredient->is_active) {
                $validator->errors()->add('ingredient_id', 'Selected ingredient is inactive.');
            }
        });
    }
}
