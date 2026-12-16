<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use Illuminate\Foundation\Http\FormRequest;

class OpenCashierSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        return $counter instanceof Counter
            && $user !== null
            && $user->hasCounterAccess($counter);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shift_label' => ['required', 'string', 'max:60'],
            'opening_cash' => ['required', 'integer', 'min:0'],
            'business_date' => ['nullable', 'date'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
