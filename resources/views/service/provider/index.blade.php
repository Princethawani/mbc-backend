@extends('layouts.app')

@section('title', config('app.name').': Services')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.css" />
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
        <h5 class="card-header">Service Providers</h5>
        <div class="card-body datatable text-nowrap">
            <table id="table" class="table table-bordered">
                <thead>
                <tr>
                    <th>Icon</th>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Service</th>
                    <th>Date Created</th>
{{--                    <th>Last Modified</th>--}}
                    <th>Action</th>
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
    <script src="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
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
                ajax:{
                    "url": "{{route('service_provider_index')}}",
                    "dataType": 'json',
                },

                "dom": '<"top"fi>t<"bottom"lp><"clear">',
                "columnDefs": [
                    {
                        "targets": [0],
                        "data": null,
                        "render": function ( data, type, row ) {
                            return `<img src="${row.logo}" class="provider-logo"/>`
                        }
                    },
                    {
                        "targets": -1,
                        "data": null,
                        "render": function ( data, type, row ) {
                            let actions =  Link({
                                url: `{{route('service_provider_recipient_add')}}/${row.id}`,
                                content: `<i class="fa fa-user-plus" aria-hidden="true"></i>`,
                                classes: `btn btn-primary`,
                            });

                            actions += Link({
                                url: `{{route('service_provider_recipient_index')}}/${row.id}`,
                                content: `<i class="fa  fa-user-group" aria-hidden="true"></i>`,
                                classes: `btn btn-success`,
                                style: "margin-left: 15px",
                            });

                            actions += `<button type="button" class="delete-button btn btn-danger" data-reference="${row.id}" data-name="${row.name}" style="margin-left: 15px">`;
                            actions += `<i class="fa  fa-close" aria-hidden="true"></i></button>`

                            // if(row.longitude.length && row.latitude.length){
                            //     actions += Link({
                            //         url: `http://maps.google.com/?q=${row.latitude},${row.longitude}`,
                            //         content: `<i class="fa  fa-map-marker" aria-hidden="true"></i>`,
                            //         classes: `btn btn-success`,
                            //     });
                            // }

                            return actions;
                        },
                        "defaultContent": ''
                    },],
                "columns": [
                    {"data": "logo"},
                    {"data": "name"},
                    // {"data": "slug"},
                    {"data": "contact_phone"},
                    {"data": "service"},
                    {"data": "created_at"},
                    {"data": ""},
                ]
            });
        }
    </script>


    // h
    <script>
        $(document).on("click", ".delete-button", function (event) {
            event.preventDefault();
            let clickedButton = $(this);
            let serviceProviderName = clickedButton.data("name"),
                serviceProviderReference = clickedButton.data("reference");
// alert(`${serviceProviderName} - ${serviceProviderReference}`);
            Swal.fire({
                title: "Are you sure?",
                text: `Permanently delete ${serviceProviderName}!`,
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: 'Continue',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: (login) => {
                    return fetch(`{{route('service_provider_delete')}}`,  {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            reference: `${serviceProviderReference}`,
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(response.statusText)
                        }
                        return response.json()
                    })
                    .catch(error => {
                        table.ajax.reload(null, false);
                        Swal.showValidationMessage(
                            `Request failed: ${error}`
                        )
                    })
                },
            }).then((result) => {
                let response = result.value;
                table.ajax.reload(null, false);
                if (response) {
                    Swal.fire({
                        icon: "success",
                        title: "Deleted!",
                        text: `${response.msg}`,
                        customClass: {confirmButton: "btn btn-success"}
                    })
                }
            });


            {{--Swal.fire({--}}
            {{--    title: "Are you sure?",--}}
            {{--    text: "You won't be able to revert this!",--}}
            {{--    icon: "warning",--}}
            {{--    showCancelButton: !0,--}}
            {{--    confirmButtonText: "Yes, delete it!",--}}
            {{--    customClass: {confirmButton: "btn btn-primary me-3", cancelButton: "btn btn-label-secondary"},--}}
            {{--    buttonsStyling: !1,--}}
            {{--    showLoaderOnConfirm: true,--}}
            {{--    allowOutsideClick: () => !Swal.isLoading(),--}}
            {{--    preConfirm: function(){--}}
            {{--        return $.ajax({--}}
            {{--            url: "{{route('service_provider_delete')}}",--}}
            {{--            dataType: "json",--}}
            {{--            success: function (response) {--}}
            {{--                Swal.fire({--}}
            {{--                    icon: "success",--}}
            {{--                    title: "Deleted!",--}}
            {{--                    text: "Your file has been deleted.",--}}
            {{--                    customClass: {confirmButton: "btn btn-success"}--}}
            {{--                })--}}
            {{--            },--}}
            {{--            error: function (status,  result, ) {--}}
            {{--                Swal.fire({--}}
            {{--                    title: "Cancelled",--}}
            {{--                    text: "Your imaginary file is safe :)",--}}
            {{--                    icon: "error",--}}
            {{--                    customClass: {confirmButton: "btn btn-success"}--}}
            {{--                })--}}
            {{--            }--}}
            {{--        }); //Your ajax function here--}}
            {{--    }--}}
            {{--})--}}
            {{--    .then(function (t) {--}}
            {{--    if(t.value) {--}}
            {{--        Swal.showLoading(Swal.getDenyButton());--}}

            {{--        setTimeout(function () {--}}
            {{--            Swal.hideLoading()--}}
            {{--        }, 500);--}}
            {{--        $.ajax({--}}
            {{--            url: "{{route('service_provider_delete')}}",--}}
            {{--            dataType: "json",--}}
            {{--            success: function (response) {--}}
            {{--                Swal.fire({--}}
            {{--                    icon: "success",--}}
            {{--                    title: "Deleted!",--}}
            {{--                    text: "Your file has been deleted.",--}}
            {{--                    customClass: {confirmButton: "btn btn-success"}--}}
            {{--                })--}}
            {{--            },--}}
            {{--            error: function (status,  result, ) {--}}
            {{--                Swal.fire({--}}
            {{--                    title: "Cancelled",--}}
            {{--                    text: "Your imaginary file is safe :)",--}}
            {{--                    icon: "error",--}}
            {{--                    customClass: {confirmButton: "btn btn-success"}--}}
            {{--                })--}}
            {{--            }--}}
            {{--        })--}}
            {{--    }--}}
            {{--})--}}
        })
    </script>
@endsection
