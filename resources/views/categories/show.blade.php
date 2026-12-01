@extends('layouts.app')

@section('title', config('app.name').": Categories")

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
    <div class="content-wrapper" style="margin-top: -35px;">
        <div>
            <div class="card">
                <div class="content-wrapper" style="margin-top: 5px; margin-bottom: -5px;">
                    <div>
                        <div class="row g-3 mb-1">
                            <div class="col-sm-6 col-md-4">
                                <h5 class="text-gray-200">Category Name</h5>
                                <h6 class="ml-2 text-success">{{$category->name}}</h6>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <h5 class="text-gray-200">Thumbnail</h5>
                                <img src="{{$category->thumbnailUrl}}" height="70px" width="70px" class="mt-0">
                            </div>
                            <div class="col-sm-12 col-md-4">
                                <div class="col-12 d-flex justify-content-end top-right">
                                    <a href="{{route('upload-subCategory',['id'=>$category->id])}}" class="btn" style="background-color: #02964D; color: white;">Add Subcategory</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables-ajax table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th class="sorting" tabindex="0" rowspan="1" colspan="1" style="width: 80px;" aria-label="name: activate to sort column ascending">Subcategory Name</th>
                                    <th class="sorting" tabindex="0" rowspan="1" colspan="1" style="width: 40px;" aria-label="thumbnailUrl: activate to sort column ascending">Thumbnail</th>
                                    <th class="sorting" tabindex="0" rowspan="1" colspan="1" style="width: 100px;" aria-label="seasons: activate to sort column ascending">Seasons</th>
                                    <th class="sorting" tabindex="0" rowspan="1" colspan="1" style="width: 200px;" aria-label="actions: activate to sort column ascending">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($subCategories as $subCategory)
                                    <tr>
                                        <td>{{ $subCategory->name }}</td>
                                        <td><img src="{{ $subCategory->thumbnailUrl }}" height="60px" width="60px" alt="Subcategory Thumbnail"></td>
                                        <td>
                                            <!-- Display seasons for the subcategory -->
                                            @forelse($subCategory->seasons as $season)
                                                <div>
                                                    <span style="margin-right: 50px;" align="left">{{ $season->name }}</span>
                                                    <button type="button" class="btn btn-sm btn-icon item-edit editSeasonButton" data-id="{{ $season->id }}"><i class="bx bxs-edit"></i></button>
                                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteSeasonButton" data-id="{{ $season->id }}"><i class="bx bxs-trash text-danger"></i></button>
                                                </div>
                                            @empty
                                                <span> no available seasons</span>
                                            @endforelse
                                        </td>
                                        <td>
                                            <!-- Edit and delete buttons for subcategory -->
                                            <button type="button" style="margin-right: 50px;" class="btn btn-sm btn-primary  editButton" data-id="{{ $subCategory->id }}">edit</button>
                                            <button type="button" style="margin-right: 50px;" class="btn btn-sm btn-danger  deleteButton pr-4" data-id="{{ $subCategory->id }}">delete</button>
                                            <button type="button" class="btn btn-sm btn-info addButton" data-id="{{ $subCategory->id }}">Add Season</button>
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

    <div class="modal" id="addSeasonModal" tabindex="-1" role="dialog" >
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add season</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="subCategoryForm" action="{{route("store-season")}}"  class="row g-3" method="POST" >
                        @csrf

                        <div class="col-12">
                            <h6 class="fw-semibold">Details</h6>
                            <hr class="mt-0" />
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="name">Season Number</label>
                            <input type="number" id="season_number" class="form-control" placeholder="Season Number" name="season_number" required/>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label" for="name">Season Name</label>
                            <input type="text" id="name" class="form-control" placeholder="season name" name="name" required/>
                        </div>
                        <input type="text" id="subcategoryIdAdding" class="hidden" name="subcategoryId" value="" hidden="" />

                        <div class="col-12">
                            <button type="submit" name="submitButton" class="btn btn-primary">Submit</button>
                        </div>
                    </form>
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
                var subcategoryId = $(this).data('id');

                // Redirect or perform other actions for editing
                window.location.href = '{{ url('/') }}/sub-categories/' + subcategoryId +'/edit';
            });
            $('#DataTables_Table_0').on('click', '.editSeasonButton', function() {
                var seasonId = $(this).data('id');

                // Redirect or perform other actions for editing
                window.location.href = '{{ url('/') }}/seasons/' + seasonId +'/edit';
            });
            // Delete button click event
// Delete button click event
            $('.deleteButton').on('click', function() {

                var subcategoryId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the subcategory.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: '{{ url('/') }}/sub-categories/' + subcategoryId +'/delete',
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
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
            // Delete button click event
            $('.deleteSeasonButton').on('click', function() {

                var seasonId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the season.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: '{{ url('/') }}/seasons/' + seasonId +'/delete',
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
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
        const addSeasonButtons = document.querySelectorAll('.addButton');

        // Attach click event listener to each button
        addSeasonButtons.forEach(button => {
            button.addEventListener('click', function() {
                // Get the subcategory id from the button's data-id attribute
                var subcategoryId = $(this).data('id');

                // Set the category id in the modal
                const subCategory = document.getElementById('subcategoryIdAdding');
                subCategory.setAttribute('value', subcategoryId);

                // Open the modal
                const addSeasonModal = new bootstrap.Modal(document.getElementById('addSeasonModal'));
                addSeasonModal.show();
            });
        });

    </script>
@endsection

