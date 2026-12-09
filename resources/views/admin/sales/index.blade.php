@extends('admin.layout.interface')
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
                        <a href="{{ route('sales.create') }}" class="btn_1">+ New Sale</a>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-xl-3">
                    <div class="sale-kpi sale-kpi-ink">
                        <div>
                            <span>Total Sales</span>
                            <h4>{{ number_format($stats['total'] ?? 0) }}</h4>
                            <small>{{ number_format($stats['netTotal'] ?? 0, 2) }} net total</small>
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
                        <div class="col-md-6 col-lg-4">
                            <label class="form-label sale-label" for="sku">Search by SKU</label>
                            <input type="text" name="sku" id="sku" class="form-control"
                                   value="{{ $sku ?? request('sku') }}" placeholder="e.g. DC-12">
                        </div>
                        <div class="col-md-3 col-lg-2">
                            <label class="form-label sale-label" for="customSearchDataTable">Quick filter</label>
                            <input type="text" id="customSearchDataTable" class="form-control" placeholder="Bill / customer">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-dark">Filter</button>
                        </div>
                        @if(($sku ?? request('sku')))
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
                                    <th>Net Total</th>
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
                                            default => 'sale-tag-muted',
                                        };
                                        $createdName = $data->createdByUser->name
                                            ?? optional($data->createdBy)->name
                                            ?? ($data->created_by ? ('User #'.$data->created_by) : '-');
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $key + 1 }}</td>
                                        <td>
                                            <div class="sale-bill">{{ $data->bill_no }}</div>
                                        </td>
                                        <td>
                                            <div class="sale-customer">{{ $data->customer ? $data->customer->name : '-' }}</div>
                                        </td>
                                        <td>{{ $data->date ? date('d M Y', strtotime($data->date)) : '-' }}</td>
                                        <td>
                                            @auth
                                                @if(auth()->user()->user_type == 1)
                                                    <select name="status"
                                                            class="form-select form-select-sm statusSelect sale-status-select"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-current-status="{{ $data->status }}">
                                                        <option value="Inprocessing" {{ $data->status == 'Inprocessing' ? 'selected' : '' }}>Inprocessing</option>
                                                        <option value="Completed" {{ $data->status == 'Completed' ? 'selected' : '' }}>Completed</option>
                                                    </select>
                                                @else
                                                    <span class="sale-tag {{ $data->status == 'Completed' ? 'sale-tag-done' : 'sale-tag-warn' }}">
                                                        {{ $data->status }}
                                                    </span>
                                                @endif
                                            @else
                                                <span class="sale-tag {{ $data->status == 'Completed' ? 'sale-tag-done' : 'sale-tag-warn' }}">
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
                                                            title="View work flow">
                                                        {{ $wo->stageLabel() }}
                                                    </button>
                                                @else
                                                    <span class="sale-tag sale-tag-muted">Not Assigned</span>
                                                @endif
                                                @if(!$wo || in_array($wo->current_stage, ['pending_assign', 'cutter'], true))
                                                    <button type="button"
                                                            class="btn btn-sm sale-assign-btn assignCutterBtn"
                                                            data-sale-id="{{ $data->id }}"
                                                            data-bill-no="{{ $data->bill_no }}"
                                                            data-cutter-id="{{ $wo->cutter_id ?? '' }}">
                                                        Assign Cutter
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <strong class="sale-amount">{{ number_format((float) $data->net_total, 2) }}</strong>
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
                                                <a href="{{ route('sales.edit', $data->id) }}" class="sale-act sale-act-edit" title="Edit">
                                                    <i class="fa fa-edit"></i>
                                                </a>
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

    <!-- Payment Modal for Completed Status -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">Add Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="paymentForm" action="{{ route('sale.status.change') }}" method="POST">
                    @csrf
                    <input type="hidden" name="saleId" id="paymentSaleId">
                    <input type="hidden" name="status" value="Completed">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="cash_received" class="form-label">Cash Received</label>
                            <input type="number" class="form-control" id="cash_received" name="cash_received" value="0" step="0.01" min="0">
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Complete Sale</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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
    <div class="modal fade" id="workTimelineModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="workTimelineTitle">Work Flow</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="workTimelineBody">
                    <div class="text-center py-4 text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Cutter Modal -->
    <div class="modal fade" id="assignCutterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="assignCutterForm" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Assign Cutter</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2" id="assignCutterBillNo"></p>
                        <label class="form-label" for="assign_cutter_id">Cutter</label>
                        <select name="cutter_id" id="assign_cutter_id" class="form-control" required>
                            <option value="">Select Cutter</option>
                            @foreach(($cutters ?? []) as $cutter)
                                <option value="{{ $cutter->id }}">{{ $cutter->name }}@if($cutter->phone) ({{ $cutter->phone }})@endif</option>
                            @endforeach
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
        .sale-customer {
            font-weight: 600;
        }
        .sale-amount {
            font-size: 14px;
            color: #2c2a26;
        }
        .sale-created {
            color: #6f6a63;
            font-size: 12px;
        }
        .sale-status-select {
            min-width: 130px;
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

            const timelineModalEl = document.getElementById('workTimelineModal');
            const timelineModal = timelineModalEl ? new bootstrap.Modal(timelineModalEl) : null;
            document.querySelectorAll('.workTimelineBtn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const saleId = this.getAttribute('data-sale-id');
                    document.getElementById('workTimelineTitle').textContent = 'Work Flow';
                    document.getElementById('workTimelineBody').innerHTML = '<div class="text-center py-4 text-muted">Loading...</div>';
                    timelineModal.show();

                    fetch(`{{ url('/sales') }}/${saleId}/work-timeline`)
                        .then(r => r.json())
                        .then(data => {
                            if (!data.success) {
                                document.getElementById('workTimelineBody').innerHTML = '<div class="text-danger">Failed to load.</div>';
                                return;
                            }
                            document.getElementById('workTimelineTitle').textContent = 'Work Flow — ' + (data.bill_no || '');
                            let html = `<p><strong>Customer:</strong> ${data.customer || '-'}<br>
                                <strong>Current Stage:</strong> ${data.stage_label || '-'}<br>
                                <strong>Cutter:</strong> ${data.cutter || '-'} |
                                <strong>Stitcher:</strong> ${data.stitcher || '-'} |
                                <strong>Checker:</strong> ${data.checker || '-'}</p>`;

                            if (!data.logs || !data.logs.length) {
                                html += '<div class="text-muted">No work logs yet.</div>';
                            } else {
                                data.logs.forEach(function (log) {
                                    html += `<div class="stock-preview-item">
                                        <h6>${(log.stage || '').toUpperCase()} — ${log.user || '-'} <small class="text-muted">(${log.status})</small></h6>
                                        <div class="stock-preview-meta">
                                            Price: ${log.price != null ? Number(log.price).toFixed(2) : '-'}
                                            ${log.completed_at ? ' | Done: ' + log.completed_at : ''}
                                        </div>`;
                                    if (log.notes) html += `<div>${log.notes}</div>`;
                                    if (log.images && log.images.length) {
                                        html += '<div class="stock-preview-images">';
                                        log.images.forEach(function (img) {
                                            const src = img.startsWith('http') ? img : ('{{ asset("") }}' + img.replace(/^\/+/, ''));
                                            html += `<a href="${src}" target="_blank"><img src="${src}" alt="work"></a>`;
                                        });
                                        html += '</div>';
                                    }
                                    html += '</div>';
                                });
                            }
                            document.getElementById('workTimelineBody').innerHTML = html;
                        })
                        .catch(() => {
                            document.getElementById('workTimelineBody').innerHTML = '<div class="text-danger">Failed to load.</div>';
                        });
                });
            });

            const assignModalEl = document.getElementById('assignCutterModal');
            const assignModal = assignModalEl ? new bootstrap.Modal(assignModalEl) : null;
            const assignForm = document.getElementById('assignCutterForm');
            document.querySelectorAll('.assignCutterBtn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const saleId = this.getAttribute('data-sale-id');
                    const billNo = this.getAttribute('data-bill-no') || '';
                    const cutterId = this.getAttribute('data-cutter-id') || '';
                    document.getElementById('assignCutterBillNo').textContent = billNo ? ('Bill: ' + billNo) : '';
                    assignForm.action = `{{ url('/sales') }}/${saleId}/assign-cutter`;
                    document.getElementById('assign_cutter_id').value = cutterId;
                    assignModal.show();
                });
            });

            const previewModalEl = document.getElementById('stockImagesPreviewModal');
            const previewBody = document.getElementById('stockImagesPreviewBody');
            const previewTitle = document.getElementById('stockImagesPreviewModalLabel');
            const previewModal = previewModalEl ? new bootstrap.Modal(previewModalEl) : null;

            document.querySelectorAll('.previewStockImagesBtn').forEach(button => {
                button.addEventListener('click', function () {
                    const saleId = this.getAttribute('data-sale-id');
                    const billNo = this.getAttribute('data-bill-no') || '';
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
            });

            const statusSelects = document.querySelectorAll('.statusSelect');
            statusSelects.forEach(select => {
                select.addEventListener('change', function() {
                    const saleId = this.getAttribute('data-sale-id');
                    const currentStatus = this.getAttribute('data-current-status');
                    const newStatus = this.value;

                    if (newStatus === 'Completed' && currentStatus !== 'Completed') {
                        document.getElementById('paymentSaleId').value = saleId;
                        const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
                        paymentModal.show();

                        paymentModal._element.addEventListener('hidden.bs.modal', function() {
                            select.value = currentStatus;
                        }, { once: true });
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
        });
    </script>
@endsection
