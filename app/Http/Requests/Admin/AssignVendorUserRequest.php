<?php

namespace App\Http\Requests\Admin;

use App\Enums\VendorUserRole;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignVendorUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vendor = $this->route('vendor');

        return $vendor instanceof Vendor
            && ($this->user()?->can('manageUsers', $vendor) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', Rule::enum(VendorUserRole::class)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $vendor = $this->route('vendor');
            $targetUser = User::find($this->integer('user_id'));

            if (! $vendor instanceof Vendor || ! $targetUser instanceof User) {
                return;
            }

            $isActive = $this->has('is_active') ? $this->boolean('is_active') : true;

            if ($isActive && $targetUser->activeVendors()->where('vendors.id', '!=', $vendor->id)->exists()) {
                $validator->errors()->add('user_id', 'Selected user already belongs to another active vendor.');
            }
        });
    }
}
