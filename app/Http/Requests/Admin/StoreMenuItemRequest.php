<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'counter_id' => ['nullable', 'integer', 'exists:counters,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'is_available' => ['boolean'],
            'preparation_time' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
