<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CampusBite Financial Statement — {{ $label }}</title>
    <style>
        /* DomPDF-compatible executive print stylesheet (table-based layout) */
        @page {
            margin: 26px 28px 34px 28px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #0F172A;
            line-height: 1.45;
            margin: 0;
        }
        .header-banner {
            width: 100%;
            border-collapse: collapse;
            background: #0F172A;
            color: #FFFFFF;
            border-radius: 8px;
            margin-bottom: 14px;
        }
        .header-banner td {
            padding: 14px 16px;
            vertical-align: middle;
        }
        .brand-eyebrow {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #38BDF8;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 2px;
            color: #FFFFFF;
        }
        .doc-subtitle {
            font-size: 9px;
            color: #CBD5E1;
            margin: 0;
        }
        .meta-right {
            text-align: right;
            font-size: 8.5px;
            color: #CBD5E1;
        }
        .meta-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 10px;
            background: #1E293B;
            color: #6EE7B7;
            font-weight: bold;
            font-size: 8.5px;
            margin-bottom: 4px;
        }

        /* KPI Summary Strip */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 16px -8px;
        }
        .kpi-box {
            width: 25%;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-top: 3px solid #4F46E5;
            border-radius: 6px;
            padding: 9px 11px;
            vertical-align: top;
        }
        .kpi-box.emerald { border-top-color: #10B981; }
        .kpi-box.cyan { border-top-color: #06B6D4; }
        .kpi-box.amber { border-top-color: #F59E0B; }
        .kpi-lbl {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #64748B;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .kpi-val {
            font-size: 13.5px;
            font-weight: bold;
            color: #0F172A;
            margin-bottom: 2px;
        }
        .kpi-sub {
            font-size: 8px;
            color: #64748B;
        }

        /* Orders Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #CBD5E1;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table th {
            text-align: left;
            background: #1E293B;
            color: #F8FAFC;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: bold;
            padding: 8px 8px;
            border-bottom: 2px solid #0F172A;
        }
        .data-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #E2E8F0;
            vertical-align: top;
            font-size: 9px;
        }
        .data-table tbody tr {
            page-break-inside: avoid;
        }
        .data-table tbody tr.alt {
            background: #F8FAFC;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .ref-code {
            font-weight: bold;
            color: #3730A3;
            font-size: 8.5px;
        }
        .student-name {
            font-weight: bold;
            color: #0F172A;
        }
        .student-email {
            font-size: 7.8px;
            color: #64748B;
        }
        .items-list {
            color: #334155;
            font-size: 8.3px;
            line-height: 1.35;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            background: #EEF2FF;
            color: #3730A3;
        }
        .badge.khqr {
            background: #ECFEFF;
            color: #0E7490;
        }
        .badge.cash {
            background: #FEF3C7;
            color: #92400E;
        }
        .total-usd {
            font-weight: bold;
            color: #047857;
            font-size: 9.5px;
        }
        .total-khr {
            font-size: 7.5px;
            color: #64748B;
        }
        .tfoot-row td {
            background: #F1F5F9;
            border-top: 2px solid #94A3B8;
            font-weight: bold;
            padding: 9px 8px;
            font-size: 9.5px;
        }
        .doc-footer {
            margin-top: 14px;
            font-size: 8px;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $orderCount = $orders->count();
        $totalCents = (int) $orders->sum('total_amount');
        $avgCents = $orderCount > 0 ? (int) round($totalCents / $orderCount) : 0;
        $khqrCount = $orders->whereIn('payment_method', ['khqr_demo', 'khqr'])->count();
        $walletCount = $orders->filter(fn ($order) => in_array($order->payment_method ?? 'campus_wallet', ['campus_wallet', 'wallet'], true))->count();
    @endphp

    <table class="header-banner">
        <tr>
            <td>
                <div class="brand-eyebrow">CampusBite Smart Cafeteria</div>
                <h1 class="doc-title">Completed Orders &amp; Financial Statement</h1>
                <p class="doc-subtitle">Verified settlement ledger for {{ $label }}</p>
            </td>
            <td class="meta-right">
                <div class="meta-pill">VERIFIED LEDGER</div><br>
                Generated: {{ now()->format('j M Y, H:i') }}<br>
                Records: {{ number_format($orderCount) }} orders
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box emerald">
                <div class="kpi-lbl">Net Revenue</div>
                <div class="kpi-val">{{ \App\Support\Money::format($totalCents) }}</div>
                <div class="kpi-sub">{{ \App\Support\Money::formatKhr($totalCents) }}</div>
            </td>
            <td class="kpi-box cyan">
                <div class="kpi-lbl">Completed Orders</div>
                <div class="kpi-val">{{ number_format($orderCount) }}</div>
                <div class="kpi-sub">{{ $label }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-lbl">Average Ticket</div>
                <div class="kpi-val">{{ \App\Support\Money::format($avgCents) }}</div>
                <div class="kpi-sub">{{ \App\Support\Money::formatKhr($avgCents) }}</div>
            </td>
            <td class="kpi-box amber">
                <div class="kpi-lbl">Payment Split</div>
                <div class="kpi-val">{{ $walletCount }} Wallet / {{ $khqrCount }} KHQR</div>
                <div class="kpi-sub">Settled transactions</div>
            </td>
        </tr>
    </table>

    @if(isset($hybrid))
        <table class="kpi-table" style="margin-bottom: 12px;">
            <tr>
                <td class="kpi-box emerald">
                    <div class="kpi-lbl">Uni Operating Profit</div>
                    <div class="kpi-val">{{ \App\Support\Money::format($hybrid['university_total_operating_profit_cents']) }}</div>
                    <div class="kpi-sub">Uni Sales {{ \App\Support\Money::format($hybrid['university_net_sales_cents']) }} | Rent+Comm {{ \App\Support\Money::format($hybrid['university_rental_income_cents'] + $hybrid['university_commission_income_cents']) }}</div>
                </td>
                <td class="kpi-box">
                    <div class="kpi-lbl">Vendor Sales (Separate)</div>
                    <div class="kpi-val">{{ \App\Support\Money::format($hybrid['vendor_net_sales_cents']) }}</div>
                    <div class="kpi-sub">Open Payable {{ \App\Support\Money::format($hybrid['outstanding_payable_cents']) }} | Recv {{ \App\Support\Money::format($hybrid['outstanding_receivable_cents']) }}</div>
                </td>
                <td class="kpi-box cyan">
                    <div class="kpi-lbl">KHQR Real vs Sandbox</div>
                    <div class="kpi-val">{{ \App\Support\Money::format($hybrid['khqr_real_collected_cents']) }} Real</div>
                    <div class="kpi-sub">Sandbox Sim: {{ \App\Support\Money::format($hybrid['khqr_sandbox_collected_cents']) }} | Cash {{ \App\Support\Money::format($hybrid['cash_collected_cents']) }}</div>
                </td>
                <td class="kpi-box amber">
                    <div class="kpi-lbl">OpEx, COGS &amp; Controls</div>
                    <div class="kpi-val">{{ \App\Support\Money::format($hybrid['total_operating_expenses_cents'] + $hybrid['total_cogs_cents']) }}</div>
                    <div class="kpi-sub">{{ $hybrid['stock_alerts_count'] }} Stock Alerts | {{ $hybrid['cash_discrepancy_count'] }} Cash Discrepancies</div>
                </td>
            </tr>
        </table>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 12%;">Order Ref</th>
                <th style="width: 12%;">Placed At</th>
                <th style="width: 18%;">Student</th>
                <th style="width: 13%;">Counter</th>
                <th style="width: 10%;">Payment</th>
                <th style="width: 20%;">Items</th>
                <th class="num" style="width: 11%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $idx => $order)
                @php
                    $pm = (string) ($order->payment_method ?? 'campus_wallet');
                    $pmLabel = match ($pm) {
                        'khqr_demo', 'khqr' => 'KHQR',
                        'counter_cash', 'cash' => 'Cash',
                        default => 'Wallet',
                    };
                    $pmClass = in_array($pm, ['khqr_demo', 'khqr'], true)
                        ? 'khqr'
                        : (in_array($pm, ['counter_cash', 'cash'], true) ? 'cash' : '');
                @endphp
                <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                    <td style="color: #64748B;">{{ $idx + 1 }}</td>
                    <td><span class="ref-code">#{{ $order->reference_no }}</span></td>
                    <td>{{ $order->created_at?->format('j M Y') }}<br><span style="color: #64748B; font-size: 8px;">{{ $order->created_at?->format('H:i') }}</span></td>
                    <td>
                        <div class="student-name">{{ $order->user?->name ?? 'Guest' }}</div>
                        @if($order->user?->email)
                            <div class="student-email">{{ $order->user->email }}</div>
                        @endif
                    </td>
                    <td>
                        <div>{{ $order->counter?->name ?? 'Main Counter' }}</div>
                        <div class="student-email">{{ $order->isVendorOperated() ? 'Vendor: ' . ($order->vendor?->name ?? 'Independent') : 'University Owned' }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $pmClass }}">{{ $pmLabel }}</span>
                        <div class="student-email" style="margin-top: 2px;">{{ $order->status->label() }}</div>
                    </td>
                    <td>
                        <div class="items-list">
                            {{ $order->items->map(fn ($item) => "{$item->quantity}× {$item->menuItem?->name}")->implode(', ') ?: '—' }}
                        </div>
                    </td>
                    <td class="num">
                        <div class="total-usd">{{ $order->formatted_total }}</div>
                        <div class="total-khr">{{ \App\Support\Money::formatKhr($order->total_amount) }}</div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px; color: #64748B;">No completed orders in this period.</td>
                </tr>
            @endforelse
        </tbody>
        @if($orderCount > 0)
            <tfoot>
                <tr class="tfoot-row">
                    <td colspan="7" style="text-align: right;">Grand Total ({{ number_format($orderCount) }} completed orders)</td>
                    <td class="num" style="color: #047857;">
                        {{ \App\Support\Money::format($totalCents) }}<br>
                        <span class="total-khr" style="font-weight: normal;">{{ \App\Support\Money::formatKhr($totalCents) }}</span>
                    </td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="doc-footer">
        CampusBite University Cafeteria &middot; Confidential Financial Export &middot; All amounts verified in USD &amp; KHR (1 USD = 4,100 KHR)
    </div>
</body>
</html>
