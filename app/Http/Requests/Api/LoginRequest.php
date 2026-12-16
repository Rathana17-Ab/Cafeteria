<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required_without_all:login,student_id', 'nullable', 'string', 'max:255'],
            'login' => ['nullable', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:255'],
            // Deliberately no length or complexity rule: a wrong password for a
            // perfectly valid account should fail authentication, not validation.
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function identifier(): string
    {
        return trim((string) ($this->input('login') ?? $this->input('student_id') ?? $this->input('email') ?? ''));
    }
}
