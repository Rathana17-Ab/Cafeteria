<?php

namespace App\Http\Requests\Counter\Concerns;

use App\Models\Counter;
use App\Models\Ingredient;
use Illuminate\Validation\Validator;

trait ValidatesCounterIngredientLines
{
    protected function validateLineIngredientsForCounter(Validator $validator, Counter $counter, string $linesKey = 'lines'): void
    {
        $rows = $this->input($linesKey);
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
            if ($ingredient instanceof Ingredient && ! $ingredient->matchesCounterOwnership($counter)) {
                $validator->errors()->add(
                    "{$linesKey}.{$index}.ingredient_id",
                    "Ingredient '{$ingredient->name}' does not belong to this counter's owner.",
                );
            }
        }
    }
}
