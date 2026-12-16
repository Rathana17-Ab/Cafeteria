<?php

namespace App\Http\Requests\Counter;

use App\Models\Counter;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Menu items a counter adds to its own menu.
 *
 * Authorisation is ownership: the route middleware has already confirmed the
 * user may act on this counter, and the item is always attached to it.
 */
class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->counter() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'is_available' => ['boolean'],
            'preparation_time' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ];
    }

    protected function counter(): ?Counter
    {
        $counter = $this->route('counter');

        return $counter instanceof Counter ? $counter : null;
    }
}
