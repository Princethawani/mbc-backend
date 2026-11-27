@extends('layouts.app')

@section('title', env('APP_NAME').": Programs")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />

@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
       

    .btn-close-custom {
        background: none;
        border: none;
        font-size: 20px;
        color: #dc3545; /* Red color for close button */
        cursor: pointer;
        transition: all 0.3s ease-in-out;
    }

    .btn-close-custom:hover {
        color: #c82333; /* Darker red on hover */
        transform: scale(1.2); /* Slight zoom effect */
    }

        .card {
            width: 300px; /* Set the desired width of the card */
            height: 400px; /* Set the desired height of the card */
            padding: 0px;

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
                    <form id="program-search-form" class="form-inline col-12" method="POST" action="{{ route('search-program') }}">
                        @csrf
                        @method('POST')
                        <div class="input-group">
                            <input type="text" name="searchText" class="form-control " id="search-input" placeholder="Search program" aria-label="Search">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-sm-6 col-xl-6">
                    <div class="col-10 d-flex justify-content-end">
                        <a href="{{ route('upload-program') }}" class="btn" style="background-color: #02964D; color: white;">Upload program</a>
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
            @forelse($searchResults as $program)
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="{{ $program->thumbnailUrl }}" class="card-img-top" alt="program Image">
                        <div class="card-body">
                            <h5 class="card-title">{{ $program->title }}</h5>
                            <p class="card-text">{{ Str::limit($program->description, 100) }}</p>
                            <hr/>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted">{{ $program->category->name }}</span>
                                <div>
                                    <a href="{{route('edit-program',['id'=>$program->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton" ><i class="bx bxs-edit"></i></a>
                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$program->id}}"><i class="bx bxs-trash text-danger"></i></button>

                                </div>
                            </div>

                            <div class="row d-flex justify-content-between">
                                <div class="col-md-6">
                                    <span>views: {{$program->viewer_count}} </span>
                                </div>
                                <div class="col-md-6" align="right">
                                    <button type="button" class="btn btn-sm btn-info watch"  data-video="{{$program->videoUrl}}">Watch</button>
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
                @foreach($programs as $program)
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <img src="{{ $program->thumbnailUrl }}" class="card-img-top" alt="program Image">
                                <div class="card-body">
                                    <h5 class="card-title">{{ $program->title }}</h5>
                                    <p class="card-text">{{ Str::limit($program->description, 100) }}</p>
                                    <hr/>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted">{{ $program->category->name ?? null }}</span>
                                    </div>
                                    <div class="row d-flex justify-content-between">
                                        <div class="col-md-6">
                                            <span>views: {{$program->viewer_count}} </span>
                                        </div>
                                        <div class="col-md-6" align="right">
                                            <button type="button" class="btn btn-sm btn-info watch"  data-video="{{$program->videoUrl}}">Watch</button>
                                        </div>
                                    </div>
{{--                                    <div class="mt-2 text-center">--}}
{{--                                        <a href="javascript:void(0);" class="text-primary view-comments" data-id="{{ $program->id }}" data-title="{{ $program->title }}">--}}
{{--                                            View Comments (<span id="comment-count-{{ $program->id }}">Loading...</span>)--}}
{{--                                        </a>--}}
{{--                                    </div>                                                                --}}
                                </div>
                            </div>
                        </div>
                    @endforeach
                <!-- Display pagination links -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $programs->links() }}
                    </div>
        @endif
    </div>

    <!-- Viewing Comments Modal -->
    <div class="modal fade" id="commentsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="programTitle"></h5>
                    <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="commentsSection" class="p-3 border rounded bg-light" style="max-height: 300px; overflow-y: auto;">
                        <p class="text-muted">Loading comments...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--END OF Modal-->

    <!--END OF Modal-->

    <!-- Viewing Program Video Modal -->
    <div class="modal" id="videoModal" tabindex="-1" role="dialog" >
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Program Video</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                <div class="modal-body">
                    <video id="programVideo" src="" controls height="80%" width="100%"></video>
                </div>
            </div>
        </div>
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

                var programId = $(this).data('id');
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
                            url: 'https://dev.imosys.mw/mbc/programs/' + programId +'/delete',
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
        // Get the button elements
        const watchButtons = document.querySelectorAll('.watch');

        // Attach click event listener to each button
        watchButtons.forEach(button => {
            button.addEventListener('click', function() {
                // Get the video URL from the button's data-video attribute
                const videoUrl = this.getAttribute('data-video');

                // Set the video source in the modal
                const videoElement = document.getElementById('programVideo');
                videoElement.setAttribute('src', videoUrl);

                // Open the modal
                const videoModal = new bootstrap.Modal(document.getElementById('videoModal'));
                videoModal.show();
            });
        });


    </script>

    {{-- <script>
        $(document).ready(function(){
            $(".view-comments").click(function(){
                const programId = $(this).data("id")
                const programTitle = $(this).data("title")


                $("#programTitle").text(`Comments for: ${programTitle}`);
                $("#commentsModal").modal("show");

                $.ajax({
                    url: "/api/comments/" + programId,
                    method: "GET",
                    success: function(response) {
                        let commentsHtml = "";
                        if(response.data.length > 0) {
                            response.data.forEach(comment => {
                                commentsHtml += `
                                    <div class="mb-2 p-2 border-bottom">
                                        <strong>${comment.user_name}</strong>
                                        <p class="mb-0">${comment.content}</p>
                                        <a href="/comments/${comment.id}" class="text-primary">View Comment</a>
                                        <small class="text-muted d-block">${comment.created_at}</small>
                                    </div>`;
                            });
                        } else {
                            commentsHtml = "<p class='text-muted'>No comments available.</p>";
                        }
                        $("#commentsSection").html(commentsHtml);
                    },
                    error: function() {
                        $("#commentsSection").html("<p class='text-danger'>Failed to load comments.</p>");
                    }
                });
                
            });
        });

    </script> --}}

    <script>
        $(document).ready(function(){
            $(".view-comments").click(function(){
                const programId = $(this).data("id");
                const programTitle = $(this).data("title");
    
                $("#programTitle").text("Comments for: " + programTitle);
                $("#commentsModal").modal("show");
    
                $.ajax({
                    url: 'https://dev.imosys.mw/mbc/comments/' + programId, 
                    method: "GET",
                    success: function(response) {
                        let commentsHtml = "";
                        if (response.data.length > 0) {
                            response.data.forEach(comment => {
                                commentsHtml += `
                                    <div class="mb-2 p-2 border-bottom">
                                        <strong>${comment.user_name}</strong>
                                        <p class="mb-0">${comment.content}</p>
                                        <small class="text-muted d-block">${new Date(comment.created_at).toLocaleString()}</small>
                                    </div>`;
                            });
                        } else {
                            commentsHtml = "<p class='text-muted'>No comments available.</p>";
                        }
                        $("#commentsSection").html(commentsHtml);
                    },
                    error: function() {
                        $("#commentsSection").html("<p class='text-danger'>Failed to load comments.</p>");
                    }
                });
            });
    
            // Fetch and update comment count for each program
            $(".view-comments").each(function() {
                const programId = $(this).data("id");
                $.ajax({
                    url: 'https://dev.imosys.mw/mbc/comments/' + programId,
                    method: "GET",
                    success: function(response) {
                        $("#comment-count-" + programId).text(response.data.length);
                    },
                    error: function() {
                        $("#comment-count-" + programId).text("0");
                    }
                });
            });
        });
    </script>
    
    
@endsection

