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
                                                            <td colspan="11" class="text-center">No stocks found for selected filters.</td>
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
    </script>
@endsection
