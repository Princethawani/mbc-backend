@extends('layouts.app')

@section('title', env('APP_NAME').": Adverts")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />

@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .card {
            width: 335px; /* Set the desired width of the card */
            height: 400px; /* Set the desired height of the card */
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
            <div class="row g-2 mb-1">
                <div class="col-sm-6 col-xl-6">
                    <form id="advert-search-form" class="form-inline col-12" method="POST" action="{{ route('search-advert') }}">
                        @csrf
                        @method('POST')
                        <div class="input-group">
                            <input type="text" name="searchText" class="form-control " id="search-input" placeholder="Search advert" aria-label="Search">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-sm-6 col-xl-6">
                    <div class="col-10 d-flex justify-content-end">
                        <a href="{{ route('upload-advert') }}" class="btn" style="background-color: #02964D; color: white;">Upload advert</a>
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
                @forelse($searchResults as $advertisement)
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <video src="{{ $advertisement->videoUrl }}" class="card-video" controls></video>
                            <div class="card-body">
                                <h5 class="card-title">{{ $advertisement->title }}</h5>
                                <hr/>
                                <div class="row">
                                    <a href="{{route('edit-advert',['id'=>$advertisement->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></a>
                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$advertisement->id}}"><i class="bx bxs-trash text-danger"></i></button>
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
                @foreach($advertisements as $advertisement)
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <video src="{{ $advertisement->videoUrl }}" class="card-video" controls></video>
                            <div class="card-body">
                                <h5 class="card-title">{{ $advertisement->title }}</h5>
                                <hr/>
                                <div class="row">
                                <div class="d-flex justify-content-center gap-2">
                                            <a href="{{route('edit-advert',['id'=>$advertisement->id])}}" 
                                               class="btn btn-sm btn-outline-primary editButton">
                                               <i class="bx bxs-edit"></i> Edit
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-danger deleteButton" 
                                                    data-id="{{$advertisement->id}}">
                                                <i class="bx bxs-trash"></i> Delete
                                            </button>
                                        </div>
                                    {{-- <div class="row">

                                        <a href="{{route('edit-advert',['id'=>$advertisement->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></a>
                                        <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$advertisement->id}}"><i class="bx bxs-trash text-danger"></i></button>
                                    </div> --}}
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                <!-- Display pagination links -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $advertisements->links() }}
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

                var advertId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the advert.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: 'https://www.portal.mbc.mw/advertisements/' + advertId +'/delete',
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

