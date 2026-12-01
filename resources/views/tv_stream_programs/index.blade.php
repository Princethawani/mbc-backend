@extends('layouts.app')

@section('title', config('app.name').": Programs")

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
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}

@endsection

@section('content')
    <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y" style="margin-top: -50px;">
            <div class="col-12 d-flex justify-content-end top-right ">
                <a href="{{ route('import-tv-stream-programs') }}" class="btn btn-primary">Import Stream Programs</a>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-top: -40px;">
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card">
                <h5 class="card-header">tv live stream programs</h5>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables-ajax table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th class="sorting hidden" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 139px;" aria-label="id: activate to sort column ascending">id</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 139px;" aria-label="title: activate to sort column ascending">program title</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 135px;" aria-label="startTime: activate to sort column ascending">start time</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 158px;" aria-label="endTime: activate to sort column ascending">end time</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 159px;" aria-label="programDate: activate to sort column ascending">date</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 146px;" aria-label="actions: activate to sort column ascending">actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                <!-- Table body will be dynamically populated -->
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
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route("tvStreamPrograms") }}',
                    type: 'GET',
                    data: function(d) {
                        d.search = $('input[type="search"]').val();
                        d.length = $('#DataTables_Table_0_length select').val();
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'title', name: 'title' },
                    { data: 'startTime', name: 'startTime' },
                    { data: 'endTime', name: 'endTime' },
                    { data: 'programDate', name: 'programDate' },
                    { data: 'actions', name: 'actions' },
                ],
                // Configure the pagination display
                language: {
                    paginate: {
                        previous: '<i class="ion-chevron-left"></i>',
                        next: '<i class="ion-chevron-right"></i>'
                    }
                },
                // Add class to the row for highlighting
                createdRow: function(row, data, dataIndex) {
                    $(row).addClass('clickable-row');
                }
            });

            // Perform search on keyup
            $('input[type="search"]').on('keyup', function() {
                table.search(this.value).draw();
            });

            $('#DataTables_Table_0').on('click', '.editButton', function() {
                var data = table.row($(this).closest('tr')).data();
                var programId = data.id; // Assuming 'id' is the column name for program ID

                // Redirect or perform other actions for editing
                window.location.href = '{{ url('/') }}/tvStreamPrograms/' + programId +'/edit';
            });
            // Delete button click event

            $('#DataTables_Table_0').on('click', '.deleteButton', function() {
                var data = table.row($(this).closest('tr')).data();
                var programId = data.id; // Assuming 'id' is the column name for program ID
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the program.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: '{{ url('/') }}/tvStreamPrograms/' + programId +'/delete',
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            success: function(response) {
                                // Show success message
                                Swal.fire({
                                    title: 'Deleted!',
                                    text: 'The program has been deleted.',
                                    icon: 'success'
                                });

                                table.ajax.reload(); // Refresh DataTable
                            },
                            error: function(xhr, status, error) {
                                // Handle error response
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'An error occurred while deleting the program.',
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

