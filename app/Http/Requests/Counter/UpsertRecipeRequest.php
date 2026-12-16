<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpsertRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        if (! $counter instanceof Counter || $user === null) {
            return false;
        }

        $menuItem = $this->route('menuItem');
        if ($menuItem instanceof MenuItem && $menuItem->counter_id !== $counter->id) {
            return false;
        }

        return $user->can('manage', [Recipe::class, $counter]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'yield_quantity' => ['required', 'numeric', 'gt:0'],
            'is_active' => ['nullable', 'boolean'],
            'enforce_stock' => ['nullable', 'boolean'],
            'auto_disable_menu_item' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,id', 'distinct'],
            'ingredients.*.quantity_required' => ['required', 'numeric', 'gt:0'],
            'ingredients.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = $this->route('counter');
            if (! $counter instanceof Counter) {
                return;
            }

            $rows = $this->input('ingredients');
            if (! is_array($rows) || $rows === []) {
                return;
            }

            $ids = [];
            foreach ($rows as $row) {
                if (is_array($row) && isset($row['ingredient_id']) && is_numeric($row['ingredient_id'])) {
                    $ids[] = (int) $row['ingredient_id'];
                }
            }

            if ($ids === []) {
                return;
            }

            $ingredients = Ingredient::query()->whereIn('id', array_unique($ids))->get()->keyBy('id');

            foreach ($rows as $index => $row) {
                if (! is_array($row) || ! isset($row['ingredient_id']) || ! is_numeric($row['ingredient_id'])) {
                    continue;
                }

                $ingredient = $ingredients->get((int) $row['ingredient_id']);
                if ($ingredient !== null && ! $ingredient->matchesCounterOwnership($counter)) {
                    $validator->errors()->add(
                        "ingredients.{$index}.ingredient_id",
                        "Ingredient '{$ingredient->name}' does not belong to this counter's owner.",
                    );
                }
            }
        });
    }
}
