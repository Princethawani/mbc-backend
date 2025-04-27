@extends('layouts.app')

@section('title', env('APP_NAME').": Categories")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />

@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .card {
            width: 333px; /* Set the desired width of the card */
            height: 300px; /* Set the desired height of the card */
        }
        .row-content {
            padding-bottom: 20px; /* Add bottom padding to the row */
        }

        .card-img-top {
            object-fit: cover; /* Ensure the image fills the available space */
            height: 200px; /* Set the desired height of the image */
        }
        .p-message{
            font-size: 18px; /* Adjust the font size as desired */
            color: #555; /* Set the desired text color */
        }
    </style>
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}

@endsection

@section('content')

    <div class="content-wrapper" style=" margin-top: -30px; margin-bottom: 10px;">
        <div>
            <div class="row g-3 mb-1">
                <div class="col-sm-6 col-xl-6">
                    <form id="program-search-form" class="form-inline col-12" method="POST" action="{{ route('search-category') }}">
                        @csrf
                        @method('POST')
                        <div class="input-group">
                            <input type="text" name="searchText" class="form-control " id="search-input" placeholder="Search program category" aria-label="Search">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-sm-6 col-xl-6">
                    <div class="col-10 d-flex justify-content-end">
                        <a href="{{ route('upload-category') }}" class="btn" style="background-color: #02964D; color: white;">Add Category</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="row">
        @if (session()->has('searchResults'))
            @php
                $searchResults = session()->get('searchResults');
            @endphp
            @forelse($searchResults as $category)
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="{{ $category->thumbnailUrl }}" class="card-img-top" alt="program Image">
                            <p class="card-text">{{ $category->name }}</p>
                            <hr/>
                            <div class="row">

                                <div class="col-md-6">
                                    <a href="{{route('edit-category',['id'=>$category->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></a>
                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$category->id}}"><i class="bx bxs-trash text-danger"></i></button>
                                </div>

                                <div class="col-md-6 ">
                                    <div class="d-flex align-middle justify-content-between ml-b">
                                        <a href="{{ route('show-category', ['id' => $category->id]) }}" type="button" class="btn btn-sm btn-icon item-show showButton"><i class="fa-solid fa-eye"></i></a>
                                    </div>
                                </div>
                            </div>
                    </div>
                </div>

            @empty
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Sorry, there are no results matching your search.</h5>
                        </div>
                    </div>
                </div>

            @endforelse
        <!-- Display pagination links -->
            <div class="d-flex justify-content-center mt-4">
                {{ $searchResults->links() }}
            </div>
        @else
            @foreach($categories as $category)
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="{{ $category->thumbnailUrl }}" class="card-img-top" alt="program Image">
                            <p class="card-text">{{ $category->name }}</p>
                            <hr/>
                            <div class="row">

                                <div class="col-md-6">
                                    <a href="{{route('edit-category',['id'=>$category->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></a>
                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$category->id}}"><i class="bx bxs-trash text-danger"></i></button>
                                    <a href="{{ route('show-category', ['id' => $category->id]) }}" type="button" class="btn btn-lg btn-icon item-show showButton"><i class="fa-solid fa-eye"></i></a>

                                </div>
                            </div>
                    </div>
                </div>
            @endforeach
            <!-- Display pagination links -->
                <div class="d-flex justify-content-center mt-4">
                    {{ $categories->links() }}
                </div>
        @endif
    </div>
@endsection


@section('vendors-js')
    {{-- add javascript resource links used in current page--}}
     <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>

@endsection

@section('page-js')
    {{-- add javascript resource links and script tag for thes current page--}}
    <script src="{{asset('')}}cms/js/dashboards-ecommerce.js"></script>
    {{--    <script src="{{asset('')}}cms/js/ui-cards-analytics.js"></script>--}}
    <script>
        $(document).ready(function() {
            // When the category selection changes
            $('.deleteButton').on('click', function() {

                var categoryId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the category.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: 'https://dev.imosys.mw/mbc/categories/' + categoryId +'/delete',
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

    <script>

    </script>
@endsection

