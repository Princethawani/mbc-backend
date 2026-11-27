@extends('layouts.app')

@section('title', env('APP_NAME').": Payments")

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
    <div class="content-wrapper" style="margin-top: -40px;">
        <div>
            <div class="card">
                <h5 class="card-header">Payments Transactions</h5>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables-ajax table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 140px;" aria-label="name: activate to sort column ascending">name</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 110px;" aria-label="phone: activate to sort column ascending">phone</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 90px;" aria-label="city: activate to sort column ascending">city</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 50px;" aria-label="country: activate to sort column ascending">country</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 50px;" aria-label="subStartDate: activate to sort column ascending">paymentDate</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 50px;" aria-label="subEndDate: activate to sort column ascending">paymentMethod</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 80px;" aria-label="subscriptionType: activate to sort column ascending">amount</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($payments as $payment)
                                    <tr>
                                        <td style="white-space: normal; word-break: break-word;">{{$payment->name}}</td>
                                        <td style="white-space: normal; word-break: break-word;">{{$payment->phone}}</td>
                                        <td style="white-space: normal; word-break: break-word;">{{$payment->city}}</td>
                                        <td style="white-space: normal; word-break: break-word;">{{$payment->country}}</td>
                                        <td style="white-space: normal; word-break: break-word;">{{$payment->paymentDate}}</td>
                                        <td style="white-space: normal; word-break: break-word;"> {{$payment->paymentMethod}}</td>
                                        <td style="white-space: normal; word-break: break-word;">{{$payment->amount}}</td>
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

            });

        });

    </script>
@endsection
