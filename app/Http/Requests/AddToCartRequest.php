<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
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
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'portion' => ['nullable', 'string', 'in:regular,large'],
            'spice' => ['nullable', 'string', 'in:mild,medium,hot'],
            'addons' => ['nullable', 'array', 'max:4'],
            'addons.*' => ['string', 'in:extra_egg,extra_sauce,extra_cheese,upsize_drink'],
            'note' => ['nullable', 'string', 'max:120'],
        ];
    }
}
