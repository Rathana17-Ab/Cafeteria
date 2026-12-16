<?php

namespace App\Http\Requests\Counter;

use App\Enums\CounterRole;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends StoreUserRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(CounterRole::class)],
        ];
    }
}
