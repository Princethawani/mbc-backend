@extends('layouts.app')
@section('title', config('app.name'). ": {$role->name} Permissions")



@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')

@endsection

@section('content')
    @include('layouts.status')

    <div class="card">
        <h5 class="card-header custom-heading-with-button">
            All Permissions assigned to <b>{{$role->name}}</b>
        </h5>
        <div class="card-body">
            <div class="col">
                <table id="table" class="table table-striped nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th>Permission</th>
                        <th>Description</th>
                        <th>Total Roles</th>
                        <th>Total Users</th>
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

@section("vendors-js")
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
    <script>
        const canRemovePermission = @if(session('role')->hasPermissionTo('access system access control menu')) {{1}} @else {{0}} @endif;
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
                responsive: true,
                ajax:{
                    "url": "{{url()->current()}}",
                    "dataType": 'json',

                },

                "dom": '<"top"fi>t<"bottom"lp><"clear">',
                "columnDefs": [
                    {
                        "targets": -1,
                        "data": null,
                        "render": function ( data, type, row ) {
                            // if(canRemovePermission){
                                let actionTemplate ='<button class="cstm-btn btn btn-danger btn-view" data-id="'+row.id+'" ><i class="fa fa-remove" aria-hidden="true"></i></button>';
                                return actionTemplate;
                            // }
                        },
                        "defaultContent": ''
                    },],
                "columns": [
                    {"data": "name"},
                    {"data": "name"},
                    {"data": "name"},
                    {"data": "name"},
                    {"data": "action"},
                ]

            });

        }

        $(document).on('click','.btn-view', function(e){
            $('.btn-view').prop('disabled', true);
            let uid=$(this).attr('data-id');

            window.location.href = `{{route('remove_role_permission')}}/{{$role->id}}/${uid}`;
        });
    </script>
@endsection

