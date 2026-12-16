<?php

namespace App\Http\Requests\Counter;

use App\Models\CashierSession;
use App\Models\Counter;
use Illuminate\Foundation\Http\FormRequest;

class ApproveCashierSessionRequest extends FormRequest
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
            && $user->can('approve', $session);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
