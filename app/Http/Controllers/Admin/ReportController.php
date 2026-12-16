<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CounterOwnershipType;
use App\Enums\OrderStatus;
use App\Exports\OrdersExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\Counter;
use App\Models\Vendor;
use App\Services\ReportService;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Trading reports: daily, monthly and yearly views of the same numbers, with
 * an export of the underlying orders.
 */
class ReportController extends Controller
{
    /** Hard ceiling on an export, so a wide range cannot exhaust memory. */
    private const EXPORT_LIMIT = 10000;

    public function __construct(private readonly ReportService $reports) {}

    public function index(ReportRequest $request, string $format = 'html'): View|Response|BinaryFileResponse|StreamedResponse
    {
        $from = $request->from();
        $to = $request->to();
        $filters = $request->filters();

        if (($format === 'html' ? $request->exportFormat() : $format) !== 'html') {
            return $this->export(
                $format === 'html' ? $request->exportFormat() : $format,
                $from,
                $to,
                $request->label(),
                $filters,
            );
        }

        $daily = $this->reports->dailyRevenue($from, $to, $filters);
        $executive = $this->reports->executiveReportData($from, $to, $filters);

        return view('admin.reports.index', [
            'range' => $request->preset(),
            'label' => $request->label(),
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'counters' => Counter::query()->orderBy('name')->get(['id', 'name', 'ownership_type', 'vendor_id']),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            'ownershipTypes' => CounterOwnershipType::cases(),
            'orderStatuses' => OrderStatus::cases(),
            'summary' => $executive['summary'],
            'hybrid' => $executive['hybrid'],
            'daily' => $this->withEmptyDays($daily, $from, $to),
            'byHour' => $this->withEmptyHours($this->reports->revenueByHour($from, $to, $filters)),
            'byCounter' => $this->reports->revenueByCounter($from, $to, $filters),
            'byCategory' => $this->reports->revenueByCategory($from, $to, $filters),
            'cancellations' => $this->reports->cancellationsByHour($from, $to, $filters),
            'wallet' => $this->reports->walletFlow($from, $to),
            'topItems' => $this->reports->topItems($from, $to, $filters),
            'monthly' => $this->reports->monthlyGrowthFromDaily($daily),
            'newCustomers' => $this->reports->newCustomers($from, $to, $filters),
        ]);
    }

    /**
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     */
    private function export(string $format, CarbonImmutable $from, CarbonImmutable $to, string $label, array $filters = []): Response|BinaryFileResponse|StreamedResponse
    {
        $filename = 'orders-'.$from->toDateString().'-'.$to->toDateString();

        return match ($format) {
            'csv' => $this->csv($from, $to, $filename, $filters),
            'xlsx' => $this->spreadsheet($from, $to, $filename, $filters),
            'pdf' => Pdf::loadView('admin.reports.pdf', [
                'orders' => $this->reports->ordersForExport($from, $to, $filters)->take(self::EXPORT_LIMIT),
                'hybrid' => $this->reports->executiveReportData($from, $to, $filters)['hybrid'],
                'label' => $label,
            ])->download($filename.'.pdf'),
            default => response()->noContent(),
        };
    }

    /**
     * Write the spreadsheet.
     *
     * PhpSpreadsheet holds the whole worksheet in memory while it zips it, and
     * a year of trading exceeds the 128M default — the export dies with an
     * out-of-memory error rather than a partial file. The ceiling is raised for
     * this call only, alongside the row cap that bounds how much it can take.
     *
     * The previous limit is read back with ini_get() and put back with
     * ini_set() rather than handed to ini_restore(): restore rewinds to the
     * value the process *started* with, which discards a ceiling the caller
     * raised after start-up. The test runner raises memory_limit to 1G before
     * the first test, so a restore here would drop the rest of the suite back
     * to php.ini's 128M and the next heavy test would run out of memory.
     */
    /**
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     */
    private function spreadsheet(CarbonImmutable $from, CarbonImmutable $to, string $filename, array $filters = []): BinaryFileResponse
    {
        $previous = (string) ini_get('memory_limit');

        ini_set('memory_limit', '512M');

        try {
            return Excel::download(
                new OrdersExport($from->startOfDay(), $to->endOfDay(), $filters),
                $filename.'.xlsx',
            );
        } finally {
            ini_set('memory_limit', $previous);
        }
    }

    /**
     * CSV is streamed row by row so a wide range never has to fit in memory.
     *
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     */
    private function csv(CarbonImmutable $from, CarbonImmutable $to, string $filename, array $filters = []): StreamedResponse
    {
        // lazy() rather than get(): rows are yielded as they are written, so a
        // wide range never has to be materialised in memory.
        $orders = $this->reports->ordersForExport($from, $to, $filters)
            ->take(self::EXPORT_LIMIT)
            ->lazy();

        return response()->streamDownload(
            function () use ($orders): void {
                $handle = fopen('php://output', 'wb');

                if ($handle === false) {
                    return;
                }

                // UTF-8 BOM so Excel opens international names cleanly
                fwrite($handle, "\xEF\xBB\xBF");

                fputcsv($handle, [
                    'Reference',
                    'Placed At',
                    'Ownership',
                    'Vendor',
                    'Status',
                    'Student',
                    'Email',
                    'Counter',
                    'Payment',
                    'Items',
                    'Gross (USD)',
                    'Discount (USD)',
                    'Net Total (USD)',
                ]);

                foreach ($orders as $order) {
                    $grossCents = (int) round((float) $order->total_amount) + (int) round((float) $order->discount_amount);
                    $discountCents = (int) round((float) $order->discount_amount);

                    fputcsv($handle, [
                        $order->reference_no,
                        $order->created_at?->format('Y-m-d H:i'),
                        ($order->ownership_type ?? CounterOwnershipType::UniversityOwned)->label(),
                        $order->vendor !== null ? $order->vendor->name : 'University',
                        $order->status->label(),
                        $order->user !== null ? $order->user->name : 'Guest',
                        $order->user !== null ? $order->user->email : '',
                        $order->counter !== null ? $order->counter->name : 'Main Counter',
                        $order->paymentMethodLabel(),
                        $order->items->map(fn ($item): string => "{$item->quantity}x ".($item->menuItem !== null ? $item->menuItem->name : ''))->implode('; '),
                        Money::plain($grossCents),
                        Money::plain($discountCents),
                        Money::plain($order->total_amount),
                    ]);
                }

                fclose($handle);
            },
            $filename.'.csv',
            ['Content-Type' => 'text/csv'],
        );
    }

    /**
     * Fill in the days that saw no trading so the chart shows a gap rather than
     * quietly compressing the axis.
     *
     * @param  Collection<string, array{revenue: float, orders: int}>  $daily
     * @return array<string, array{revenue: float, orders: int}>
     */
    private function withEmptyDays(Collection $daily, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $series = [];

        // CarbonImmutable::addDay() returns a new instance, so the result has
        // to be reassigned or the loop never advances.
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $key = $day->toDateString();
            $series[$key] = $daily->get($key, ['revenue' => 0.0, 'orders' => 0]);
        }

        return $series;
    }

    /**
     * @param  Collection<int, array{hour: int, revenue: float, orders: int}>  $byHour
     * @return list<array{hour: int, revenue: float, orders: int}>
     */
    private function withEmptyHours(Collection $byHour): array
    {
        $map = $byHour->keyBy('hour');

        $hours = [];

        for ($hour = 0; $hour < 24; $hour++) {
            $hours[] = $map->get($hour, ['hour' => $hour, 'revenue' => 0.0, 'orders' => 0]);
        }

        return $hours;
    }
}
