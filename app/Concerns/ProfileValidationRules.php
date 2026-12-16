<?php

namespace App\Concerns;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'phone' => ['nullable', 'string', 'max:30'],
            'student_id' => ['nullable', 'string', 'max:40'],
            'department' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:280'],
            'preferred_service_mode' => ['nullable', 'string', Rule::in(array_keys(Order::serviceModeOptions()))],
            'preferred_pickup_slot' => ['nullable', 'string', Rule::in(array_keys(Order::pickupSlotOptions()))],
            'dietary_preference' => ['nullable', 'string', Rule::in(array_merge(['none'], array_keys(MenuItem::dietaryTagLabels())))],
            'notify_order_ready' => ['nullable', 'boolean'],
            'notify_promos' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
