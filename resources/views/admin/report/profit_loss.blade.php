@extends('admin.layout.interface')
@section('content')
    <div class="main_content_iner overly_inner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="page_title_box d-flex align-items-center justify-content-between">
                        <div class="page_title_left">
                            <h3 class="f_s_30 f_w_700 text_white">Profit / Loss Sheet</h3>
                            <ol class="breadcrumb page_bradcam mb-0">
                                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Reports</li>
                                <li class="breadcrumb-item active">Profit / Loss</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <div class="white_card mb-3">
                <div class="card-body">
                    <h4 class="mb-3">Select Date Range</h4>
                    <form method="GET" action="{{ route('report.profit-loss') }}">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label" for="from_date">From Date</label>
                                <input type="date" name="from_date" id="from_date" class="form-control"
                                       value="{{ $fromDate }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="to_date">To Date</label>
                                <input type="date" name="to_date" id="to_date" class="form-control"
                                       value="{{ $toDate }}" required>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">Show Report</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if ($hasReport)
                <div class="row g-3 mb-3">
                    <div class="col-6 col-xl-3">
                        <div class="white_card h-100"><div class="card-body">
                            <div class="text-muted small">Invoices</div>
                            <div class="fw-bold fs-5">{{ number_format($totals['invoices']) }}</div>
                        </div></div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="white_card h-100"><div class="card-body">
                            <div class="text-muted small">Sale / Invoice Total</div>
                            <div class="fw-bold fs-5">{{ number_format($totals['invoice_total'], 2) }}</div>
                        </div></div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="white_card h-100"><div class="card-body">
                            <div class="text-muted small">Stock + Stitching Cost</div>
                            <div class="fw-bold fs-5">{{ number_format($totals['stock_cost'] + $totals['stitching'], 2) }}</div>
                        </div></div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="white_card h-100"><div class="card-body">
                            <div class="text-muted small">Net Profit</div>
                            <div class="fw-bold fs-5 {{ $totals['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($totals['profit'], 2) }}
                            </div>
                        </div></div>
                    </div>
                </div>

                <div class="white_card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h4 class="mb-1">Sale Invoices</h4>
                                <div class="text-muted">{{ $rangeLabel }}</div>
                            </div>
                            <a href="{{ route('report.profit-loss.print', request()->query()) }}"
                               target="_blank" class="btn btn-primary">
                                <i class="fa fa-print me-1"></i> Print / Save PDF
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th class="text-end">Stock Cost</th>
                                        <th class="text-end">Sale Price</th>
                                        <th class="text-end">Cutter</th>
                                        <th class="text-end">Stitcher</th>
                                        <th class="text-end">Checker</th>
                                        <th class="text-end">Invoice Total</th>
                                        <th class="text-end">Converted Price</th>
                                        <th class="text-end">Cash Received</th>
                                        <th class="text-end">Profit</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $row)
                                        <tr>
                                            <td>
                                                <strong>{{ $row['bill_no'] }}</strong>
                                                <div class="small text-muted">{{ $row['status'] }}</div>
                                            </td>
                                            <td>{{ $row['customer'] }}</td>
                                            <td>{{ $row['date'] ? \Carbon\Carbon::parse($row['date'])->format('d M Y') : '-' }}</td>
                                            <td class="text-end">{{ number_format($row['stock_cost'], 2) }}</td>
                                            <td class="text-end">{{ number_format($row['sale_price'], 2) }}</td>
                                            <td class="text-end">{{ number_format($row['cutter'], 2) }}</td>
                                            <td class="text-end">{{ number_format($row['stitcher'], 2) }}</td>
                                            <td class="text-end">{{ number_format($row['checker'], 2) }}</td>
                                            <td class="text-end">{{ number_format($row['invoice_total'], 2) }}</td>
                                            <td class="text-end">
                                                @if ($row['converted_total'] !== null)
                                                    {{ number_format($row['converted_total'], 2) }} SAR
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end">{{ number_format($row['cash_received'], 2) }}</td>
                                            <td class="text-end {{ $row['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                <strong>{{ number_format($row['profit'], 2) }}</strong>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-dark"
                                                        data-bs-toggle="collapse" data-bs-target="#plDetail{{ $row['id'] }}">
                                                    Detail
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="plDetail{{ $row['id'] }}">
                                            <td colspan="13" class="bg-light">
                                                <div class="small text-muted mb-2">
                                                    Subtotal {{ number_format($row['sub_total'], 2) }}
                                                    · Labour {{ number_format($row['labour_cost'], 2) }}
                                                    · Discount {{ number_format($row['discount'], 2) }}
                                                    · Stitching {{ number_format($row['stitching'], 2) }}
                                                </div>
                                                <table class="table table-sm table-bordered mb-0 bg-white">
                                                    <thead>
                                                        <tr>
                                                            <th>Stock Used</th>
                                                            <th>SKU</th>
                                                            <th class="text-end">Qty</th>
                                                            <th class="text-end">Stock Price</th>
                                                            <th class="text-end">Stock Cost</th>
                                                            <th class="text-end">Sale Price</th>
                                                            <th class="text-end">Sale Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($row['items'] as $item)
                                                            <tr>
                                                                <td>{{ $item['name'] }}</td>
                                                                <td>{{ $item['sku'] }}</td>
                                                                <td class="text-end">{{ rtrim(rtrim(number_format($item['qty'], 3, '.', ''), '0'), '.') }}</td>
                                                                <td class="text-end">{{ number_format($item['cost_unit'], 2) }}</td>
                                                                <td class="text-end">{{ number_format($item['cost_total'], 2) }}</td>
                                                                <td class="text-end">{{ number_format($item['sale_unit'], 2) }}</td>
                                                                <td class="text-end">{{ number_format($item['sale_total'], 2) }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="7" class="text-center text-muted">No stock items</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="13" class="text-center text-muted py-4">No sale invoices found in this date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($rows->count())
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-end">Total</th>
                                            <th class="text-end">{{ number_format($totals['stock_cost'], 2) }}</th>
                                            <th class="text-end">{{ number_format($totals['sale_price'], 2) }}</th>
                                            <th class="text-end">{{ number_format($totals['cutter'], 2) }}</th>
                                            <th class="text-end">{{ number_format($totals['stitcher'], 2) }}</th>
                                            <th class="text-end">{{ number_format($totals['checker'], 2) }}</th>
                                            <th class="text-end">{{ number_format($totals['invoice_total'], 2) }}</th>
                                            <th class="text-end">{{ number_format($totals['converted_total'], 2) }} SAR</th>
                                            <th class="text-end">{{ number_format($totals['cash_received'], 2) }}</th>
                                            <th class="text-end {{ $totals['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ number_format($totals['profit'], 2) }}
                                            </th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                        <p class="text-muted small mb-0 mt-2">
                            Profit = Cash Received − Total.
                            If the invoice is converted, Total is the converted SAR price.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
