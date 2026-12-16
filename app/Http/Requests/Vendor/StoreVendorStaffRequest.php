<?php

namespace App\Http\Requests\Vendor;

use App\Enums\VendorUserRole;
use App\Models\Counter;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVendorStaffRequest extends FormRequest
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
            'counter_id' => ['nullable', 'integer', 'exists:counters,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $vendor = $this->route('vendor');
            $targetUser = User::find($this->integer('user_id'));

            if (! $vendor instanceof Vendor) {
                return;
            }

            if ($targetUser instanceof User && $targetUser->activeVendors()->where('vendors.id', '!=', $vendor->id)->exists()) {
                $validator->errors()->add('user_id', 'Selected user already belongs to another active vendor.');
            }

            if ($this->filled('counter_id')) {
                $counter = Counter::find($this->integer('counter_id'));
                if (! $counter instanceof Counter || ! $counter->isVendorOperated() || $counter->vendor_id !== $vendor->id) {
                    $validator->errors()->add('counter_id', 'Selected counter does not belong to this vendor.');
                }
            }
        });
    }
}
