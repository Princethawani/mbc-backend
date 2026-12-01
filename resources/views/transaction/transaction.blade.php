@extends('layouts.app')

@section('title', config('app.name').": Transactions")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/apex-charts/apex-charts.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
@endsection

@section('head-js')
    {{-- add js script to be included in the head section--}}
@endsection

@section('content')
    <div class="content-wrapper" style="margin-top: -50px;">
        <div>
            <div class="card">
                <h5 class="card-header">Transactions</h5>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables-ajax table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Channel</th>
                                    <th>Account</th>
                                    <th>Currency</th>
                                    <th>Amount</th>
                                    <th>Duration</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Message</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($transactions as $transaction)
                                    <tr>
                                        <td>{{$transaction->reference}}</td>
                                        <td>{{$transaction->channel}}</td>
                                        <td>{{$transaction->account}}</td>
                                        <td>{{$transaction->currency}}</td>
                                        <td>{{$transaction->amount}}</td>
                                        <td>{{$transaction->duration}}</td>
                                        <td>{{$transaction->type}}</td>
                                        <td>{{$transaction->status}}</td>
                                        <td>{{$transaction->date}}</td>
                                        <td>{{$transaction->message}}</td>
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
@endsection

@section('vendors-js')
    {{-- add js scripts used in current page--}}
    <script src="{{ asset('') }}cms/vendor/libs/apexcharts/apexcharts.min.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    <script>
        $(function() {
            // Initialize DataTables plugin
            $('#DataTables_Table_0').DataTable({
            })
        })
    </script>
@endsection
