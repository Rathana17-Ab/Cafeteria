<?php

namespace App\Exports;

use App\Enums\CounterOwnershipType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Completed orders as a styled executive spreadsheet.
 *
 * Reads through a chunked query rather than a pre-loaded collection so large
 * reporting periods stream cleanly. Totals are written as numeric major units
 * with USD currency formatting so recipients can SUM() and chart directly.
 */
class OrdersExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithColumnFormatting, WithCustomStartCell, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    private const CHUNK = 500;

    /**
     * @param  array{counter_id?: int, vendor_id?: int, ownership_type?: string, payment_method?: string, service_mode?: string, status?: string}  $filters
     */
    public function __construct(
        private readonly CarbonImmutable $from,
        private readonly CarbonImmutable $to,
        private readonly array $filters = [],
    ) {}

    public function startCell(): string
    {
        return 'A4';
    }

    /**
     * @return Builder<Order>
     */
    public function query(): Builder
    {
        $targetStatus = $this->filters['status'] ?? OrderStatus::Completed->value;
        $counterId = $this->filters['counter_id'] ?? null;
        $vendorId = $this->filters['vendor_id'] ?? null;
        $ownershipType = $this->filters['ownership_type'] ?? null;
        $paymentMethod = $this->filters['payment_method'] ?? null;
        $serviceMode = $this->filters['service_mode'] ?? null;

        return Order::query()
            ->with(['user:id,name,email', 'counter:id,name', 'vendor:id,name', 'items.menuItem:id,name'])
            ->kitchenVisible()
            ->where('status', $targetStatus)
            ->whereBetween('created_at', [$this->from, $this->to])
            ->when($counterId !== null, fn (Builder $q) => $q->where('counter_id', $counterId))
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->when($ownershipType !== null, fn (Builder $q) => $q->where('ownership_type', $ownershipType))
            ->when($paymentMethod !== null, fn (Builder $q) => $q->whereIn('payment_method', Order::paymentMethodFilterValues($paymentMethod)))
            ->when($serviceMode !== null, fn (Builder $q) => $q->whereIn('service_mode', Order::serviceModeFilterValues($serviceMode)))
            ->oldest('created_at');
    }

    public function chunkSize(): int
    {
        return self::CHUNK;
    }

    public function title(): string
    {
        return isset($this->filters['status']) ? 'Filtered Orders' : 'Completed Orders';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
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
        ];
    }

    /**
     * @param  Order  $order
     * @return list<mixed>
     */
    public function map($order): array
    {
        $ownership = ($order->ownership_type ?? CounterOwnershipType::UniversityOwned)->label();
        $grossCents = (int) round((float) $order->total_amount) + (int) round((float) $order->discount_amount);
        $discountCents = (int) round((float) $order->discount_amount);

        return [
            $order->reference_no,
            $order->created_at?->format('Y-m-d H:i'),
            $ownership,
            $order->vendor !== null ? $order->vendor->name : 'University',
            $order->status->label(),
            $order->user !== null ? $order->user->name : 'Guest',
            $order->user !== null ? $order->user->email : '',
            $order->counter !== null ? $order->counter->name : 'Main Counter',
            $order->paymentMethodLabel(),
            $order->items->map(fn ($item): string => "{$item->quantity}x ".($item->menuItem !== null ? $item->menuItem->name : ''))->implode('; '),
            Money::toMajorUnits($grossCents),
            Money::toMajorUnits($discountCents),
            Money::toMajorUnits($order->total_amount),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'K' => '$#,##0.00',
            'L' => '$#,##0.00',
            'M' => '$#,##0.00',
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            4 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                $sheet->setCellValue('A1', 'CampusBite Smart Cafeteria — Orders & Ownership Ledger');
                $sheet->mergeCells('A1:M1');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
                ]);

                $period = $this->from->format('j M Y').' – '.$this->to->format('j M Y');
                $sheet->setCellValue('A2', "Reporting Period: {$period}   |   Generated: ".now()->format('j M Y H:i'));
                $sheet->mergeCells('A2:M2');
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '475569']],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->getRowDimension(2)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(24);

                $lastRow = max(4, $sheet->getHighestRow());

                $sheet->setAutoFilter("A4:M{$lastRow}");
                $sheet->freezePane('A5');

                // Crisp table borders & alternating zebra rows
                $sheet->getStyle("A4:M{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'E2E8F0'],
                        ],
                    ],
                ]);

                for ($r = 5; $r <= $lastRow; $r++) {
                    if ($r % 2 === 0) {
                        $sheet->getStyle("A{$r}:M{$r}")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB('F8FAFC');
                    }
                }

                $sheet->getStyle("K4:M{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            },
        ];
    }
}
