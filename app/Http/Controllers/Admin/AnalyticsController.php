<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnalyticsRequest;
use App\Services\RevenueAnalytics;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class AnalyticsController extends Controller
{
    public function __construct(private readonly RevenueAnalytics $analytics) {}

    /**
     * One drill-down level of the revenue chart.
     *
     * Kept as a separate endpoint so the dashboard's first paint only ships
     * the current year; months and weeks are requested only when drilled into.
     */
    public function show(AnalyticsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $year = (int) $validated['year'];
        $month = (int) ($validated['month'] ?? 1);

        // Validation narrows 'level' to these three, but the match stays
        // exhaustive so an unhandled value fails loudly rather than silently.
        $payload = match ($validated['level']) {
            'year' => $this->analytics->year($year),
            'month' => $this->analytics->month($year, $month),
            'week' => $this->analytics->week($year, $month, (int) $validated['week']),
            default => throw ValidationException::withMessages([
                'level' => 'The selected level is not supported.',
            ]),
        };

        return response()->json($payload);
    }
}
