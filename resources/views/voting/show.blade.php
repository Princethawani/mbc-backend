@extends('layouts.app')

@section('title', config('app.name').": voting")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}

@endsection

@section('content')
    <div class="content-wrapper" style="margin-top: -40px;">
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="row g-3 mb-1">
                <div class="col-sm-6 col-md-4">
                    <h5 class="text-gray-200">voting poll question</h5>
                    <h6 class="ml-2 text-success">{{$poll->poll}}</h6>
                </div>
                <div class="col-sm-6 col-md-4">
                    <h6 class="text-gray-200 ">Voting starts:<span style="color: blue;">{{ date('D j M Y \a\t g:ia', strtotime($poll->startDate)) }}</span></h6>
                    <h6 class="text-gray-200 ">Voting ends:<span style="color: blue;"> {{ date('D j M Y \a\t g:ia', strtotime($poll->endDate)) }}</span></h6>

                </div>
                <div class="col-sm-12 col-md-4">
                    <div class="col-12 d-flex justify-content-end top-right">
                        <a href="{{route('create-poll-option',['id'=>$poll->id])}}" class="btn btn-primary">Add poll option</a>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="content-wrapper" style="margin-top: -40px;">
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card">
                <h5 class="card-header">Options for voting poll</h5>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables-ajax table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 139px;" aria-label="option: activate to sort column ascending">option</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 135px;" aria-label="votes: activate to sort column ascending">number of votes</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 146px;" aria-label="actions: activate to sort column ascending">actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($options as $option)
                                    <tr>
                                        <td>{{$option->option}}</td>
                                        <td>{{$option->votes}}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-icon item-edit editButton" data-id="{{$option->id}}"><i class="bx bxs-edit"></i></button>
                                            <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$option->id}}"><i class="bx bxs-trash text-danger"></i></button>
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


    </script>

    <script>
        $(function() {
            // Initialize DataTables plugin
            var table = $('#DataTables_Table_0').DataTable({
                processing: false,
                serverSide: false,
                suppressWarnings: true,


                // Add class to the row for highlighting
                createdRow: function(row, data, dataIndex) {
                    $(row).addClass('clickable-row');
                }
            });

            $('#DataTables_Table_0').on('click', '.editButton', function() {
                var optionId = $(this).data('id');

                // Redirect or perform other actions for editing
                window.location.href = '{{ url('/') }}/poll-options/' + optionId +'/edit';
            });
            // Delete button click event

            $('#DataTables_Table_0').on('click', '.deleteButton', function() {
                var optionId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the option.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: '{{ url('/') }}/poll-options/' + optionId +'/delete',
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            success: function(response) {
                                // Show success message
                                Swal.fire({
                                    title: 'Deleted!',
                                    text: response.message,
                                    icon: 'success'
                                });

                                table.ajax.reload(); // Refresh DataTable
                            },
                            error: function(xhr, status, error) {
                                // Handle error response
                                Swal.fire({
                                    title: 'Error!',
                                    text: xhr.responseJSON.error,
                                    icon: 'error'
                                });
                            }
                        });
                    }
                });
            });

        });

    </script>
@endsection

