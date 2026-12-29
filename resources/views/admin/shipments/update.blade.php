@extends('admin.layout.interface')

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection

@section('content')
    <div class="main_content_iner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="dashboard_header mb_50">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="dashboard_header_title">
                                    <h3>Edit Shipment</h3>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="dashboard_breadcam text-end">
                                    <p>
                                        <a href="{{ url('dashboard') }}">Dashboard</a>
                                        <i class="fas fa-caret-right"></i> Edit Shipment
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-12">
                    <div class="white_card card_height_100 mb_30">
                        <div class="white_card_body">
                            <div class="card-body">
                                <div class="white_card_header">
                                    <div class="box_header m-0">
                                        <div class="main-title">
                                            <h3 class="m-0">Shipment Info</h3>
                                        </div>
                                    </div>
                                </div>

                                <form action="{{ route('shipments.update', $edit->id) }}" method="post" id="shipmentForm">
                                    @csrf
                                    @method('PUT')
                                    <div class="row mb-3">
                                        <div class="col-md-6 mt-3">
                                            <label class="form-label" for="customer_id">Customer</label>
                                            <select name="customer_id" id="customer_id"
                                                    class="form-control select2-select @error('customer_id') is-invalid @enderror" required>
                                                <option value="">Choose Customer</option>
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->id }}"
                                                        {{ (string) old('customer_id', $edit->customer_id) === (string) $customer->id ? 'selected' : '' }}>
                                                        {{ $customer->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('customer_id')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6 mt-3">
                                            <label class="form-label" for="invoice_status">Invoice Status</label>
                                            <select id="invoice_status" class="form-control">
                                                <option value="all" selected>All</option>
                                                <option value="Inprocessing">Inprocessing</option>
                                                <option value="Completed">Completed</option>
                                                <option value="Shipment">Shipment</option>
                                                <option value="Delivered">Delivered</option>
                                            </select>
                                        </div>

                                        <div class="col-md-12 mt-3">
                                            <label class="form-label" for="sale_ids">Invoices</label>
                                            <select name="sale_ids[]" id="sale_ids" multiple
                                                    class="form-control select2-select @error('sale_ids') is-invalid @enderror" required>
                                                @php
                                                    $preselectedIds = array_map('intval', (array) old('sale_ids', $selectedSaleIds));
                                                    $preselectedSales = old('sale_ids')
                                                        ? ($selectedSales ?? collect())->whereIn('id', $preselectedIds)
                                                        : ($selectedSales ?? collect());
                                                @endphp
                                                @foreach ($preselectedSales as $sale)
                                                    <option value="{{ $sale->id }}" selected>
                                                        {{ $sale->bill_no }} | {{ $sale->date ? \Carbon\Carbon::parse($sale->date)->format('Y-m-d') : '-' }} | {{ $sale->status }} | {{ number_format((float) $sale->net_total, 2) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="text-muted">Select one or more invoices for this customer. Already shipped invoices are hidden.</small>
                                            @error('sale_ids')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-4 mt-3">
                                            <label class="form-label" for="shipment_date">Shipment Date</label>
                                            <input name="shipment_date" type="date"
                                                   class="form-control @error('shipment_date') is-invalid @enderror"
                                                   id="shipment_date"
                                                   value="{{ old('shipment_date', $edit->shipment_date ? $edit->shipment_date->format('Y-m-d') : date('Y-m-d')) }}"
                                                   required>
                                            @error('shipment_date')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-4 mt-3">
                                            <label class="form-label" for="shipment_number">Shipment Number</label>
                                            <input name="shipment_number" type="text"
                                                   class="form-control @error('shipment_number') is-invalid @enderror"
                                                   id="shipment_number"
                                                   value="{{ old('shipment_number', $edit->shipment_number) }}"
                                                   placeholder="Shipment / tracking number" required>
                                            @error('shipment_number')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-4 mt-3">
                                            <label class="form-label" for="charges">Shipment Charges (optional)</label>
                                            <input name="charges" type="number" step="0.01" min="0"
                                                   class="form-control @error('charges') is-invalid @enderror"
                                                   id="charges"
                                                   value="{{ old('charges', $edit->charges) }}"
                                                   placeholder="0.00">
                                            @error('charges')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-12 mt-3">
                                            <label class="form-label" for="description">Notes</label>
                                            <textarea name="description" id="description" rows="3"
                                                      class="form-control @error('description') is-invalid @enderror"
                                                      placeholder="Optional notes...">{{ old('description', $edit->description) }}</textarea>
                                            @error('description')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Update</button>
                                    <a href="{{ route('shipments.index') }}" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @php
        $initialSaleIds = array_map('strval', array_map('intval', (array) old('sale_ids', $selectedSaleIds)));
    @endphp
    <script>
        (function () {
            const invoicesUrl = @json(url('shipments/customer-invoices'));
            const shipmentId = @json($edit->id);
            const initialSaleIds = @json($initialSaleIds);

            $('#customer_id').select2({ placeholder: 'Choose Customer', allowClear: true, width: '100%' });
            $('#sale_ids').select2({ placeholder: 'Select invoices', allowClear: true, width: '100%' });

            function getCurrentSelected($saleIds) {
                const currentVal = $saleIds.val();
                if (currentVal && currentVal.length) {
                    return currentVal.map(String);
                }
                return initialSaleIds.slice();
            }

            function loadInvoices(preserveSelected) {
                const customerId = $('#customer_id').val();
                const status = $('#invoice_status').val() || 'all';
                const $saleIds = $('#sale_ids');
                const selectedBeforeLoad = preserveSelected ? getCurrentSelected($saleIds) : [];

                if (!customerId) {
                    $saleIds.empty().trigger('change');
                    return;
                }

                $.get(invoicesUrl + '/' + customerId, { status: status, shipment_id: shipmentId })
                    .done(function (res) {
                        const apiSelected = (res.selected_ids || []).map(String);
                        const selected = preserveSelected
                            ? (selectedBeforeLoad.length ? selectedBeforeLoad : apiSelected)
                            : [];

                        $saleIds.empty();

                        (res.invoices || []).forEach(function (inv) {
                            const id = String(inv.id);
                            const isSelected = selected.includes(id) || !!inv.selected;
                            $saleIds.append(new Option(inv.label, inv.id, isSelected, isSelected));
                        });

                        const availableIds = (res.invoices || []).map(function (inv) { return String(inv.id); });
                        const toSelect = (selected.length ? selected : apiSelected)
                            .filter(function (id) { return availableIds.includes(id); });

                        $saleIds.val(toSelect).trigger('change');
                    });
            }

            $('#customer_id').on('change', function () {
                loadInvoices(false);
            });

            $('#invoice_status').on('change', function () {
                loadInvoices(true);
            });

            if ($('#customer_id').val()) {
                loadInvoices(true);
            }
        })();
    </script>
@endsection
