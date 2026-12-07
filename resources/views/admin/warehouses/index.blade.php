@extends('admin.layout.interface')
@section('content')
    <div class="main_content_iner overly_inner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="page_title_box d-flex align-items-center justify-content-between">
                        <div class="page_title_left">
                            <h3 class="f_s_30 f_w_700 text_white">Warehouses</h3>
                            <ol class="breadcrumb page_bradcam mb-0">
                                <li class="breadcrumb-item"><a href="javascript:void(0);">Darzi Shop</a></li>
                                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item active">Warehouses</li>
                            </ol>
                        </div>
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
                                            <h4>Warehouses</h4>
                                            <div class="box_right d-flex lms_block">
                                                <div class="add_button ms-2">
                                                    <a href="{{ route('warehouses.create') }}" class="btn_1">Add New</a>
                                                </div>
                                            </div>
                                        </div>
                                        @if(session('success'))
                                            <div class="alert alert-success">{{ session('success') }}</div>
                                        @endif
                                        <div class="QA_table mb_30">
                                            <table class="table lms_table_active">
                                                <thead>
                                                    <tr>
                                                        <th>Sr#</th>
                                                        <th>Name</th>
                                                        <th>Total Stocks</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($totalData as $key => $data)
                                                        <tr>
                                                            <td>{{ $key + 1 }}</td>
                                                            <td>{{ $data->name }}</td>
                                                            <td>{{ $data->stocks()->count() }}</td>
                                                            <td class="td-width">
                                                                <a href="{{ route('warehouses.edit', $data->id) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i></a>
                                                                <a type="button" class="btn btn-danger btn-sm modalDeleteButton"
                                                                   data-form-action="{{ route('warehouses.destroy', $data->id) }}"
                                                                   data-bs-toggle="modal" data-bs-target="#confirmDeleteModal1">
                                                                    <i class="fa fa-trash"></i>
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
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
@endsection
