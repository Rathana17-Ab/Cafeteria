<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class RejectPurchaseRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $purchaseRequest = $this->route('purchaseRequest');
        $user = $this->user();

        return $counter instanceof Counter
            && $purchaseRequest instanceof PurchaseRequest
            && $purchaseRequest->counter_id === $counter->id
            && $user !== null
            && $user->can('reject', $purchaseRequest);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
