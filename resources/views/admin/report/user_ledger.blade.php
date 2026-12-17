@extends('admin.layout.interface')
@section('content')
    <div class="main_content_iner overly_inner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="page_title_box d-flex align-items-center justify-content-between">
                        <div class="page_title_left">
                            <h3 class="f_s_30 f_w_700 text_white">User Ledger Report</h3>
                            <ol class="breadcrumb page_bradcam mb-0">
                                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Reports</li>
                                <li class="breadcrumb-item active">User Ledger</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="white_card mb-3">
                <div class="card-body">
                    <h4 class="mb-3">Select User and Date Range</h4>
                    <form method="GET" action="{{ route('report.user-ledger') }}">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label" for="user_id">Worker</label>
                                <select name="user_id" id="user_id" class="form-control" required>
                                    <option value="">Select worker</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" {{ (string) request('user_id') === (string) $user->id ? 'selected' : '' }}>
                                            {{ $user->name }} — {{ $user->roleLabel() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="from_date">From Date</label>
                                <input type="date" name="from_date" id="from_date" class="form-control"
                                       value="{{ $fromDate }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="to_date">To Date</label>
                                <input type="date" name="to_date" id="to_date" class="form-control"
                                       value="{{ $toDate }}" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Show Report</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if ($hasReport)
                <div class="white_card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h4 class="mb-1">{{ $selectedUser->name }} — {{ $selectedUser->roleLabel() }}</h4>
                                <div class="text-muted">{{ $rangeLabel }}</div>
                            </div>
                            <a href="{{ route('report.user-ledger.print', request()->query()) }}"
                               target="_blank" class="btn btn-primary">
                                <i class="fa fa-print me-1"></i> Print / Save PDF
                            </a>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Total Earned</div>
                                    <div class="fw-bold">{{ number_format($totalPrice, 2) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Total Paid</div>
                                    <div class="fw-bold text-success">{{ number_format($totalPaid, 2) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Balance Due</div>
                                    <div class="fw-bold text-danger">{{ number_format($totalDue, 2) }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Sr#</th>
                                        <th>DC No.</th>
                                        <th>Job</th>
                                        <th>Sale Date</th>
                                        <th>Work Date</th>
                                        <th class="text-end">Price</th>
                                        <th>Status</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($entries as $key => $entry)
                                        <tr>
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $entry->sale?->bill_no ?? '-' }}</td>
                                            <td>{{ ucfirst($entry->stage) }}</td>
                                            <td>{{ $entry->sale?->date ? \Carbon\Carbon::parse($entry->sale->date)->format('d M Y') : '-' }}</td>
                                            <td>{{ $entry->completed_at?->format('d M Y') ?? '-' }}</td>
                                            <td class="text-end">{{ number_format((float) $entry->price, 2) }}</td>
                                            <td>
                                                @if ($entry->isPaid())
                                                    <span class="badge bg-success">Paid {{ $entry->paid_at?->format('d M Y') }}</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Unpaid</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($entry->isPaid())
                                                    <span class="text-muted">—</span>
                                                @elseif ((float) $entry->price <= 0)
                                                    <span class="text-muted">No amount</span>
                                                @else
                                                    <form method="POST" action="{{ route('report.user-ledger.pay', $entry->id) }}"
                                                          onsubmit="return confirm('Pay {{ number_format((float) $entry->price, 2) }} for {{ $entry->sale?->bill_no ?? ('#'.$entry->sale_id) }}?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">Pay</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center text-muted py-4">No completed work found for this user in the selected date range.</td></tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="5" class="text-end">Total</th>
                                        <th class="text-end">{{ number_format($totalPrice, 2) }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="text-end">Paid</th>
                                        <th class="text-end text-success">{{ number_format($totalPaid, 2) }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="text-end">Due</th>
                                        <th class="text-end text-danger">{{ number_format($totalDue, 2) }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
