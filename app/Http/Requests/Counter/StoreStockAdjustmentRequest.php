<?php

namespace App\Http\Requests\Counter;

use App\Enums\StockMovementType;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        if (! $counter instanceof Counter || $user === null) {
            return false;
        }

        $type = StockMovementType::tryFrom($this->string('type')->value());
        if ($type === null) {
            return $user->hasCounterAccess($counter);
        }

        if ($type->isLoss()) {
            return $user->can('recordLoss', [InventoryItem::class, $counter]);
        }

        return $user->can('adjust', [InventoryItem::class, $counter]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'type' => ['required', Rule::in([
                StockMovementType::AdjustmentIn->value,
                StockMovementType::AdjustmentOut->value,
                StockMovementType::Wastage->value,
                StockMovementType::Expired->value,
                StockMovementType::Damaged->value,
            ])],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:80'],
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
            if ($ingredient instanceof Ingredient && ! $ingredient->matchesCounterOwnership($counter)) {
                $validator->errors()->add('ingredient_id', 'Selected ingredient does not belong to this counter\'s owner.');
            }
        });
    }
}
