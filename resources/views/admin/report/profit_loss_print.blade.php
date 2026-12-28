<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit / Loss Sheet</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; color: #24231f; font-family: Arial, Helvetica, sans-serif; background: #fff; }
        .sheet { max-width: 980px; margin: 0 auto; }
        .toolbar { margin-bottom: 18px; text-align: center; }
        .toolbar button { padding: 10px 18px; border: 0; border-radius: 6px; color: #fff; background: #2c2a26; font-weight: 700; cursor: pointer; }
        h1 { margin: 0 0 4px; font-size: 26px; }
        h2 { margin: 22px 0 10px; font-size: 16px; }
        .subtitle { color: #68645c; font-size: 13px; margin-bottom: 16px; }
        .note {
            border: 1px solid #e4dfd4;
            background: #f8f6f1;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 16px;
        }
        .boxes { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .box { border: 1px solid #d8d3c8; border-radius: 8px; padding: 12px; }
        .box span { display: block; font-size: 11px; color: #6f6a63; text-transform: uppercase; margin-bottom: 4px; }
        .box strong { font-size: 18px; }
        .box small { display: block; margin-top: 4px; color: #6f6a63; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #d5d2ca; text-align: left; font-size: 12px; }
        th { background: #f1efe9; }
        .right { text-align: right; }
        tfoot th, tfoot td { background: #e9e6de; font-weight: 700; }
        .invoice {
            border: 1px solid #d8d3c8;
            border-radius: 10px;
            margin: 0 0 16px;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .invoice-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            background: #2c2a26;
            color: #fff;
            padding: 10px 12px;
        }
        .invoice-head strong { font-size: 15px; }
        .invoice-head span { font-size: 12px; color: #e8e2d6; }
        .invoice-body { padding: 12px; }
        .split { display: grid; grid-template-columns: 1.4fr .8fr; gap: 12px; }
        .calc { width: 100%; }
        .calc td { border: 0; border-bottom: 1px solid #ece8df; padding: 6px 0; }
        .calc .label { color: #4b4740; }
        .calc .grand td { border-top: 2px solid #2c2a26; font-weight: 700; padding-top: 8px; }
        .profit-pos { color: #067647; }
        .profit-neg { color: #b42318; }
        .muted { color: #6f6a63; }
        .section-title { font-size: 12px; font-weight: 700; margin: 0 0 6px; text-transform: uppercase; color: #6f6a63; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            .box, th, tfoot th, .invoice-head { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        @media screen {
            body { background: #e7e5df; }
            .sheet { padding: 28px; border-radius: 8px; background: #fff; }
        }
        @media (max-width: 800px) {
            .boxes, .split { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
    <main class="sheet">
        <h1>Profit / Loss Sheet</h1>
        <div class="subtitle">Darzi Shop · {{ $rangeLabel }} · {{ $totals['invoices'] }} invoices</div>

        <div class="note">
            <strong>How to read this sheet</strong><br>
            1. <strong>Customer paid</strong> = sale price + cutter/stitcher/checker charges.<br>
            2. <strong>Converted price</strong> is the saved SAR amount, if converted.<br>
            3. <strong>Profit</strong> = Cash Received − Total. Extra cash above the total is profit.
        </div>

        <div class="boxes">
            <div class="box">
                <span>Customer paid</span>
                <strong>{{ number_format($totals['invoice_total'], 2) }}</strong>
                <small>Sale {{ number_format($totals['sale_price'], 2) }} + stitching {{ number_format($totals['stitching'], 2) }}</small>
            </div>
            <div class="box">
                <span>Stock cost</span>
                <strong>{{ number_format($totals['stock_cost'], 2) }}</strong>
                <small>Purchase price of stock used</small>
            </div>
            <div class="box">
                <span>Worker cost</span>
                <strong>{{ number_format($totals['stitching'], 2) }}</strong>
                <small>Cutter {{ number_format($totals['cutter'], 2) }} · Stitcher {{ number_format($totals['stitcher'], 2) }} · Checker {{ number_format($totals['checker'], 2) }}</small>
            </div>
            <div class="box">
                <span>Net profit</span>
                <strong class="{{ $totals['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($totals['profit'], 2) }}</strong>
                <small>Cash received − total</small>
            </div>
        </div>

        <h2>Invoice summary</h2>
        <table>
            <thead>
                <tr>
                    <th style="width:6%;">#</th>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th class="right">Customer paid</th>
                    <th class="right">Converted</th>
                    <th class="right">Cash received</th>
                    <th class="right">Our cost</th>
                    <th class="right">Profit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $key => $row)
                    @php $ourCost = $row['stock_cost'] + $row['stitching']; @endphp
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $row['bill_no'] }}</td>
                        <td>{{ $row['customer'] }}</td>
                        <td>{{ $row['date'] ? \Carbon\Carbon::parse($row['date'])->format('d M Y') : '-' }}</td>
                        <td class="right">{{ number_format($row['invoice_total'], 2) }}</td>
                        <td class="right">{{ $row['converted_total'] !== null ? number_format($row['converted_total'], 2).' SAR' : '—' }}</td>
                        <td class="right">{{ number_format($row['cash_received'], 2) }}</td>
                        <td class="right">{{ number_format($ourCost, 2) }}</td>
                        <td class="right {{ $row['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($row['profit'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">No sale invoices found in this date range.</td></tr>
                @endforelse
            </tbody>
            @if ($rows->count())
                <tfoot>
                    <tr>
                        <td colspan="4" class="right">Total</td>
                        <td class="right">{{ number_format($totals['invoice_total'], 2) }}</td>
                        <td class="right">{{ number_format($totals['converted_total'], 2) }} SAR</td>
                        <td class="right">{{ number_format($totals['cash_received'], 2) }}</td>
                        <td class="right">{{ number_format($totals['stock_cost'] + $totals['stitching'], 2) }}</td>
                        <td class="right">{{ number_format($totals['profit'], 2) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        @if ($rows->count())
            <h2>Invoice details</h2>
            @foreach ($rows as $row)
                @php $ourCost = $row['stock_cost'] + $row['stitching']; @endphp
                <section class="invoice">
                    <div class="invoice-head">
                        <div>
                            <strong>{{ $row['bill_no'] }}</strong>
                            <div>{{ $row['customer'] }}</div>
                        </div>
                        <div style="text-align:right;">
                            <span>{{ $row['date'] ? \Carbon\Carbon::parse($row['date'])->format('d M Y') : '-' }}</span>
                            <div>{{ $row['status'] }}</div>
                        </div>
                    </div>
                    <div class="invoice-body">
                        <div class="split">
                            <div>
                                <div class="section-title">Stock used</div>
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="right">Qty</th>
                                            <th class="right">Stock cost</th>
                                            <th class="right">Sale price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($row['items'] as $item)
                                            <tr>
                                                <td>{{ $item['name'] }} <span class="muted">({{ $item['sku'] }})</span></td>
                                                <td class="right">{{ rtrim(rtrim(number_format($item['qty'], 3, '.', ''), '0'), '.') }}</td>
                                                <td class="right">{{ number_format($item['cost_total'], 2) }}</td>
                                                <td class="right">{{ number_format($item['sale_total'], 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="muted">No stock items</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div>
                                <div class="section-title">This invoice result</div>
                                <table class="calc">
                                    <tr>
                                        <td class="label">Sale price</td>
                                        <td class="right">{{ number_format($row['sale_price'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Cutter</td>
                                        <td class="right">{{ number_format($row['cutter'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Stitcher</td>
                                        <td class="right">{{ number_format($row['stitcher'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Checker</td>
                                        <td class="right">{{ number_format($row['checker'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label"><strong>Customer paid</strong></td>
                                        <td class="right"><strong>{{ number_format($row['invoice_total'], 2) }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="label">Converted price</td>
                                        <td class="right">{{ $row['converted_total'] !== null ? number_format($row['converted_total'], 2).' SAR' : 'Not converted' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Cash received</td>
                                        <td class="right">{{ number_format($row['cash_received'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Stock cost</td>
                                        <td class="right">{{ number_format($row['stock_cost'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Worker cost</td>
                                        <td class="right">{{ number_format($row['stitching'], 2) }}</td>
                                    </tr>
                                    <tr class="grand">
                                        <td>Profit (Cash Received − Total)</td>
                                        <td class="right {{ $row['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($row['profit'], 2) }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            @endforeach

            <h2>Final total</h2>
            <table>
                <tr>
                    <td>Customer paid</td>
                    <td class="right">{{ number_format($totals['invoice_total'], 2) }}</td>
                </tr>
                <tr>
                    <td>Converted price</td>
                    <td class="right">{{ number_format($totals['converted_total'], 2) }} SAR</td>
                </tr>
                <tr>
                    <td>Cash received</td>
                    <td class="right">{{ number_format($totals['cash_received'], 2) }}</td>
                </tr>
                <tr>
                    <th>Net profit (Cash Received − Total)</th>
                    <th class="right {{ $totals['profit'] >= 0 ? 'profit-pos' : 'profit-neg' }}">{{ number_format($totals['profit'], 2) }}</th>
                </tr>
            </table>
        @endif
    </main>
</body>
</html>
