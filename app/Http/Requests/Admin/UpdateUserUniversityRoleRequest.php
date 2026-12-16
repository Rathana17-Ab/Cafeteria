<?php

namespace App\Http\Requests\Admin;

use App\Enums\UniversityRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserUniversityRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-platform-roles') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'university_role' => ['nullable', Rule::enum(UniversityRole::class)],
        ];
    }
}
