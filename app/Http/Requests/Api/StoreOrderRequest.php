<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.customizations' => ['nullable', 'array'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'service_mode' => ['nullable', 'string', 'max:40'],
            'pickup_slot' => ['nullable', 'string', 'max:64'],
            'pickup_time' => ['nullable', 'string', 'max:64'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'redeem_bite_points' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
