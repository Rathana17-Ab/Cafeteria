<?php

namespace App\Http\Requests\Admin;

use App\Enums\CounterRole;
use App\Models\Counter;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignCounterUserRequest extends FormRequest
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
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', Rule::enum(CounterRole::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = $this->route('counter');
            $targetUser = User::find($this->integer('user_id'));

            if (! $counter instanceof Counter || ! $targetUser instanceof User) {
                return;
            }

            if ($counter->isVendorOperated()) {
                $belongsToVendor = $counter->vendor_id !== null
                    && $targetUser->activeVendors()->where('vendors.id', $counter->vendor_id)->exists();

                if (! $belongsToVendor) {
                    $validator->errors()->add('user_id', 'Selected user must belong to this counter\'s vendor.');
                }
            } elseif ($targetUser->activeVendors()->exists()) {
                $validator->errors()->add('user_id', 'Active vendor users cannot be assigned to university-owned counters.');
            }
        });
    }
}
