@extends('layouts.app')

@section('title', config('app.name').': Service Provider Registration Requests')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <style>
        .provider-logo{
            width: 30px !important;
            height: 30px !important;
        }
    </style>
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
@endsection

@section('content')
    <div class="card">
        <h5 class="card-header">Service Providers Registration Requests</h5>
        <div class="card-body datatable text-nowrap">
            <table id="table" class="table table-bordered">
                <thead>
                <tr>
                    <th>Logo</th>
                    <th>Business</th>
                    <th>Registrant</th>
                    <th>Location</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Date</th>
{{--                    <th>Action</th>--}}
                </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{asset('')}}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
    <!-- Flat Picker -->
    <script src="{{asset('')}}cms/vendor/libs/moment/moment.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/jitbrains/js/simplify.js"></script>
@endsection

@section('page-js')
    <script src="{{asset('')}}cms/js/tables-datatables-advanced.js"></script>

    <script>
        var table;
        $(document).ready(function() {
            dataTable();
        } );

        function dataTable()
        {
            table = $('#table').DataTable({
                processing: true,
                serverSide: false,
                lengthChange: false,
                ordering: false,
                pageLength: 10,
                responsive: true,
                ajax:{
                    "url": "{{route('service_provider_registration_index')}}",
                    "dataType": 'json',
                },

                "dom": '<"top"fi>t<"bottom"lp><"clear">',
                "columnDefs": [
                    {
                        "targets": [0],
                        "data": null,
                        "render": function ( data, type, row ) {
                            let imageUrl = `{{$logoBaseUrl}}/${row.logo}`;
                            return `<img src="${imageUrl}" class="provider-logo"/>`
                        }
                    },
                    {
                        "targets": [1],
                        "data": null,
                        "render": function ( data, type, row ) {
                            let col = `<span>${row.business_name}</span><br/><span>${row.service}</span>`
                            return col;
                        }
                    },

                    // {
                    //     "targets": [-2],
                    //     "data": null,
                    //     "render": function ( data, type, row ) {
                    //         let col = `<span>${row.phone_no}</span><br/><span>${row.email}</span>`
                    //         return col;
                    //     }
                    // },
                    //
                    // {
                    //     "targets": [-1],
                    //     "data": null,
                    //     "render": function ( data, type, row ) {
                    //         let parts = `${row.created_at}`.split(" ");
                    //
                    //         let col = `<span>${parts[0]}</span><br/><span>${parts[1]}</span>`
                    //         return col;
                    //     }
                    // },
                    {{--{--}}
                    {{--    "targets": -1,--}}
                    {{--    "data": null,--}}
                    {{--    "render": function ( data, type, row ) {--}}
                    {{--        let actions =  Link({--}}
                    {{--            url: `{{route('service_provider_recipient_add')}}/${row.id}`,--}}
                    {{--            content: `<i class="fa fa-user-plus" aria-hidden="true"></i>`,--}}
                    {{--            classes: `btn btn-primary`,--}}
                    {{--        });--}}

                    {{--        actions += Link({--}}
                    {{--            url: `{{route('service_provider_recipient_index')}}/${row.id}`,--}}
                    {{--            content: `<i class="fa  fa-user-group" aria-hidden="true"></i>`,--}}
                    {{--            classes: `btn btn-success`,--}}
                    {{--            style: "margin-left: 15px",--}}
                    {{--        });--}}

                    {{--        // if(row.longitude.length && row.latitude.length){--}}
                    {{--        //     actions += Link({--}}
                    {{--        //         url: `http://maps.google.com/?q=${row.latitude},${row.longitude}`,--}}
                    {{--        //         content: `<i class="fa  fa-map-marker" aria-hidden="true"></i>`,--}}
                    {{--        //         classes: `btn btn-success`,--}}
                    {{--        //     });--}}
                    {{--        // }--}}

                    {{--        return actions;--}}
                    {{--    },--}}
                    {{--    "defaultContent": ''--}}
                    {{--},--}}
                ],
                "columns": [
                    {"data": "logo"},
                    {"data": "business_name"},
                    {"data": "fullname"},
                    {"data": "location"},
                    {"data": "phone_no"},
                    {"data": "email"},
                    {"data": "created_at"},
                    // {"data": ""},
                ]
            });
        }
    </script>
@endsection
