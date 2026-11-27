@extends('layouts.app')

@section('title', env('APP_NAME').'| Users')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
@endsection

@section('content')
{{--    <h4 class="fw-bold py-3 mb-4">--}}
{{--        <span class="text-muted fw-light">DataTables /</span> Advanced--}}
{{--    </h4>--}}

    <!-- Ajax Sourced Server-side -->
    <div class="card">
        <h5 class="card-header">Users List</h5>
        <div class="card-datatable text-nowrap">
            <table class="table table-bordered" id="itemsTable">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Gender</th>
                    <th>Phone</th>
{{--                    <th>Code</th>--}}
                    <th>Registration Date</th>
{{--                    <th>Action</th>--}}
                </tr>
                </thead>
                <tbody>
                @foreach($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->gender }}</td>
                        <td>{{ $user->phone }}</td>
{{--                        <td>{{ $user->code }}</td>--}}
                        <td>{{ $user->created_at }}</td>
{{--                        <td>--}}
{{--                            <a href="" class="btn btn-primary btn-sm">Edit</a>--}}
{{--                            <form action="" method="POST" style="display:inline-block;">--}}
{{--                                @csrf--}}
{{--                                @method('DELETE')--}}
{{--                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>--}}
{{--                            </form>--}}
{{--                        </td>--}}
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <!--/ Ajax Sourced Server-side profile_photo_url-->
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
                    "url": "{{route('user_index')}}",
                    "dataType": 'json',
                },

                "dom": '<"top"fi>t<"bottom"lp><"clear">',
                "columnDefs": [
                    {
                        "targets": [0],
                        "data": null,
                        "render": function ( data, type, row ) {
                            let profile = row.profile_photo_path === null ? row.profile_photo_url : row.profile_photo_path;
                            return `<img src="${row.profile_photo_path}" class="provider-logo" style="width: 30px !important;"/>`
                        }
                    },
                    {
                        targets: [1],
                        visible: false,
                        searchable: true,
                    },
                    {
                        "targets": -1,
                        "data": null,
                        "render": function ( data, type, row ) {
                            let actions =  ActionButton(
                                `<i class="fa fa-trash" aria-hidden="true"></i>`, {
                                type: `button`,
                                classes: `btn btn-danger make-service-provider`,
                                onclick: `deleteUser(${row.name}, ${row.unique_id})`,
                            });

                            return actions;
                        },
                        "defaultContent": ''
                    },],
                "columns": [
                    {"data": "profile_photo_path"},
                    {"data": "email"},
                    {"data": "name"},
                    {"data": "gender"},
                    {"data": "phone"},
                    {"data": "unique_id"},
                    {"data": "created_at"},
                    {"data": ""},
                ]
            });
        }
    </script>

    <script>
        {{--let services = DecodeEntities(`{{$services}}`);--}}
       function deleteUser(name, code){
           alert(name);
       }
    </script>
    <script>
        $(document).ready(function() {
            $('#itemsTable').DataTable();
        } );
    </script>
@endsection
