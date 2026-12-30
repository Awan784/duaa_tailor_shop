@extends('admin.layout.interface')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        #shipmentStatusModal .select2-container { width: 100% !important; }
        #shipmentStatusModal .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: .375rem;
        }
        #shipmentStatusModal .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 12px;
        }
        #shipmentStatusModal .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
        .select2-container--open { z-index: 2000; }
    </style>
@endsection
@section('content')
    <div class="main_content_iner overly_inner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="page_title_box d-flex align-items-center justify-content-between">
                        <div class="page_title_left">
                            <h3 class="f_s_30 f_w_700 text_white">Sales</h3>
                            <ol class="breadcrumb page_bradcam mb-0">
                                <li class="breadcrumb-item"><a href="javascript:void(0);">Darzi Shop</a></li>
                                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item active">Sales</li>
                            </ol>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="sale-convert-btn" id="ksaConvertBtn" title="Convert to KSA Riyal">
                                <i class="fas fa-exchange-alt"></i>
                                <span>KSA</span>
                            </button>
                            <a href="{{ route('sales.create') }}" class="btn_1">+ New Sale</a>
                        </div>
                    </div>
                </div>
            </div>

            @if(session('success') || (isset($errors) && $errors->any()))
                <div class="row mb-3">
                    <div class="col-12">
                        @if(session('success'))
                            <div class="alert alert-success mb-2">{{ session('success') }}</div>
                        @endif
                        @if(isset($errors) && $errors->any())
                            <div class="alert alert-danger mb-0">{{ $errors->first() }}</div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="row g-3 mb-3">
                <div class="col-6 col-xl-3">
                    <div class="sale-kpi sale-kpi-ink">
                        <div>
                            <span>Total Sales</span>
                            <h4>{{ number_format($stats['total'] ?? 0) }}</h4>
                            <small id="salesNetTotalKpi" data-amount="{{ (float) ($stats['netTotal'] ?? 0) }}">{{ number_format($stats['netTotal'] ?? 0, 2) }} net total</small>
                        </div>
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="sale-kpi sale-kpi-warn">
                        <div>
                            <span>In Processing</span>
                            <h4>{{ number_format($stats['inProcessing'] ?? 0) }}</h4>
                            <small>Open invoices</small>
                        </div>
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="sale-kpi sale-kpi-ok">
                        <div>
                            <span>Completed</span>
                            <h4>{{ number_format($stats['completed'] ?? 0) }}</h4>
                            <small>Finished sales</small>
                        </div>
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="sale-kpi sale-kpi-gold">
                        <div>
                            <span>Work Done</span>
                            <h4>{{ number_format($stats['workDone'] ?? 0) }}</h4>
                            <small>
                                C {{ $stats['workCutting'] ?? 0 }} ·
                                S {{ $stats['workStitching'] ?? 0 }} ·
                                Ch {{ $stats['workChecking'] ?? 0 }}
                            </small>
                        </div>
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
            </div>

            <div class="white_card sale-panel mb-3">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('sales.index') }}" class="row g-2 align-items-end">
                        <div class="col-md-6 col-lg-2">
                            <label class="form-label sale-label" for="sku">Search by SKU</label>
                            <input type="text" name="sku" id="sku" class="form-control"
                                   value="{{ $sku ?? request('sku') }}" placeholder="e.g. DC-12">
                        </div>
                        <div class="col-md-6 col-lg-2">
                            <label class="form-label sale-label" for="airway">Airway number</label>
                            <input type="text" name="airway" id="airway" class="form-control"
                                   value="{{ $airway ?? request('airway') }}" placeholder="Track / airway no">
                        </div>
                        <div class="col-md-3 col-lg-2">
                            <label class="form-label sale-label" for="status">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
                                <option value="Inprocessing" {{ ($status ?? '') === 'Inprocessing' ? 'selected' : '' }}>Inprocessing</option>
                                <option value="Completed" {{ ($status ?? '') === 'Completed' ? 'selected' : '' }}>Completed</option>
                                <option value="Shipment" {{ ($status ?? '') === 'Shipment' ? 'selected' : '' }}>Shipment</option>
                                @if(auth()->user()->user_type == 1)
                                    <option value="Delivered" {{ ($status ?? '') === 'Delivered' ? 'selected' : '' }}>Delivered</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3 col-lg-2">
                            <label class="form-label sale-label" for="from_date">From date</label>
                            <input type="date" name="from_date" id="from_date" class="form-control"
                                   value="{{ $fromDate }}">
                        </div>
                        <div class="col-md-3 col-lg-2">
                            <label class="form-label sale-label" for="to_date">To date</label>
                            <input type="date" name="to_date" id="to_date" class="form-control"
                                   value="{{ $toDate }}">
                        </div>
                        <div class="col-md-3 col-lg-2">
                            <label class="form-label sale-label" for="customSearchDataTable">Quick filter</label>
                            <input type="text" id="customSearchDataTable" class="form-control" placeholder="Bill / customer / airway">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-dark">Filter</button>
                        </div>
                        @if(($sku ?? request('sku')) || ($airway ?? request('airway')) || (($status ?? 'all') !== 'all') || $fromDate || $toDate)
                            <div class="col-auto">
                                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Clear</a>
                            </div>
                        @endif
                        <div class="col-auto ms-auto">
                            <a href="{{ route('sales.create') }}" class="btn btn-primary">Add New Sale</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="white_card sale-panel">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <h4 class="sale-panel-title mb-0">All Sales</h4>
                            <p class="sale-panel-sub mb-0">{{ $totalData->count() }} invoices listed</p>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table sale-table lms_table_active mb-0">
                            <thead>
                                <tr>
                                    <th>Sr#</th>
                                    <th>Bill</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Work Stage</th>
                                    <th>
                                        Net Total
                                        <button type="button" class="sale-convert-th" id="ksaConvertThBtn" title="Convert to KSA Riyal" onclick="event.preventDefault(); event.stopPropagation();">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                    </th>
                                    <th>Created By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($totalData as $key => $data)
                                    @php
                                        $wo = $data->workOrder;
                                        $stage = $wo->current_stage ?? null;
                                        $stageClass = match ($stage) {
                                            'cutter' => 'sale-tag-cutter',
                                            'stitcher' => 'sale-tag-stitcher',
                                            'checker' => 'sale-tag-checker',
                                            'work_completed' => 'sale-tag-done',
                                            'cutter_returned', 'stitcher_returned', 'checker_returned' => 'sale-tag-returned',
                                            default => 'sale-tag-muted',
                                        };
                                        $stageLabel = $wo?->stageLabelWithWorker() ?? 'Not Assigned';
                                        $isReturned = in_array($stage, ['cutter_returned', 'stitcher_returned', 'checker_returned'], true);
                                        $canAssignCutter = !$wo || in_array($stage, ['pending_assign', 'cutter'], true) || $isReturned;
                                        $canAssignStitcher = $wo && (in_array($stage, ['cutter', 'stitcher'], true) || $isReturned);
                                        $canAssignChecker = $wo && (in_array($stage, ['stitcher', 'checker'], true) || $isReturned);
                                        $canReturn = $wo && in_array($stage, ['cutter', 'stitcher', 'checker'], true);
                                        $returnHint = match ($stage) {
                                            'stitcher' => 'Send this job back to the cutter.',
                                            'checker' => 'Send this job back to the stitcher.',
                                            default => 'Take this job back. You can assign a cutter, stitcher, or checker again.',
                                        };
                                        $createdName = $data->createdByUser->name
                                            ?? optional($data->createdBy)->name
                                            ?? ($data->created_by ? ('User #'.$data->created_by) : '-');
                                        $shipment = $data->shipments->first();
                                        $airwayNumber = $shipment->shipment_number ?? '';
                                    @endphp
                                    <tr>
                                        <td class="text-muted" data-order="{{ $data->id }}">{{ $key + 1 }}</td>
                                        <td data-order="{{ $data->id }}">
                                            <div class="sale-bill">{{ $data->bill_no }}</div>
                                            @if($airwayNumber !== '')
                                                <div class="sale-airway">{{ $airwayNumber }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="sale-customer">{{ $data->customer ? $data->customer->name : '-' }}</div>
                                        </td>
                                        <td data-order="{{ $data->id }}">{{ $data->date ? date('d M Y', strtotime($data->date)) : '-' }}</td>
                                        <td>
                                            @auth
                                                @if(auth()->user()->user_type == 1 || $data->status !== 'Delivered')
                                                    <select name="status"
                                                            class="form-select form-select-sm statusSelect sale-status-select"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-current-status="{{ $data->status }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-customer-name="{{ $data->customer->name ?? '' }}"
                                                            data-invoice-total="{{ $data->invoiceTotal() }}"
                                                            data-converted-total="{{ $data->convertedInvoiceTotal() ?? '' }}"
                                                            data-ksa-rate="{{ $data->ksa_rate ?? '' }}"
                                                            data-airway="{{ $shipment->shipment_number ?? '' }}"
                                                            data-shipment-date="{{ optional($shipment?->shipment_date)->format('Y-m-d') }}">
                                                        <option value="Inprocessing" {{ $data->status == 'Inprocessing' ? 'selected' : '' }}>Inprocessing</option>
                                                        <option value="Completed" {{ $data->status == 'Completed' ? 'selected' : '' }}>Completed</option>
                                                        <option value="Shipment" {{ $data->status == 'Shipment' ? 'selected' : '' }}>Shipment</option>
                                                        @if(auth()->user()->user_type == 1)
                                                            <option value="Delivered" {{ $data->status == 'Delivered' ? 'selected' : '' }}>Delivered</option>
                                                        @endif
                                                    </select>
                                                @else
                                                    <span class="sale-tag sale-tag-done">
                                                        {{ $data->status }}
                                                    </span>
                                                @endif
                                            @else
                                                <span class="sale-tag {{ in_array($data->status, ['Completed', 'Delivered'], true) ? 'sale-tag-done' : ($data->status == 'Shipment' ? 'sale-tag-checker' : 'sale-tag-warn') }}">
                                                    {{ $data->status }}
                                                </span>
                                            @endauth
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                @if($wo)
                                                    <button type="button"
                                                            class="sale-tag {{ $stageClass }} workTimelineBtn border-0"
                                                            data-sale-id="{{ $data->id }}"
                                                            title="{{ $isReturned ? 'View return comment and date' : 'View work flow' }}">
                                                        {{ $stageLabel }}
                                                    </button>
                                                @else
                                                    <span class="sale-tag sale-tag-muted">Not Assigned</span>
                                                @endif
                                                @if(auth()->user()->user_type == 1 && $canAssignCutter)
                                                    <button type="button"
                                                            class="btn btn-sm sale-assign-btn assignWorkerBtn"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-role="cutter"
                                                            data-user-id="{{ $wo->cutter_id ?? '' }}"
                                                            data-hint="This job will go to the selected cutter.">
                                                        Assign Cutter
                                                    </button>
                                                @endif
                                                @if(auth()->user()->user_type == 1 && $canAssignStitcher)
                                                    <button type="button"
                                                            class="btn btn-sm sale-assign-btn assignWorkerBtn"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-role="stitcher"
                                                            data-user-id="{{ $wo->stitcher_id ?? '' }}"
                                                            data-hint="This job will go to the selected stitcher.">
                                                        Assign Stitcher
                                                    </button>
                                                @endif
                                                @if(auth()->user()->user_type == 1 && $canAssignChecker)
                                                    <button type="button"
                                                            class="btn btn-sm sale-assign-btn assignWorkerBtn"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-role="checker"
                                                            data-user-id="{{ $wo->checker_id ?? '' }}"
                                                            data-hint="This job will go to the selected checker.">
                                                        Assign Checker
                                                    </button>
                                                @endif
                                                @if(auth()->user()->user_type == 1 && $canReturn)
                                                    <button type="button"
                                                            class="btn btn-sm sale-return-btn returnWorkBtn"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-hint="{{ $returnHint }}">
                                                        {{ $stage === 'stitcher' ? 'Return to Cutter' : ($stage === 'checker' ? 'Return to Stitcher' : 'Return') }}
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        <td data-order="{{ $data->invoiceTotal() }}">
                                            <div class="sale-amount-wrap">
                                                <strong class="sale-amount" data-amount="{{ $data->invoiceTotal() }}">{{ number_format($data->invoiceTotal(), 2) }}</strong>
                                                @if(auth()->user()->user_type == 1)
                                                    <button type="button"
                                                            class="sale-row-convert-btn"
                                                            title="Convert and save KSA price"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-invoice-total="{{ $data->invoiceTotal() }}"
                                                            data-ksa-rate="{{ $data->ksa_rate ?? '' }}"
                                                            data-converted-total="{{ $data->convertedInvoiceTotal() ?? '' }}">
                                                        <i class="fas fa-exchange-alt"></i>
                                                    </button>
                                                @endif
                                            </div>
                                            @if($data->convertedInvoiceTotal() !== null)
                                                <div class="sale-converted-price">{{ number_format($data->convertedInvoiceTotal(), 2) }} SAR</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="sale-created">{{ $createdName }}</span>
                                        </td>
                                        <td>
                                            <div class="sale-actions">
                                                <a href="{{ route('sales.print', $data->id) }}" class="sale-act sale-act-print" target="_blank" title="Print Invoice">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                                <a href="{{ route('sales.sizes', $data->id) }}" class="sale-act sale-act-sizes" target="_blank" title="Print Size Sheet">
                                                    <i class="fa fa-ruler-combined"></i>
                                                </a>
                                                <button type="button"
                                                        class="sale-act sale-act-eye previewStockImagesBtn"
                                                        data-sale-id="{{ $data->id }}"
                                                        data-bill-no="{{ $data->bill_no }}"
                                                        title="Stock images">
                                                    <i class="fa fa-eye"></i>
                                                </button>
                                                <button type="button"
                                                        class="sale-act sale-act-flow workTimelineBtn"
                                                        data-sale-id="{{ $data->id }}"
                                                        title="Work flow">
                                                    <i class="fa fa-tasks"></i>
                                                </button>
                                                @auth
                                                    @if(auth()->user()->user_type == 1)
                                                        <a href="{{ route('sales.edit', $data->id) }}" class="sale-act sale-act-edit" title="Edit">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                    @endif
                                                @endauth
                                                <a href="{{ route('sales.uploadImages', $data->id) }}" class="sale-act sale-act-img" title="Upload images">
                                                    <i class="fa fa-image"></i>
                                                </a>
                                                @auth
                                                    @if(auth()->user()->user_type == 1 && $data->status == 'Inprocessing')
                                                        <a type="button"
                                                           class="sale-act sale-act-del modalDeleteButton"
                                                           data-form-action="{{ url('sales/'.$data->id) }}"
                                                           data-bs-toggle="modal"
                                                           data-bs-target="#confirmDeleteModal1"
                                                           title="Delete">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    @endif
                                                @endauth
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">No sales found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="confirmDeleteModal1" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this sale? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form id="deleteForm" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- KSA converter popup: view-only, not saved -->
    <div class="modal fade" id="ksaConvertModal" tabindex="-1" aria-labelledby="ksaConvertModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content sale-convert-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="ksaConvertModalLabel">KSA Riyal Converter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">Enter today’s KSA rate. This only changes the amounts on this screen. Nothing is saved.</p>
                    <label class="form-label" for="ksaRateInput">1 SAR equals</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="ksaRateInput" min="0.0001" step="0.0001" placeholder="e.g. 74.50">
                        <span class="input-group-text">current price</span>
                    </div>
                    <div class="form-text">Example: if 1 SAR = 74.50, a net total of 745.00 becomes 10.00 SAR.</div>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="ksaRateError">Enter a valid KSA rate greater than 0.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="ksaShowOriginalBtn">Show original</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="ksaApplyRateBtn">Convert</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Per-sale KSA converter: saved in backend -->
    <div class="modal fade" id="saleConvertModal" tabindex="-1" aria-labelledby="saleConvertModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content sale-convert-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="saleConvertModalLabel">Convert Sale Price</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="saleConvertForm">
                    @csrf
                    <div class="modal-body">
                        <p class="mb-2"><strong id="saleConvertBill">Invoice</strong></p>
                        <div class="mb-3">
                            <label class="form-label">Net Total</label>
                            <input type="text" class="form-control" id="saleConvertOriginal" readonly>
                        </div>
                        <label class="form-label" for="saleConvertRate">1 SAR equals</label>
                        <div class="input-group mb-2">
                            <input type="number" class="form-control" id="saleConvertRate" name="ksa_rate" min="0.0001" step="0.0001" required placeholder="e.g. 74.50">
                            <span class="input-group-text">current price</span>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Converted Price</label>
                            <input type="text" class="form-control" id="saleConvertResult" readonly>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Convert & Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Complete Invoice Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">Complete Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="paymentForm" action="{{ route('sale.status.change') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="saleId" id="paymentSaleId">
                    <input type="hidden" name="status" value="Completed">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Invoice</label>
                            <input type="text" class="form-control" id="paymentBillNo" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Net Total</label>
                            <input type="text" class="form-control" id="paymentOriginalTotal" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="paymentKsaRate">Convert (1 SAR equals)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="paymentKsaRate" name="ksa_rate" min="0.0001" step="0.0001" placeholder="e.g. 74.50">
                                <button type="button" class="btn btn-outline-secondary" id="paymentConvertBtn">Convert</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Converted Price</label>
                            <input type="text" class="form-control" id="paymentConvertedTotal" readonly>
                        </div>
                        <div class="mb-0">
                            <label for="complete_images" class="form-label">Images <span class="text-muted">(optional)</span></label>
                            <input type="file" class="form-control" id="complete_images" name="images[]" accept="image/jpeg,image/png,image/jpg,image/gif" multiple>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Complete Invoice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Shipment Modal -->
    <div class="modal fade" id="shipmentStatusModal" tabindex="-1" aria-labelledby="shipmentStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="shipmentStatusModalLabel">Create Shipment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="shipmentStatusForm" action="{{ route('sale.status.change') }}" method="POST">
                    @csrf
                    <input type="hidden" name="saleId" id="shipmentSaleId">
                    <input type="hidden" name="status" value="Shipment">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Invoice</label>
                            <input type="text" class="form-control" id="shipmentBillNo" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Customer</label>
                            <input type="text" class="form-control" id="shipmentCustomerName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="airway_number">Airway Number</label>
                            <select class="form-select" id="airway_number" name="airway_number" required>
                                <option value="">Search airway number</option>
                                @foreach(($airways ?? []) as $airwayOption)
                                    <option value="{{ $airwayOption->airway_number }}">{{ $airwayOption->airway_number }}</option>
                                @endforeach
                            </select>
                            @if(($airways ?? collect())->isEmpty())
                                <small class="text-muted">No airway numbers yet. <a href="{{ route('airways.create') }}">Add airway</a></small>
                            @endif
                        </div>
                        <div class="mb-0">
                            <label class="form-label" for="shipment_date">Date</label>
                            <input type="date" class="form-control" id="shipment_date" name="shipment_date" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Shipment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(auth()->user()->user_type == 1)
    <!-- Delivered / Cash Received Modal -->
    <div class="modal fade" id="deliveredModal" tabindex="-1" aria-labelledby="deliveredModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deliveredModalLabel">Delivered</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="deliveredForm" action="{{ route('sale.status.change') }}" method="POST">
                    @csrf
                    <input type="hidden" name="saleId" id="deliveredSaleId">
                    <input type="hidden" name="status" value="Delivered">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Invoice</label>
                            <input type="text" class="form-control" id="deliveredBillNo" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Net Total</label>
                            <input type="text" class="form-control" id="deliveredOriginalTotal" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Converted Price</label>
                            <input type="text" class="form-control" id="deliveredConvertedTotal" readonly>
                        </div>
                        <div class="mb-0">
                            <label for="delivered_cash_received" class="form-label" id="deliveredCashLabel">Cash Received</label>
                            <input type="number" class="form-control" id="delivered_cash_received" name="cash_received" value="0" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Delivery</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Stock Images Preview Modal -->
    <div class="modal fade" id="stockImagesPreviewModal" tabindex="-1" aria-labelledby="stockImagesPreviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="stockImagesPreviewModalLabel">Stock Images</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="stockImagesPreviewBody">
                    <div class="text-center py-4 text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Work Timeline Modal -->
    <div class="modal fade" id="workTimelineModal" tabindex="-1" aria-labelledby="workTimelineTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-lg-down work-flow-dialog">
            <div class="modal-content work-flow-modal">
                <div class="modal-header work-flow-header">
                    <div class="work-flow-heading">
                        <span class="work-flow-icon"><i class="fas fa-route"></i></span>
                        <div>
                            <span class="work-flow-eyebrow">Production tracking</span>
                            <h5 class="modal-title" id="workTimelineTitle">Work Flow</h5>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="workTimelineBody">
                    <div class="work-flow-loading"><span class="spinner-border spinner-border-sm" role="status"></span> Loading work flow...</div>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="workAssigneeOptions">@json($workerOptions ?? [])</script>

    <!-- Assign Worker Modal -->
    <div class="modal fade" id="assignWorkerModal" tabindex="-1" aria-labelledby="assignWorkerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form id="assignWorkerForm" method="POST">
                    @csrf
                    <input type="hidden" name="role" id="assign_role">
                    <div class="modal-header">
                        <h5 class="modal-title" id="assignWorkerModalLabel">Assign Worker</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2" id="assignWorkerBillNo"></p>
                        <p class="text-muted small mb-3" id="assignWorkerHint"></p>
                        <label class="form-label" for="assign_user_id" id="assignWorkerUserLabel">Worker</label>
                        <select name="user_id" id="assign_user_id" class="form-control" required>
                            <option value="">Select person</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Assign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Return Work Modal -->
    <div class="modal fade" id="returnWorkModal" tabindex="-1" aria-labelledby="returnWorkModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form id="returnWorkForm" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="returnWorkModalLabel">Return Job</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2" id="returnWorkBillNo"></p>
                        <p class="text-muted small mb-3" id="returnWorkHint"></p>
                        <label class="form-label" for="return_work_notes">Return comment</label>
                        <textarea name="notes" id="return_work_notes" class="form-control" rows="3" maxlength="1000" required placeholder="Why is this job being returned?"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Return</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .sale-kpi {
            border-radius: 14px;
            padding: 18px;
            min-height: 110px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #fff;
            box-shadow: 0 8px 20px rgba(44,42,38,.08);
        }
        .sale-kpi span {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .04em;
            opacity: .85;
            margin-bottom: 6px;
        }
        .sale-kpi h4 {
            margin: 0;
            color: #fff;
            font-size: 28px;
            font-weight: 700;
            line-height: 1.1;
        }
        .sale-kpi small {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            color: rgba(255,255,255,.78);
        }
        .sale-kpi i {
            font-size: 22px;
            opacity: .85;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.2);
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sale-kpi-ink { background: linear-gradient(135deg, #2c2a26 0%, #4a453c 100%); }
        .sale-kpi-warn { background: linear-gradient(135deg, #9a3412 0%, #ea580c 100%); }
        .sale-kpi-ok { background: linear-gradient(135deg, #166534 0%, #16a34a 100%); }
        .sale-kpi-gold { background: linear-gradient(135deg, #3f3b35 0%, #c2a15a 100%); }

        .sale-panel {
            border: 1px solid #e6e3dc !important;
            border-radius: 14px !important;
            box-shadow: 0 1px 2px rgba(44,42,38,.04) !important;
        }
        .sale-panel-title {
            font-size: 16px;
            font-weight: 700;
            color: #2c2a26;
        }
        .sale-panel-sub {
            font-size: 12px;
            color: #6f6a63;
        }
        .sale-label {
            font-size: 12px;
            color: #6f6a63;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .sale-table thead th {
            background: #f8f7f4 !important;
            color: #6f6a63 !important;
            font-size: 11px !important;
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 1px solid #e6e3dc !important;
            white-space: nowrap;
            padding: 12px 10px !important;
        }
        .sale-table tbody td {
            border-color: #eeebe4 !important;
            vertical-align: middle;
            font-size: 13px;
            color: #2c2a26;
            padding: 14px 10px !important;
        }
        .sale-table tbody tr:hover {
            background: #fbfaf7;
        }
        .sale-bill {
            font-weight: 700;
            color: #2c2a26;
        }
        .sale-airway {
            margin-top: 2px;
            color: #6f6a63;
            font-size: 11px;
            font-weight: 600;
        }
        .sale-customer {
            font-weight: 600;
        }
        .sale-amount {
            font-size: 14px;
            color: #2c2a26;
        }
        .sale-amount-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .sale-row-convert-btn {
            width: 28px;
            height: 28px;
            border: 1px solid #d8d3c8;
            border-radius: 8px;
            background: #fff;
            color: #2c2a26;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }
        .sale-converted-price {
            margin-top: 4px;
            font-size: 12px;
            font-weight: 700;
            color: #0f5248;
        }
        .sale-amount.is-ksa {
            color: #0f5248;
        }
        .sale-convert-btn,
        .sale-convert-th {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid rgba(255,255,255,.35);
            background: rgba(255,255,255,.08);
            color: #fff;
            border-radius: 10px;
            min-width: 42px;
            height: 42px;
            padding: 0 12px;
            font-weight: 700;
        }
        .sale-convert-th {
            min-width: 24px;
            height: 24px;
            padding: 0;
            margin-left: 6px;
            border-color: #d8d3c8;
            background: #fff;
            color: #2c2a26;
            vertical-align: middle;
        }
        .sale-convert-btn.is-active,
        .sale-convert-th.is-active {
            background: #c2a15a;
            border-color: #c2a15a;
            color: #1f1d1a;
        }
        .sale-convert-modal .modal-header {
            background: #2c2a26;
            color: #fff;
        }
        .sale-convert-modal .btn-close { filter: invert(1); }
        .sale-created {
            color: #6f6a63;
            font-size: 12px;
        }
        .sale-status-select {
            min-width: 140px;
            border-radius: 8px;
            border-color: #e6e3dc;
            font-size: 12px;
        }

        .sale-tag {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .02em;
            white-space: nowrap;
            cursor: pointer;
        }
        .sale-tag-warn { background: #fff7ed; color: #b45309; }
        .sale-tag-done { background: #ecfdf3; color: #067647; }
        .sale-tag-cutter { background: #fff1de; color: #7a4208; }
        .sale-tag-stitcher { background: #e5f7f4; color: #0f5248; }
        .sale-tag-checker { background: #eaf1ff; color: #1a3f9c; }
        .sale-tag-returned { background: #fdecea; color: #b42318; }
        .sale-tag-muted { background: #f3f1ec; color: #6f6a63; }
        .sale-assign-btn {
            border: 1px solid #ddd5c6;
            background: #fff;
            color: #2c2a26;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
        }
        .sale-assign-btn:hover {
            background: #2c2a26;
            color: #fff;
            border-color: #2c2a26;
        }
        .sale-return-btn {
            border: 1px solid #f3c7c3;
            background: #fff8f7;
            color: #b42318;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
        }
        .sale-return-btn:hover {
            background: #b42318;
            color: #fff;
            border-color: #b42318;
        }

        .sale-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .sale-act {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: #fff;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
        }
        .sale-act:hover { opacity: .9; color: #fff; }
        .sale-act-print { background: #2c2a26; }
        .sale-act-sizes { background: #6b4423; }
        .sale-act-eye { background: #5b6472; }
        .sale-act-flow { background: #c2a15a; }
        .sale-act-edit { background: #3f3b35; }
        .sale-act-img { background: #0f766e; }
        .sale-act-del { background: #b42318; }

        .stock-preview-item {
            border: 1px solid #e6e3dc;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 14px;
        }
        .stock-preview-item h6 {
            margin: 0 0 4px;
            font-weight: 700;
        }
        .stock-preview-meta {
            color: #6f6a63;
            font-size: 12px;
            margin-bottom: 10px;
        }
        .stock-preview-images {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .stock-preview-images a { display: block; }
        .stock-preview-images img {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 3px;
            background: #fff;
        }
        .stock-preview-empty {
            color: #999;
            font-size: 13px;
        }
        .work-flow-dialog { max-width: 1080px; }
        .work-flow-modal {
            overflow: hidden;
            border: 0;
            border-radius: 20px;
            box-shadow: 0 24px 80px rgba(34, 30, 22, .24);
        }
        .work-flow-header {
            padding: 22px 26px;
            border: 0;
            color: #fff;
            background: linear-gradient(120deg, #24231f, #395c52);
        }
        .work-flow-heading { display: flex; align-items: center; gap: 14px; }
        .work-flow-icon {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            color: #f7d986;
            background: rgba(255,255,255,.13);
            font-size: 18px;
        }
        .work-flow-eyebrow {
            display: block;
            margin-bottom: 2px;
            color: rgba(255,255,255,.68);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .work-flow-header .modal-title { color: #fff; font-size: 20px; font-weight: 750; }
        .work-flow-header .btn-close { filter: invert(1); opacity: .8; }
        .work-flow-modal .modal-body { padding: 24px 26px; background: #f7f6f2; }
        .work-flow-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 180px;
            color: #77736b;
        }
        .workflow-overview {
            display: grid;
            grid-template-columns: minmax(220px, 1.2fr) minmax(180px, .8fr);
            gap: 18px;
            margin-bottom: 20px;
            padding: 22px;
            border: 1px solid #e8e3d8;
            border-radius: 16px;
            background: linear-gradient(120deg, #fff, #f8f4e9);
        }
        .workflow-overview-label, .workflow-section-label {
            color: #8a8171;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .workflow-customer { margin: 4px 0 14px; color: #292720; font-size: 19px; font-weight: 750; }
        .workflow-stage {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 999px;
            color: #15574b;
            background: #e4f3ec;
            font-size: 12px;
            font-weight: 750;
        }
        .workflow-team {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            align-content: center;
        }
        .workflow-person {
            padding: 11px 12px;
            border: 1px solid #ece8df;
            border-radius: 12px;
            background: rgba(255,255,255,.8);
        }
        .workflow-person span { display: block; margin-bottom: 3px; color: #898478; font-size: 10px; font-weight: 750; text-transform: uppercase; }
        .workflow-person strong { display: block; overflow-wrap: anywhere; color: #353229; font-size: 12px; }
        .workflow-section { margin: 20px 0 10px; color: #343128; font-size: 14px; font-weight: 800; }
        .workflow-size-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 9px;
        }
        .workflow-size {
            padding: 11px 13px;
            border: 1px solid #e9e4d9;
            border-radius: 12px;
            background: #fff;
        }
        .workflow-size span { display: block; margin-bottom: 3px; color: #898478; font-size: 10px; font-weight: 750; text-transform: uppercase; }
        .workflow-size strong { color: #2e2b24; font-size: 16px; }
        .workflow-empty {
            padding: 15px;
            border: 1px dashed #d8d1c4;
            border-radius: 12px;
            color: #817a6e;
            background: rgba(255,255,255,.65);
            font-size: 13px;
        }
        .workflow-log-list { display: grid; gap: 12px; }
        .workflow-log {
            position: relative;
            padding: 16px 18px;
            border: 1px solid #e9e5dc;
            border-left: 4px solid #c2a15a;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 3px 12px rgba(46, 40, 28, .035);
        }
        .workflow-log-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .workflow-log-title { margin: 0; color: #302e28; font-size: 13px; font-weight: 800; }
        .workflow-log-status {
            flex: 0 0 auto;
            padding: 4px 9px;
            border-radius: 999px;
            color: #716447;
            background: #f4f0e5;
            font-size: 10px;
            font-weight: 750;
            text-transform: uppercase;
        }
        .workflow-log-meta { margin-top: 7px; color: #77736b; font-size: 11px; }
        .workflow-log-notes {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 9px;
            color: #514d44;
            background: #f8f7f4;
            font-size: 12px;
            white-space: pre-wrap;
        }
        .workflow-log .stock-preview-images { margin-top: 12px; }
        .workflow-log .stock-preview-images img { width: 84px; height: 84px; border-radius: 10px; }
        @media (max-width: 991.98px) {
            .work-flow-dialog.modal-fullscreen-lg-down {
                height: 100vh;
                height: 100dvh;
            }
            .work-flow-dialog.modal-fullscreen-lg-down .work-flow-modal {
                height: 100vh;
                height: 100dvh;
                max-height: 100vh;
                max-height: 100dvh;
                border-radius: 0;
            }
            .work-flow-header { padding: 17px 18px; }
            .work-flow-modal .modal-body {
                min-height: 0;
                padding: 16px;
                overscroll-behavior: contain;
                -webkit-overflow-scrolling: touch;
            }
            .workflow-overview { grid-template-columns: 1fr; padding: 17px; }
            .workflow-team { grid-template-columns: 1fr; }
            .workflow-log-top { align-items: flex-start; }
            .workflow-log-title { overflow-wrap: anywhere; }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.modalDeleteButton');
            const deleteForm = document.getElementById('deleteForm');

            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const formAction = this.getAttribute('data-form-action');
                    deleteForm.action = formAction;
                });
            });

            ['workTimelineModal', 'assignWorkerModal', 'returnWorkModal', 'stockImagesPreviewModal', 'ksaConvertModal', 'saleConvertModal', 'paymentModal', 'shipmentStatusModal', 'deliveredModal'].forEach(function (modalId) {
                const modal = document.getElementById(modalId);
                if (modal && modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            });

            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#airway_number').select2({
                    placeholder: 'Search airway number',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: jQuery('#shipmentStatusModal'),
                });
            }

            if (window.jQuery && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable('.sale-table')) {
                jQuery('.sale-table').DataTable().order([[0, 'desc']]).draw();
            }

            (function initKsaConverter() {
                const modalEl = document.getElementById('ksaConvertModal');
                if (!modalEl || typeof bootstrap === 'undefined') return;

                const modal = new bootstrap.Modal(modalEl);
                const rateInput = document.getElementById('ksaRateInput');
                const errorEl = document.getElementById('ksaRateError');
                const convertButtons = [
                    document.getElementById('ksaConvertBtn'),
                    document.getElementById('ksaConvertThBtn'),
                ].filter(Boolean);
                let activeRate = null;

                function formatAmount(value) {
                    return Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }

                function eachAmountNode(callback) {
                    document.querySelectorAll('.sale-amount[data-amount]').forEach(callback);
                    const kpi = document.getElementById('salesNetTotalKpi');
                    if (kpi) callback(kpi);
                }

                function setConverted(rate) {
                    activeRate = rate;
                    eachAmountNode(function (node) {
                        const original = parseFloat(node.getAttribute('data-amount') || '0');
                        const converted = original / rate;
                        if (node.id === 'salesNetTotalKpi') {
                            node.textContent = formatAmount(converted) + ' SAR net total';
                        } else {
                            node.textContent = formatAmount(converted) + ' SAR';
                            node.classList.add('is-ksa');
                        }
                    });
                    convertButtons.forEach(function (btn) { btn.classList.add('is-active'); });
                }

                function setOriginal() {
                    activeRate = null;
                    eachAmountNode(function (node) {
                        const original = parseFloat(node.getAttribute('data-amount') || '0');
                        if (node.id === 'salesNetTotalKpi') {
                            node.textContent = formatAmount(original) + ' net total';
                        } else {
                            node.textContent = formatAmount(original);
                            node.classList.remove('is-ksa');
                        }
                    });
                    convertButtons.forEach(function (btn) { btn.classList.remove('is-active'); });
                }

                function openConverter(event) {
                    if (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        event.stopImmediatePropagation();
                    }
                    errorEl.classList.add('d-none');
                    if (activeRate) rateInput.value = activeRate;
                    modal.show();
                    setTimeout(function () { rateInput.focus(); }, 200);
                }

                document.addEventListener('click', function (event) {
                    const btn = event.target instanceof Element ? event.target.closest('#ksaConvertBtn, #ksaConvertThBtn, .sale-convert-th') : null;
                    if (!btn) return;
                    openConverter(event);
                }, true);

                document.addEventListener('mousedown', function (event) {
                    const btn = event.target instanceof Element ? event.target.closest('#ksaConvertThBtn, .sale-convert-th') : null;
                    if (!btn) return;
                    event.stopPropagation();
                }, true);

                document.getElementById('ksaApplyRateBtn').addEventListener('click', function () {
                    const rate = parseFloat(rateInput.value);
                    if (!rate || rate <= 0) {
                        errorEl.classList.remove('d-none');
                        return;
                    }
                    setConverted(rate);
                    modal.hide();
                });

                document.getElementById('ksaShowOriginalBtn').addEventListener('click', function () {
                    setOriginal();
                    modal.hide();
                });
            })();

            const timelineModalEl = document.getElementById('workTimelineModal');
            const timelineModal = timelineModalEl ? new bootstrap.Modal(timelineModalEl) : null;
            document.addEventListener('click', function (event) {
                const btn = event.target instanceof Element ? event.target.closest('.workTimelineBtn') : null;
                if (!btn) return;

                const saleId = btn.getAttribute('data-sale-id');
                document.getElementById('workTimelineTitle').textContent = 'Work Flow';
                document.getElementById('workTimelineBody').innerHTML = '<div class="work-flow-loading"><span class="spinner-border spinner-border-sm" role="status"></span> Loading work flow...</div>';
                timelineModal.show();

                fetch(`{{ url('/sales') }}/${saleId}/work-timeline`)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success) {
                            document.getElementById('workTimelineBody').innerHTML = '<div class="text-danger">Failed to load.</div>';
                            return;
                        }
                        document.getElementById('workTimelineTitle').textContent = 'Work Flow — ' + (data.bill_no || '');
                        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#039;'
                        })[char]);
                        let html = `<section class="workflow-overview">
                                <div>
                                    <div class="workflow-overview-label">Customer</div>
                                    <div class="workflow-customer">${escapeHtml(data.customer || '-')}</div>
                                    <span class="workflow-stage"><i class="fas fa-circle"></i>${escapeHtml(data.stage_label || 'Not Assigned')}</span>
                                </div>
                                <div class="workflow-team">
                                    <div class="workflow-person"><span>Cutter</span><strong>${escapeHtml(data.cutter || 'Not assigned')}</strong></div>
                                    <div class="workflow-person"><span>Stitcher</span><strong>${escapeHtml(data.stitcher || 'Not assigned')}</strong></div>
                                    <div class="workflow-person"><span>Checker</span><strong>${escapeHtml(data.checker || 'Not assigned')}</strong></div>
                                </div>
                        </section>`;

                        html += '<h6 class="workflow-section"><i class="fas fa-ruler-combined me-2"></i>Job Sizes</h6>';
                        if (data.sizes && data.sizes.length) {
                            html += '<div class="workflow-size-grid">';
                            html += data.sizes.map(size =>
                                `<div class="workflow-size"><span>${escapeHtml(size.label)}</span><strong>${escapeHtml(size.value)}</strong></div>`
                            ).join('');
                            html += '</div>';
                        } else {
                            html += '<div class="workflow-empty">No job sizes have been saved for this order yet.</div>';
                        }

                        html += '<h6 class="workflow-section"><i class="fas fa-stream me-2"></i>Work History</h6>';
                        if (!data.logs || !data.logs.length) {
                            html += '<div class="workflow-empty">No work activity has been recorded yet.</div>';
                        } else {
                            html += '<div class="workflow-log-list">';
                            data.logs.forEach(function (log) {
                                const stageName = escapeHtml((log.stage || 'work').replace(/_/g, ' '));
                                html += `<article class="workflow-log">
                                        <div class="workflow-log-top">
                                            <h6 class="workflow-log-title">${stageName} <span class="text-muted">· ${escapeHtml(log.user || '-')}</span></h6>
                                            <span class="workflow-log-status">${escapeHtml(log.status || 'updated')}</span>
                                        </div>
                                        <div class="workflow-log-meta">
                                            Price: ${log.price != null ? Number(log.price).toFixed(2) : '-'}
                                            ${log.completed_at ? ' · Completed ' + escapeHtml(log.completed_at) : ''}
                                        </div>`;
                                if (log.notes) html += `<div class="workflow-log-notes">${escapeHtml(log.notes)}</div>`;
                                if (log.images && log.images.length) {
                                    html += '<div class="stock-preview-images">';
                                    log.images.forEach(function (img) {
                                        const src = img.startsWith('http') ? img : ('{{ asset("") }}' + img.replace(/^\/+/, ''));
                                        const safeSrc = escapeHtml(src);
                                        html += `<a href="${safeSrc}" target="_blank" rel="noopener noreferrer"><img src="${safeSrc}" alt="Work photo"></a>`;
                                    });
                                    html += '</div>';
                                }
                                html += '</article>';
                            });
                            html += '</div>';
                        }
                        document.getElementById('workTimelineBody').innerHTML = html;
                    })
                    .catch(() => {
                        document.getElementById('workTimelineBody').innerHTML = '<div class="text-danger">Failed to load.</div>';
                    });
            });

            const assigneeOptionsEl = document.getElementById('workAssigneeOptions');
            const assigneeOptions = assigneeOptionsEl ? JSON.parse(assigneeOptionsEl.textContent || '{}') : {};
            const roleLabels = { cutter: 'Cutter', stitcher: 'Stitcher', checker: 'Checker' };
            const assignModalEl = document.getElementById('assignWorkerModal');
            const assignModal = assignModalEl ? new bootstrap.Modal(assignModalEl) : null;
            const assignForm = document.getElementById('assignWorkerForm');
            document.addEventListener('click', function (event) {
                const btn = event.target instanceof Element ? event.target.closest('.assignWorkerBtn') : null;
                if (!btn || !assignModal) return;

                const saleId = btn.getAttribute('data-sale-id');
                const billNo = btn.getAttribute('data-bill-no') || '';
                const role = btn.getAttribute('data-role') || 'cutter';
                const selectedId = btn.getAttribute('data-user-id') || '';
                const roleLabel = roleLabels[role] || 'Worker';
                document.getElementById('assignWorkerModalLabel').textContent = 'Assign ' + roleLabel;
                document.getElementById('assignWorkerUserLabel').textContent = roleLabel;
                document.getElementById('assignWorkerBillNo').textContent = billNo ? ('Bill: ' + billNo) : '';
                document.getElementById('assignWorkerHint').textContent = btn.getAttribute('data-hint') || '';
                document.getElementById('assign_role').value = role;
                assignForm.action = `{{ url('/sales') }}/${saleId}/assign-worker`;

                const select = document.getElementById('assign_user_id');
                select.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Select ' + roleLabel;
                select.appendChild(placeholder);
                (assigneeOptions[role] || []).forEach(function (person) {
                    const option = document.createElement('option');
                    option.value = person.id;
                    option.textContent = person.label;
                    if (String(person.id) === String(selectedId)) option.selected = true;
                    select.appendChild(option);
                });
                assignModal.show();
            });

            const returnModalEl = document.getElementById('returnWorkModal');
            const returnModal = returnModalEl ? new bootstrap.Modal(returnModalEl) : null;
            const returnForm = document.getElementById('returnWorkForm');
            document.addEventListener('click', function (event) {
                const btn = event.target instanceof Element ? event.target.closest('.returnWorkBtn') : null;
                if (!btn || !returnModal) return;

                const saleId = btn.getAttribute('data-sale-id');
                const billNo = btn.getAttribute('data-bill-no') || '';
                document.getElementById('returnWorkBillNo').textContent = billNo ? ('Bill: ' + billNo) : '';
                document.getElementById('returnWorkHint').textContent = btn.getAttribute('data-hint') || '';
                document.getElementById('return_work_notes').value = '';
                returnForm.action = `{{ url('/sales') }}/${saleId}/return-work`;
                returnModal.show();
            });

            const previewModalEl = document.getElementById('stockImagesPreviewModal');
            const previewBody = document.getElementById('stockImagesPreviewBody');
            const previewTitle = document.getElementById('stockImagesPreviewModalLabel');
            const previewModal = previewModalEl ? new bootstrap.Modal(previewModalEl) : null;

            document.addEventListener('click', function (event) {
                const button = event.target instanceof Element ? event.target.closest('.previewStockImagesBtn') : null;
                if (!button) return;

                const saleId = button.getAttribute('data-sale-id');
                const billNo = button.getAttribute('data-bill-no') || '';
                previewTitle.textContent = billNo ? ('Stock Images — ' + billNo) : 'Stock Images';
                previewBody.innerHTML = '<div class="text-center py-4 text-muted">Loading...</div>';
                previewModal.show();

                fetch(`{{ url('/sales/preview-stock-images') }}/${saleId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success || !data.items || data.items.length === 0) {
                            previewBody.innerHTML = '<div class="text-center py-4 text-muted">No products found on this invoice.</div>';
                            return;
                        }

                        let html = '';
                        data.items.forEach(function (item) {
                            html += '<div class="stock-preview-item">';
                            html += '<h6>' + (item.name || 'Product') + '</h6>';
                            html += '<div class="stock-preview-meta">SKU: ' + (item.sku || '-') +
                                (item.quantity ? (' | Qty: ' + item.quantity) : '') + '</div>';

                            if (item.images && item.images.length) {
                                html += '<div class="stock-preview-images">';
                                item.images.forEach(function (img) {
                                    const src = img.startsWith('http') ? img : ('{{ asset("") }}' + img.replace(/^\/+/, ''));
                                    html += `<a href="${src}" target="_blank"><img src="${src}" alt="${item.name || 'stock'}"></a>`;
                                });
                                html += '</div>';
                            } else {
                                html += '<div class="stock-preview-empty">No images for this stock item.</div>';
                            }
                            html += '</div>';
                        });

                        previewBody.innerHTML = html;
                    })
                    .catch(function () {
                        previewBody.innerHTML = '<div class="text-center py-4 text-danger">Failed to load images.</div>';
                    });
            });

            const saleConvertModalEl = document.getElementById('saleConvertModal');
            const saleConvertModal = saleConvertModalEl ? new bootstrap.Modal(saleConvertModalEl) : null;
            const saleConvertForm = document.getElementById('saleConvertForm');
            const saleConvertRate = document.getElementById('saleConvertRate');
            const saleConvertResult = document.getElementById('saleConvertResult');

            function updateSaleConvertPreview() {
                const original = parseFloat(document.getElementById('saleConvertOriginal').dataset.amount || '0');
                const rate = parseFloat(saleConvertRate.value);
                saleConvertResult.value = rate > 0 ? ((original / rate).toFixed(2) + ' SAR') : '';
            }

            document.addEventListener('click', function (event) {
                const btn = event.target instanceof Element ? event.target.closest('.sale-row-convert-btn') : null;
                if (!btn || !saleConvertModal) return;
                document.getElementById('saleConvertBill').textContent = btn.dataset.billNo || 'Invoice';
                document.getElementById('saleConvertOriginal').value = Number(btn.dataset.invoiceTotal || 0).toFixed(2);
                document.getElementById('saleConvertOriginal').dataset.amount = btn.dataset.invoiceTotal || '0';
                saleConvertRate.value = btn.dataset.ksaRate || '';
                saleConvertForm.action = '{{ url('/sales') }}/' + btn.dataset.saleId + '/convert-price';
                updateSaleConvertPreview();
                saleConvertModal.show();
            });

            if (saleConvertRate) {
                saleConvertRate.addEventListener('input', updateSaleConvertPreview);
            }

            const paymentKsaRate = document.getElementById('paymentKsaRate');
            const paymentOriginalTotal = document.getElementById('paymentOriginalTotal');
            const paymentConvertedTotal = document.getElementById('paymentConvertedTotal');

            function updateCompleteConvertPreview() {
                const original = parseFloat(paymentOriginalTotal.dataset.amount || '0');
                const rate = parseFloat(paymentKsaRate.value);
                paymentConvertedTotal.value = rate > 0 ? ((original / rate).toFixed(2) + ' SAR') : 'Not converted';
            }

            if (paymentKsaRate) {
                paymentKsaRate.addEventListener('input', updateCompleteConvertPreview);
            }
            const paymentConvertBtn = document.getElementById('paymentConvertBtn');
            if (paymentConvertBtn) {
                paymentConvertBtn.addEventListener('click', updateCompleteConvertPreview);
            }

            function restoreSaleStatus(saleId, currentStatus) {
                document.querySelectorAll('.statusSelect[data-sale-id="' + saleId + '"]').forEach(function (select) {
                    select.value = currentStatus;
                });
            }

            function restoreStatusOnClose(modalEl, saleId, currentStatus) {
                if (!modalEl) return;
                modalEl.addEventListener('hidden.bs.modal', function () {
                    restoreSaleStatus(saleId, currentStatus);
                }, { once: true });
            }

            function showSaleModal(modalId) {
                const modalEl = document.getElementById(modalId);
                if (!modalEl || typeof bootstrap === 'undefined') {
                    return null;
                }
                if (modalEl.parentElement !== document.body) {
                    document.body.appendChild(modalEl);
                }
                return {
                    el: modalEl,
                    instance: bootstrap.Modal.getOrCreateInstance(modalEl),
                };
            }

            document.addEventListener('change', function (event) {
                const select = event.target instanceof Element ? event.target.closest('.statusSelect') : null;
                if (!select) {
                    return;
                }

                const saleId = select.getAttribute('data-sale-id');
                const currentStatus = select.getAttribute('data-current-status');
                const newStatus = select.value;
                const invoiceTotal = parseFloat(select.getAttribute('data-invoice-total') || '0');
                const convertedTotal = select.getAttribute('data-converted-total');
                const billNo = select.getAttribute('data-bill-no') || '';

                if (newStatus === currentStatus) {
                    return;
                }

                if (newStatus === 'Completed') {
                    document.getElementById('paymentSaleId').value = saleId;
                    document.getElementById('paymentBillNo').value = billNo;
                    paymentOriginalTotal.value = invoiceTotal.toFixed(2);
                    paymentOriginalTotal.dataset.amount = String(invoiceTotal);
                    paymentKsaRate.value = select.getAttribute('data-ksa-rate') || '';
                    document.getElementById('complete_images').value = '';
                    updateCompleteConvertPreview();
                    if (!paymentKsaRate.value && convertedTotal) {
                        paymentConvertedTotal.value = Number(convertedTotal).toFixed(2) + ' SAR';
                    }
                    const paymentModal = showSaleModal('paymentModal');
                    if (!paymentModal) {
                        restoreSaleStatus(saleId, currentStatus);
                        return;
                    }
                    paymentModal.instance.show();
                    restoreStatusOnClose(paymentModal.el, saleId, currentStatus);
                } else if (newStatus === 'Shipment') {
                    document.getElementById('shipmentSaleId').value = saleId;
                    document.getElementById('shipmentBillNo').value = billNo;
                    document.getElementById('shipmentCustomerName').value = select.getAttribute('data-customer-name') || '';
                    const airwaySelect = document.getElementById('airway_number');
                    const currentAirway = select.getAttribute('data-airway') || '';
                    if (currentAirway && !Array.from(airwaySelect.options).some(option => option.value === currentAirway)) {
                        airwaySelect.add(new Option(currentAirway, currentAirway));
                    }
                    if (window.jQuery && jQuery.fn.select2) {
                        jQuery(airwaySelect).val(currentAirway).trigger('change');
                    } else {
                        airwaySelect.value = currentAirway;
                    }
                    const today = new Date();
                    const localDate = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
                    document.getElementById('shipment_date').value = select.getAttribute('data-shipment-date') || localDate;
                    const shipmentModal = showSaleModal('shipmentStatusModal');
                    if (!shipmentModal) {
                        restoreSaleStatus(saleId, currentStatus);
                        return;
                    }
                    shipmentModal.instance.show();
                    restoreStatusOnClose(shipmentModal.el, saleId, currentStatus);
                } else if (newStatus === 'Delivered') {
                    const deliveredSaleId = document.getElementById('deliveredSaleId');
                    if (!deliveredSaleId) {
                        restoreSaleStatus(saleId, currentStatus);
                        return;
                    }
                    deliveredSaleId.value = saleId;
                    document.getElementById('deliveredBillNo').value = billNo;
                    document.getElementById('deliveredOriginalTotal').value = invoiceTotal.toFixed(2);
                    if (convertedTotal) {
                        document.getElementById('deliveredConvertedTotal').value = Number(convertedTotal).toFixed(2) + ' SAR';
                        document.getElementById('deliveredCashLabel').textContent = 'Cash Received (SAR)';
                        document.getElementById('delivered_cash_received').value = Number(convertedTotal).toFixed(2);
                    } else {
                        document.getElementById('deliveredConvertedTotal').value = 'Not converted';
                        document.getElementById('deliveredCashLabel').textContent = 'Cash Received';
                        document.getElementById('delivered_cash_received').value = invoiceTotal.toFixed(2);
                    }
                    const deliveredModal = showSaleModal('deliveredModal');
                    if (!deliveredModal) {
                        restoreSaleStatus(saleId, currentStatus);
                        return;
                    }
                    deliveredModal.instance.show();
                    restoreStatusOnClose(deliveredModal.el, saleId, currentStatus);
                } else if (newStatus === 'Inprocessing') {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("sale.status.change") }}';
                    form.innerHTML = `
                        @csrf
                        <input type="hidden" name="saleId" value="${saleId}">
                        <input type="hidden" name="status" value="Inprocessing">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    </script>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endsection
