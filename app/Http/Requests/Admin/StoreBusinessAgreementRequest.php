<?php

namespace App\Http\Requests\Admin;

use App\Enums\CommissionType;
use App\Enums\RentCycle;
use App\Models\BusinessAgreement;
use App\Models\Counter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBusinessAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BusinessAgreement::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'counter_id' => ['required', 'integer', 'exists:counters,id'],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'title' => ['required', 'string', 'max:180'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'fixed_rent_amount' => ['required', 'integer', 'min:0'],
            'rent_cycle' => ['required', Rule::enum(RentCycle::class)],
            'commission_type' => ['required', Rule::enum(CommissionType::class)],
            'commission_rate_bps' => ['required', 'integer', 'min:0', 'max:10000'],
            'commission_fixed_amount' => ['required', 'integer', 'min:0'],
            'terms_summary' => ['nullable', 'string', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $counter = Counter::find($this->integer('counter_id'));
            $vendorId = $this->integer('vendor_id');

            if (! $counter instanceof Counter) {
                return;
            }

            if (! $counter->isVendorOperated() || $counter->vendor_id !== $vendorId) {
                $validator->errors()->add('counter_id', 'Selected counter must be vendor-operated and assigned to the chosen vendor.');
            }
        });
    }
}
