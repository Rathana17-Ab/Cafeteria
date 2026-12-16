<?php

namespace App\Http\Requests\Counter;

use App\Models\CashierSession;
use App\Models\Counter;
use Illuminate\Foundation\Http\FormRequest;

class CloseCashierSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $session = $this->route('cashierSession');
        $user = $this->user();

        return $counter instanceof Counter
            && $session instanceof CashierSession
            && $session->counter_id === $counter->id
            && $user !== null
            && $user->can('close', $session);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actual_cash' => ['required', 'integer', 'min:0'],
            'discrepancy_explanation' => ['nullable', 'string', 'max:1000'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
