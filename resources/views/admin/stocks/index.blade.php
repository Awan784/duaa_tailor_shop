@extends('admin.layout.interface')

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; }
        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: .25rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 12px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endsection

@section('content')
    <div class="main_content_iner overly_inner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="page_title_box d-flex align-items-center justify-content-between">
                        <div class="page_title_left">
                            <h3 class="f_s_30 f_w_700 text_white">Stocks</h3>
                            <ol class="breadcrumb page_bradcam mb-0">
                                <li class="breadcrumb-item"><a href="javascript:void(0);">Darzi Shop</a></li>
                                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item active">Stocks</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <div class="white_card mb-3">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('stocks.index') }}" class="row g-2 align-items-end" id="stockFilterForm">
                        <div class="col-md-3">
                            <label class="form-label" for="category_id">Category</label>
                            <select name="category_id" id="category_id" class="form-control select2-filter">
                                <option value="">All Categories</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) ($categoryId ?? '') === (string) $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="sub_category">Subcategory</label>
                            <select name="sub_category" id="sub_category" class="form-control select2-filter">
                                <option value="">All Subcategories</option>
                                @foreach ($subCategories as $sub)
                                    <option
                                        value="{{ $sub->id }}"
                                        data-cat="{{ $sub->cat_id }}"
                                        {{ (string) ($subCategoryId ?? '') === (string) $sub->id ? 'selected' : '' }}
                                    >
                                        {{ $sub->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="warehouse_id">Warehouse</label>
                            <select name="warehouse_id" id="warehouse_id" class="form-control select2-filter">
                                <option value="">All Warehouses</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}" {{ (string) ($warehouseId ?? '') === (string) $wh->id ? 'selected' : '' }}>
                                        {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="stock_status">Stock Status</label>
                            <select name="stock_status" id="stock_status" class="form-control select2-filter">
                                <option value="all" {{ ($stockStatus ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
                                <option value="in_stock" {{ ($stockStatus ?? '') === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                                <option value="out_of_stock" {{ ($stockStatus ?? '') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                                <option value="low_stock" {{ ($stockStatus ?? '') === 'low_stock' ? 'selected' : '' }}>Low Stock (≤ 5)</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="from_date">From date</label>
                            <input type="date" name="from_date" id="from_date" class="form-control"
                                   value="{{ $fromDate ?? '' }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="to_date">To date</label>
                            <input type="date" name="to_date" id="to_date" class="form-control"
                                   value="{{ $toDate ?? '' }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="search">Search</label>
                            <input type="text" name="search" id="search" class="form-control"
                                   value="{{ $search ?? '' }}" placeholder="Name or SKU">
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                        <div class="col-md-1">
                            <a href="{{ route('stocks.index') }}" class="btn btn-secondary w-100">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-xl-3">
                    <div class="stock-box stock-box-main">
                        <span>Total Stock</span>
                        <h4>{{ number_format($totalStockCount) }}</h4>
                        <small>{{ number_format($availableQty, 0) }} qty available</small>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stock-box stock-box-ok">
                        <span>In Stock</span>
                        <h4>{{ number_format($inStockCount) }}</h4>
                        <small>Items with quantity</small>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stock-box stock-box-out">
                        <span>Out of Stock</span>
                        <h4>{{ number_format($outOfStockCount) }}</h4>
                        <small>{{ number_format($lowStockCount) }} low stock</small>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stock-box stock-box-cost">
                        <span>Available Stock Cost</span>
                        <h4>{{ number_format($availableCost, 2) }}</h4>
                        <small>Qty × purchase price</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="white_card">
                        <div class="card-body">
                            <div class="white_card card_height_100 mb_30">
                                <div class="white_card_body">
                                    <div class="QA_section">
                                        <div class="white_box_tittle list_header">
                                            <h4>Stocks ({{ $totalData->count() }})</h4>
                                            @if(!empty($fromDate) || !empty($toDate))
                                                <small class="text-muted d-block">
                                                    Showing stock entered or refilled
                                                    @if(!empty($fromDate) && !empty($toDate))
                                                        from {{ date('d M Y', strtotime($fromDate)) }} to {{ date('d M Y', strtotime($toDate)) }}
                                                    @elseif(!empty($fromDate))
                                                        from {{ date('d M Y', strtotime($fromDate)) }}
                                                    @else
                                                        up to {{ date('d M Y', strtotime($toDate)) }}
                                                    @endif
                                                </small>
                                            @endif
                                            <div class="box_right d-flex lms_block">
                                                <div class="add_button ms-2">
                                                    <a href="{{ route('stocks.create') }}" class="btn_1">Add New</a>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="QA_table mb_30">
                                            <table class="table lms_table_active">
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Sr#</th>
                                                        <th scope="col">Image</th>
                                                        <th scope="col">Sku</th>
                                                        <th scope="col">Entered Date</th>
                                                        <th scope="col">Product Name</th>
                                                        <th scope="col">Category</th>
                                                        <th scope="col">Subcategory</th>
                                                        <th scope="col">Warehouse</th>
                                                        <th scope="col">Purchase Price</th>
                                                        <th scope="col">Quantity</th>
                                                        <th scope="col">Status</th>
                                                        <th scope="col">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($totalData as $key => $data)
                                                        @php
                                                            $qty = (float) $data->remaining_quantity($warehouseId ?: null);
                                                            $isOut = $qty <= 0;
                                                            $isLow = $qty > 0 && $qty <= 5;
                                                        @endphp
                                                        <tr class="{{ $isOut ? 'bg-danger childDivColorWhite' : ($isLow ? 'stock-low-row' : '') }}">
                                                            <td>{{ $key + 1 }}</td>
                                                            <td>
                                                                @if(!empty($data->images))
                                                                    @php $images = json_decode($data->images, true); @endphp
                                                                    @foreach(($images ?? []) as $image)
                                                                        <a href="{{ asset($image) }}" target="_blank">
                                                                            <img src="{{ asset($image) }}" alt="image" width="40" height="40" style="object-fit: cover; margin-right: 5px;">
                                                                        </a>
                                                                    @endforeach
                                                                @else
                                                                    <span>No image</span>
                                                                @endif
                                                            </td>
                                                            <td>{{ $data->sku }}</td>
                                                            <td>{{ $data->date ? date('d M Y', strtotime($data->date)) : ($data->created_at ? $data->created_at->format('d M Y') : '-') }}</td>
                                                            <td>{{ $data->name }}</td>
                                                            <td>{{ $data->category ? $data->category->name : '-' }}</td>
                                                            <td>
                                                                @if(!empty($data->subcategory_name))
                                                                    {{ $data->subcategory_name }}
                                                                @elseif(!empty($data->subcategory))
                                                                    {{ $data->subcategory->name }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @php
                                                                    $whRows = $data->warehouseStocks ?? collect();
                                                                @endphp
                                                                @if($whRows->isNotEmpty())
                                                                    @foreach($whRows as $whRow)
                                                                        <div>
                                                                            {{ $whRow->warehouse->name ?? 'Warehouse' }}:
                                                                            {{ rtrim(rtrim(number_format((float) $whRow->quantity, 3, '.', ''), '0'), '.') }}
                                                                            @ {{ number_format((float) ($whRow->purchase_price ?? 0), 2) }}
                                                                        </div>
                                                                    @endforeach
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if(!empty($warehouseId))
                                                                    {{ number_format((float) $data->warehousePurchasePrice($warehouseId), 2) }}
                                                                @else
                                                                    {{ number_format((float) $data->purchase_price, 2) }}
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if(!empty($warehouseId))
                                                                    {{ $data->remaining_quantity($warehouseId) }}
                                                                @else
                                                                    {{ $data->remaining_quantity() }}
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($isOut)
                                                                    Out of Stock
                                                                @elseif($isLow)
                                                                    Low Stock
                                                                @else
                                                                    In Stock
                                                                @endif
                                                            </td>
                                                            @auth
                                                                @if(auth()->user()->user_type == 1)
                                                                    <td class="td-width">
                                                                            <button type="button" class="btn btn-success btn-sm refillStockButton"
                                                                                    data-stock-id="{{ $data->id }}"
                                                                                    data-stock-name="{{ $data->name }}"
                                                                                    data-refill-url="{{ route('stocks.refill', ['id' => $data->id] + request()->query()) }}"
                                                                                    title="Refill stock" aria-label="Refill {{ $data->name }}">
                                                                                <i class="fa fa-plus"></i>
                                                                            </button>
                                                                            <button type="button" class="btn btn-info btn-sm refillHistoryButton"
                                                                                    data-history-url="{{ route('stocks.refillHistory', $data->id) }}"
                                                                                    title="Refill history" aria-label="View refill history for {{ $data->name }}">
                                                                                <i class="fa fa-history"></i>
                                                                            </button>
                                                                            <a href="{{ route('stocks.edit', $data->id) }}" class="btn btn-dark btn-sm">
                                                                                <i class="fa fa-edit"></i>
                                                                            </a>
                                                                            <a type="button"
                                                                               class="btn btn-danger btn-sm modalDeleteButton"
                                                                               data-form-action="{{ url('stocks/'.$data->id) }}"
                                                                               data-bs-toggle="modal"
                                                                               data-bs-target="#confirmDeleteModal1">
                                                                                <i class="fa fa-trash"></i>
                                                                            </a>
                                                                    </td>
                                                                @else
                                                                    <td>-</td>
                                                                @endif
                                                            @endauth
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="12" class="text-center">No stocks found for selected filters.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="refillStockModal" tabindex="-1" aria-labelledby="refillStockModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="refillStockForm" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="refillStockModalTitle">Refill Stock</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" id="refillStockName"></p>
                        <div class="mb-3">
                            <label for="refill_warehouse_id" class="form-label">Warehouse</label>
                            <select name="warehouse_id" id="refill_warehouse_id" class="form-control" required>
                                <option value="">Select warehouse</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ (string) $warehouseId === (string) $warehouse->id ? 'selected' : '' }}>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="refilled_on" class="form-label">Refill Date</label>
                            <input type="date" name="refilled_on" id="refilled_on" class="form-control"
                                   value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div>
                            <label for="refill_quantity" class="form-label">Quantity to Add</label>
                            <input type="number" name="quantity" id="refill_quantity" class="form-control"
                                   min="0.001" step="0.001" required placeholder="Enter quantity">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="fa fa-plus me-1"></i> Add Stock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="refillHistoryModal" tabindex="-1" aria-labelledby="refillHistoryModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="refillHistoryModalTitle">Refill History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="refillHistoryBody">
                    <div class="text-center text-muted py-4">Select a stock to view its refill history.</div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .childDivColorWhite > * { color: #fff !important; }
        .stock-low-row { background: #fff8e6; }
        .stock-box {
            background: #fff;
            border: 1px solid #e6e3dc;
            border-radius: 12px;
            padding: 16px;
            min-height: 110px;
        }
        .stock-box span {
            display: block;
            font-size: 12px;
            color: #6f6a63;
            text-transform: uppercase;
            letter-spacing: .03em;
            margin-bottom: 6px;
        }
        .stock-box h4 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            color: #2c2a26;
            line-height: 1.15;
        }
        .stock-box small {
            display: block;
            margin-top: 6px;
            color: #6f6a63;
            font-size: 12px;
        }
        .stock-box-main {
            background: linear-gradient(135deg, #2c2a26 0%, #4a453c 100%);
            border-color: transparent;
        }
        .stock-box-main span,
        .stock-box-main h4,
        .stock-box-main small { color: #fff; }
        .stock-box-main small { color: rgba(255,255,255,.78); }
        .stock-box-ok { border-top: 3px solid #198754; }
        .stock-box-out { border-top: 3px solid #dc3545; }
        .stock-box-cost { border-top: 3px solid #c2a15a; }
    </style>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @php
        $subCategoriesJson = ($subCategories ?? collect())->map(function ($s) {
            return [
                'id' => (string) $s->id,
                'name' => $s->name,
                'cat_id' => (string) $s->cat_id,
            ];
        })->values();
    @endphp
    <script>
        (function () {
            const $category = $('#category_id');
            const $sub = $('#sub_category');
            const $status = $('#stock_status');
            const allSubs = @json($subCategoriesJson);
            const selectedSub = @json((string) ($subCategoryId ?? ''));

            function initSelect2($el, placeholder) {
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    placeholder: placeholder,
                    allowClear: true,
                    width: '100%',
                });
            }

            function fillSubcategories(catId, keepSelected) {
                const current = keepSelected ? String(keepSelected) : '';
                $sub.empty().append(new Option('All Subcategories', '', false, false));

                allSubs.forEach(function (sub) {
                    if (!catId || String(sub.cat_id) === String(catId)) {
                        const isSelected = current !== '' && current === String(sub.id);
                        $sub.append(new Option(sub.name, sub.id, isSelected, isSelected));
                    }
                });

                initSelect2($sub, 'All Subcategories');
                if (current && $sub.find('option[value="' + current + '"]').length) {
                    $sub.val(current).trigger('change.select2');
                } else {
                    $sub.val('').trigger('change.select2');
                }
            }

            initSelect2($category, 'All Categories');
            initSelect2($('#warehouse_id'), 'All Warehouses');
            initSelect2($status, 'All');
            fillSubcategories($category.val(), selectedSub);

            $category.on('change', function () {
                fillSubcategories($(this).val(), '');
            });
        })();

        const refillModal = new bootstrap.Modal(document.getElementById('refillStockModal'));
        const refillForm = document.getElementById('refillStockForm');
        document.querySelectorAll('.refillStockButton').forEach(function (button) {
            button.addEventListener('click', function () {
                refillForm.action = this.dataset.refillUrl;
                document.getElementById('refillStockName').textContent =
                    `${this.dataset.stockName} (#${this.dataset.stockId})`;
                document.getElementById('refill_quantity').value = '';
                refillModal.show();
            });
        });

        const historyModal = new bootstrap.Modal(document.getElementById('refillHistoryModal'));
        const historyBody = document.getElementById('refillHistoryBody');
        const escapeHtml = function (value) {
            return String(value ?? '').replace(/[&<>"']/g, function (char) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[char];
            });
        };
        document.querySelectorAll('.refillHistoryButton').forEach(function (button) {
            button.addEventListener('click', function () {
                historyBody.innerHTML = '<div class="text-center text-muted py-4">Loading refill history...</div>';
                historyModal.show();

                fetch(this.dataset.historyUrl, {headers: {'Accept': 'application/json'}})
                    .then(function (response) {
                        if (!response.ok) throw new Error('Unable to load refill history.');
                        return response.json();
                    })
                    .then(function (data) {
                        document.getElementById('refillHistoryModalTitle').textContent =
                            `Refill History — ${data.stock} (${data.sku || 'No SKU'})`;
                        if (!data.refills.length) {
                            historyBody.innerHTML = '<div class="text-center text-muted py-4">No refill records found for this stock.</div>';
                            return;
                        }
                        const rows = data.refills.map(function (refill, index) {
                            return `<tr>
                                <td>${index + 1}</td>
                                <td>${escapeHtml(refill.date)}</td>
                                <td>${escapeHtml(refill.warehouse)}</td>
                                <td class="text-end">${escapeHtml(refill.quantity)}</td>
                                <td>${escapeHtml(refill.added_by)}</td>
                            </tr>`;
                        }).join('');
                        historyBody.innerHTML = `<div class="table-responsive">
                            <table class="table table-striped table-bordered align-middle mb-0">
                                <thead class="table-light"><tr><th>Sr#</th><th>Refill Date</th><th>Warehouse</th><th class="text-end">Quantity Added</th><th>Added By</th></tr></thead>
                                <tbody>${rows}</tbody>
                            </table>
                        </div>`;
                    })
                    .catch(function () {
                        historyBody.innerHTML = '<div class="alert alert-danger mb-0">Unable to load refill history. Please try again.</div>';
                    });
            });
        });
    </script>
@endsection
