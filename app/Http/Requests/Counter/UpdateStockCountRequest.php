<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\StockCount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateStockCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $stockCount = $this->route('stockCount');
        $user = $this->user();

        return $counter instanceof Counter
            && $stockCount instanceof StockCount
            && $stockCount->counter_id === $counter->id
            && $user !== null
            && $user->can('recordCounts', $stockCount);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
            'mark_completed' => ['nullable', 'boolean'],
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $stockCount = $this->route('stockCount');
            $quantities = $this->input('quantities');

            if (! $stockCount instanceof StockCount || ! is_array($quantities)) {
                return;
            }

            $validItemIds = $stockCount->items()->pluck('inventory_item_id')->map(fn (mixed $id): int => (int) $id)->all();

            foreach (array_keys($quantities) as $inventoryItemId) {
                if (! is_numeric($inventoryItemId) || ! in_array((int) $inventoryItemId, $validItemIds, true)) {
                    $validator->errors()->add(
                        "quantities.{$inventoryItemId}",
                        'Inventory item does not belong to this stock count sheet.',
                    );
                }
            }
        });
    }
}
