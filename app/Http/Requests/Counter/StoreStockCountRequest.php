<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\StockCount;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        return $counter instanceof Counter
            && $user !== null
            && $user->can('create', [StockCount::class, $counter]);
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
