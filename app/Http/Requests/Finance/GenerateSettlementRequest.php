<?php

namespace App\Http\Requests\Finance;

use App\Enums\SettlementStatus;
use App\Models\Counter;
use App\Models\CounterSettlement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GenerateSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        if ($this->filled('counter_id')) {
            $counter = Counter::find($this->integer('counter_id'));
            if ($counter instanceof Counter) {
                return $counter->isVendorOperated()
                    ? $user->can('generate', [CounterSettlement::class, $counter])
                    : $user->canAccessAdminConsole();
            }
        }

        return $user->canAccessAdminConsole();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'counter_id' => ['required', 'integer', 'exists:counters,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'fixed_rent_override' => ['nullable', 'integer', 'min:0'],
            'adjustments_amount' => ['nullable', 'integer'],
            'finalize_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('counter_id')) {
                return;
            }

            $counter = Counter::find($this->integer('counter_id'));
            if (! $counter instanceof Counter) {
                return;
            }

            if (! $counter->isVendorOperated() || $counter->vendor_id === null) {
                $validator->errors()->add('counter_id', 'Settlements can only be generated for vendor-operated counters.');

                return;
            }

            if ($this->filled('period_start') && $this->filled('period_end')) {
                $overlap = CounterSettlement::query()
                    ->where('counter_id', $counter->id)
                    ->where('status', '!=', SettlementStatus::Void->value)
                    ->whereDate('period_start', '<=', $this->string('period_end')->value())
                    ->whereDate('period_end', '>=', $this->string('period_start')->value())
                    ->exists();

                if ($overlap) {
                    $validator->errors()->add('period_start', 'A non-void settlement already exists overlapping this date range.');
                }
            }
        });
    }
}
