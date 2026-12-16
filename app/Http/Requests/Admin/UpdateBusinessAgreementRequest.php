<?php

namespace App\Http\Requests\Admin;

use App\Enums\CommissionType;
use App\Enums\RentCycle;
use App\Models\BusinessAgreement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $agreement = $this->route('agreement');

        return $agreement instanceof BusinessAgreement
            && ($this->user()?->can('update', $agreement) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
}
