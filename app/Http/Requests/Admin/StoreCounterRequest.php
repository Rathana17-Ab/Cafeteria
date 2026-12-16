<?php

namespace App\Http\Requests\Admin;

use App\Enums\CounterOwnershipType;
use App\Enums\CounterStatus;
use App\Models\Counter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Counter::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('counters', 'slug')],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::enum(CounterStatus::class)],
            'ownership_type' => ['nullable', Rule::enum(CounterOwnershipType::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id', 'required_if:ownership_type,vendor_operated'],
            'location' => ['nullable', 'string', 'max:255'],
            'operating_hours' => ['nullable', 'array'],
        ];
    }
}
