@extends('layouts.app')

@section('title', config('app.name').': Add Service Alert Recipients')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
    {{--    <link rel="stylesheet" href="https://cdn.datatables.net/select/1.6.0/css/select.bootstrap.min.css">--}}
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
@endsection

@section('content')
    <form method="POST" action="{{route('service_provider_recipient_remove')}}" id="remove_service_recipients_form">
        <input type="hidden" name="service" value="{{$service}}">
        <input type="hidden" name="reference" value="{{$service->id}}">
        @csrf
        <div class="card">
            <h5 class="card-header">{{ucwords($service->name)}} Service Alert Recipients</h5>
            <div class="card-body datatable text-nowrap">
                <table id="table" class="table table-bordered">
                    <thead>
                    <tr>
                        <th></th>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Date of Birth</th>
                        <th>Contact</th>
                        <th>Date Added</th>
                    </tr>
                    </thead>
                </table>
            </div>
            <div class="card-footer">
                <button type="button" class="btn-danger" id="submit">Remove Recipients</button>
                <button type="submit" id="save" hidden></button>
            </div>
        </div>
    </form>
@endsection

@section('vendors-js')
    <script src="{{asset('')}}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
    {{--    <script src="https://cdn.datatables.net/select/1.6.0/js/dataTables.select.min.js"></script>--}}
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
                select: true,
                processing: true,
                serverSide: false,
                lengthChange: false,
                ordering: false,
                pageLength: 10,
                ajax:{
                    "url": "{{url()->current()}}",
                    "dataType": 'json',
                },

                "dom": '<"top"fi>t<"bottom"lp><"clear">',
                "columnDefs": [
                    {
                        'targets': 0,
                        'searchable': false,
                        'orderable': false,
                        'className': 'dt-body-center',
                        'render': function (data, type, row, meta) {
                            return `<input type="checkbox" name="removed_recipients[]" value="${row.id}">`;
                        }
                    }
                ],
                "columns": [
                    {"data": ""},
                    {"data": "name"},
                    {"data": "gender"},
                    {"data": "birth_date"},
                    {"data": "phone"},
                    {"data": "created_at"},
                ]
            });
        }
    </script>


    <script>
        $("#submit").on('click', function (e) {
            e.preventDefault();
            $('input[type=checkbox]').each(function (index) {
                if(this.checked){
                   // Create a hidden element
                    $("#remove_service_recipients_form").append(
                        $('<input>')
                            .attr('type', 'hidden')
                            .attr('name', this.name)
                            .val(this.value)
                    );
                }
            });

            $("#save").click();
        })
    </script>
@endsection
