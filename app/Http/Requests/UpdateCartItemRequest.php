<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Zero is allowed and means "remove it", which is how the cart form submits
     * a deletion without a second endpoint.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'min:0', 'max:99']];
    }
}
