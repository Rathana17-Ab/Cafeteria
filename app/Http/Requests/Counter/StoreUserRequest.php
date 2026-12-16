<?php

namespace App\Http\Requests\Counter;

use App\Enums\CounterRole;
use App\Enums\VendorUserRole;
use App\Models\Counter;
use App\Models\User;
use App\Models\VendorUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Adding somebody to a counter's staff list.
 *
 * Admin-only at the route; this repeats the check so the rule holds even if the
 * class is reused from somewhere without that middleware.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counter = $this->route('counter');
        $user = $this->user();

        return $counter instanceof Counter
            && $user !== null
            && $user->hasCounterAccess($counter)
            && $user->isCounterAdmin($counter);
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
            if (! $counter instanceof Counter) {
                return;
            }

            $routeUser = $this->route('user');
            $targetUser = $routeUser instanceof User
                ? $routeUser
                : User::find($this->integer('user_id'));

            if (! $targetUser instanceof User) {
                return;
            }

            if ($counter->isVendorOperated()) {
                $membership = $counter->vendor_id !== null
                    ? VendorUser::query()
                        ->where('vendor_id', $counter->vendor_id)
                        ->where('user_id', $targetUser->id)
                        ->where('is_active', true)
                        ->first()
                    : null;

                if ($membership === null) {
                    $validator->errors()->add('user_id', 'Selected user does not belong to this counter\'s vendor.');

                    return;
                }

                if ($membership->role === VendorUserRole::Staff && $this->string('role')->value() === CounterRole::Admin->value) {
                    $validator->errors()->add('role', 'Vendor staff cannot be promoted to counter admin.');
                }

                return;
            }

            if ($targetUser->activeVendors()->exists()) {
                $validator->errors()->add('user_id', 'Vendor users cannot be assigned to university-owned counters.');
            }
        });
    }
}
