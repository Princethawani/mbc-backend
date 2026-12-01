
@extends('layouts.app')

@section('title', config('app.name') . ": System Roles List")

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
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
@endsection

@section('content')
    <div class="card">
        <h5 class="card-header custom-heading-with-button">
            All System Roles
        </h5>
        <div class="card-body">
            <div class="col">
                <table id="table" class="table table-striped nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Workspace</th>
                        <th>Total Users</th>
                        <th>Total Permissions</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>


                    </tbody>
                </table>
            </div>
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
            var postData ={};
            table = $('#table').DataTable({
                processing: true,
                serverSide: false,
                lengthChange: false,
                ordering: false,
                pageLength: 10,
                ajax:{
                    "url": "{{route('roles_list')}}",
                    "dataType": 'json',

                },

                "dom": '<"top"fi>t<"bottom"lp><"clear">',
                "columnDefs": [
                    {
                        "targets": -1,
                        "data": null,
                        "render": function ( data, type, row ) {
                            var actionTemplate ='<button class="cstm-btn btn btn-primary btn-view" data-id="'+row.id+'"><i class="fa fa-eye" aria-hidden="true"></i></button>';

                            actionTemplate += '<button style="margin-left: 15px;" class=" cstm-btn btn btn-warning btn-assign" data-id="'+row.id+'"><i class="fa  fa-plus " aria-hidden="true"></i></button>';
                            return actionTemplate;
                        },
                        "defaultContent": ''
                    },],
                "columns": [
                    {"data": "name"},
                    {"data": "guard_name"},
                    {"data": "total_users"},
                    {"data": "total_permissions"},
                    {"data": "action"},
                ]

            });

        }

        $(document).on('click','.btn-view', function(e){
            var uid=$(this).attr('data-id');
            let url;
            window.location.href = `{{route('role_permissions')}}/${uid}`;
        });

        $(document).on('click','.btn-assign', function(e){
            var uid=$(this).attr('data-id');
            let url;
            window.location.href = `{{route('assign_role_permissions_form')}}/${uid}`;
        });
    </script>

    <script>
        function sweetAlert() {
            Swal.fire({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                icon: "warning",
                showCancelButton: !0,
                confirmButtonText: "Yes, delete it!",
                customClass: {confirmButton: "btn btn-primary me-3", cancelButton: "btn btn-label-secondary"},
                buttonsStyling: !1
            }).then(function (t) {
                t.value ? Swal.fire({
                    icon: "success",
                    title: "Deleted!",
                    text: "Your file has been deleted.",
                    customClass: {confirmButton: "btn btn-success"}
                }) : t.dismiss === Swal.DismissReason.cancel && Swal.fire({
                    title: "Cancelled",
                    text: "Your imaginary file is safe :)",
                    icon: "error",
                    customClass: {confirmButton: "btn btn-success"}
                })
            })
        }
    </script>
@endsection

