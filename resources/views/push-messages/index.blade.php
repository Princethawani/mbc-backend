@extends('layouts.app')

@section('title', env('APP_NAME').": push-messages")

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
    <div class="content-wrapper" style="margin-top: -25px;">
        <div>
            <div class="card">
                <div class=" row g-5 ">
                    <div class="col-sm-6 co-md-6">
                        <h5 class="card-header">Available push messages</h5>
                    </div>
                    <div class="col-sm-6 col-md-6 pt-3" align="right">
                        <a href="{{route('add-push-message')}}" class="btn" style="background-color: #02964D; color: white;">Create push message</a>
                    </div>
                </div>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 200px;" aria-label="message: activate to sort column ascending">message</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 80px;" aria-label="channel: activate to sort column ascending">channel</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 50px;" aria-label="actions: activate to sort column ascending">actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($messages as $message)
                                    <tr>
                                        <td style="white-space: normal; word-break: break-word;">{{$message->message}}</td>
                                        <td style="white-space: normal; word-break: break-word;">{{$message->channel}}</td>
                                        <td style="white-space: normal; word-break: break-word;">
                                            <button type="button" class="btn btn-sm btn-icon item-edit editButton" data-id="{{$message->id}}"><i class="bx bxs-edit"></i></button>
                                            <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$message->id}}"><i class="bx bxs-trash text-danger"></i></button>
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
            });

            $('#DataTables_Table_0').on('click', '.editButton', function() {
                var messageId = $(this).data('id');

// Redirect or perform other actions for editing
                window.location.href = 'https://dev.imosys.mw/mibawa/push-messages/' + messageId +'/edit';
            });
// Delete button click event
            $('.deleteButton').on('click', function() {

                var messageId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the message.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: 'https://dev.imosys.mw/mbc/push-messages/' + messageId +'/delete',
                            type: 'GET',
                            success: function(response) {
                                // Show success message
                                Swal.fire({
                                    title: 'Deleted!',
                                    text: response.message,
                                    icon: 'success'
                                });

                                location.reload(); // Refresh window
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

