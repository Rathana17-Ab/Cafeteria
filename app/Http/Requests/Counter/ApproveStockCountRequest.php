<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\StockCount;
use Illuminate\Foundation\Http\FormRequest;

class ApproveStockCountRequest extends FormRequest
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
            && $user->can('approve', $stockCount);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
