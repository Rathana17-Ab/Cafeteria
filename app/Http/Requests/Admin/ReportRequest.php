<?php

namespace App\Http\Requests\Admin;

use App\Enums\CounterOwnershipType;
use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Which window a report covers.
 *
 * The range is bounded at two years: a report that dumps a decade of orders
 * would time out in the browser and mean nothing to a cafeteria manager anyway.
 */
class ReportRequest extends FormRequest
{
    public const PRESETS = ['today', 'week', 'month', 'quarter', 'year'];

    /** What the report opens on when the request names no period. */
    public const DEFAULT = 'month';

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
            'range' => ['nullable', Rule::in(self::PRESETS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'counter_id' => ['nullable', 'integer', 'exists:counters,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'ownership_type' => ['nullable', Rule::enum(CounterOwnershipType::class)],
            'payment_method' => ['nullable', Rule::in(['campus_wallet', 'khqr_demo', 'counter_cash', 'wallet', 'khqr', 'cash'])],
            'service_mode' => ['nullable', Rule::in(['pickup', 'dine_in', 'take_away', 'takeaway'])],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'format' => ['nullable', Rule::in(['html', 'pdf', 'csv', 'xlsx'])],
        ];
    }

    /**
     * Active dimensional filters for the report.
     *
     * @return array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}
     */
    public function filters(): array
    {
        $filters = [];

        $counterId = $this->validated('counter_id');
        if ($counterId !== null && $counterId !== '') {
            $filters['counter_id'] = (int) $counterId;
        }

        $vendorId = $this->validated('vendor_id');
        if ($vendorId !== null && $vendorId !== '') {
            $filters['vendor_id'] = (int) $vendorId;
        }

        $ownership = $this->validated('ownership_type');
        if (is_string($ownership) && $ownership !== '') {
            $filters['ownership_type'] = $ownership;
        }

        $payment = $this->validated('payment_method');
        if (is_string($payment) && $payment !== '') {
            $filters['payment_method'] = match ($payment) {
                'wallet' => 'campus_wallet',
                'khqr' => 'khqr_demo',
                'cash' => 'counter_cash',
                default => $payment,
            };
        }

        $mode = $this->validated('service_mode');
        if (is_string($mode) && $mode !== '') {
            $filters['service_mode'] = $mode === 'takeaway' ? 'take_away' : $mode;
        }

        $status = $this->validated('status');
        if (is_string($status) && $status !== '') {
            $filters['status'] = $status;
        }

        return $filters;
    }

    /**
     * The window start, inclusive.
     */
    public function from(): CarbonImmutable
    {
        $explicit = $this->validated('from');

        if (is_string($explicit) && $explicit !== '') {
            return CarbonImmutable::parse($explicit)->startOfDay();
        }

        $presetFrom = match ($this->preset()) {
            'week' => CarbonImmutable::today()->subDays(6)->startOfDay(),
            'month' => CarbonImmutable::today()->subDays(29)->startOfDay(),
            'quarter' => CarbonImmutable::today()->subDays(89)->startOfDay(),
            'year' => CarbonImmutable::today()->subDays(364)->startOfDay(),
            default => CarbonImmutable::today()->startOfDay(),
        };

        $explicitTo = $this->validated('to');
        if (is_string($explicitTo) && $explicitTo !== '') {
            $toStart = CarbonImmutable::parse($explicitTo)->startOfDay();
            if ($presetFrom->gt($toStart)) {
                return $toStart;
            }
        }

        return $presetFrom;
    }

    /**
     * The window end, inclusive.
     */
    public function to(): CarbonImmutable
    {
        $explicit = $this->validated('to');

        if (is_string($explicit) && $explicit !== '') {
            return CarbonImmutable::parse($explicit)->endOfDay();
        }

        return CarbonImmutable::today()->endOfDay();
    }

    /**
     * Which preset the window came from, falling back to the default period.
     *
     * A day is the fallback rather than no window at all: an unfiltered report
     * that shows this morning's two orders says nothing about the cafeteria.
     * Thirty days is long enough for the daily trend, the hourly pattern and
     * the best sellers to mean something, and short enough that the daily
     * chart stays readable.
     */
    public function preset(): string
    {
        $range = $this->validated('range');

        return is_string($range) && in_array($range, self::PRESETS, true) ? $range : self::DEFAULT;
    }

    /**
     * Which representation was asked for.
     *
     * Named exportFormat() rather than format() because Illuminate's Request
     * already has a format() method with a different meaning.
     */
    public function exportFormat(): string
    {
        $format = $this->validated('format');

        return is_string($format) && $format !== '' ? $format : 'html';
    }

    public function label(): string
    {
        return $this->from()->format('j M Y').' – '.$this->to()->format('j M Y');
    }
}
