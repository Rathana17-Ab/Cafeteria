<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * The drill-down walks year -> month -> week, so each level only requires
     * the parameters below it. Week indexes run 0..5 because a month can start
     * on any weekday and therefore span six calendar-week columns.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'level' => ['required', Rule::in(['year', 'month', 'week'])],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required_if:level,month,week', 'integer', 'min:1', 'max:12'],
            'week' => ['required_if:level,week', 'integer', 'min:0', 'max:5'],
        ];
    }
}
