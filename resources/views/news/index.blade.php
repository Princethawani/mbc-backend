@extends('layouts.app')

@section('title', env('APP_NAME').": News")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/apex-charts/apex-charts.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />

@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .card {
            width: 333px;
            height: 300px;
            overflow: hidden;
        }

        .row-content {
            padding-bottom: 20px;
        }

        .p-message{
            font-size: 18px;
            color: #555;
        }
        .card-text-container1 {
            max-height: 100px;
            overflow: hidden;
        }
        .no-shadow:focus {
            box-shadow: none !important;
            outline: none !important;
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
                    <form id="program-search-form" class="form-inline col-12" method="POST" action="{{ route('search-news') }}">
                        @csrf
                        @method('POST')
                        <div class="input-group">
                            <input type="text" name="searchText" class="form-control " id="search-input" placeholder="Search news" aria-label="Search">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-sm-6 col-xl-6">
                    <div class="col-10 d-flex justify-content-end">
                        <a href="{{ route('upload-news') }}" class="btn btn-primary">Upload News</a>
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
    <div class="row g-3">
        @if (session()->has('searchResults'))
            @php
                $searchResults = session()->get('searchResults');
            @endphp
            @forelse($searchResults as $news)
                <div class="col-md-4 ">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">{{ $news->title }}</h5>
                            <div class="card-context-container1">
                                <p class="card-text">{{ Str::limit($news->content, 200) }}</p>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted">{{ $news->author }}</span>
                                <div>
                                    <a href="{{route('read-news',['id'=>$news->id])}}"  class="btn btn-sm btn-info readButton">read</a>
                                    <a href="{{route('edit-news',['id'=>$news->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></a>
                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$news->id}}"><i class="bx bxs-trash text-danger"></i></button>
                                </div>
                            </div>

                            <div class="row d-flex justify-content-between">
                                <div class="col-md-6">
                                    <span>comments: {{$news->comment_count}}</span>
                                </div>
                                <div class="col-md-6">
                                    <span>reactions: {{$news->reaction_count}} </span>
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
            @foreach($newsArticles as $news)
                <div class="col-md-4 ">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">{{ $news->title }}</h5>
                            <div class="card-context-container1">
                                <p class="card-text">{{ Str::limit($news->content, 200) }}</p>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted">{{ $news->author }}</span>
                                <div>
                                    <a href="{{route('read-news',['id'=>$news->id])}}"  class="btn btn-sm btn-info readButton">read</a>
                                    <a href="{{route('edit-news',['id'=>$news->id])}}" type="button" class="btn btn-sm btn-icon item-edit editButton" ><i class="bx bxs-edit"></i></a>
                                    <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$news->id}}"><i class="bx bxs-trash text-danger"></i></button>

                                </div>
                            </div>

                            <div class="row d-flex justify-content-between">
                                <div class="col-md-6">
                                    <span>comments: {{$news->comment_count}}</span>
                                </div>
                                <div class="col-md-6">
                                    <span>reactions: {{$news->reaction_count}} </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @endforeach
        <!-- Display pagination links -->
            <div class="d-flex justify-content-center mt-4">
                {{ $newsArticles->links() }}
            </div>
        @endif
    </div>
@endsection


@section('vendors-js')
    {{-- add javascript resource links used in current page--}}
    <script src="{{asset('')}}cms/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/chartjs/chartjs.js"></script>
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

                var newsId = $(this).data('id');
                // Show confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to delete the news.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform deletion logic
                        $.ajax({
                            url: 'https://dev.imosys.mw/mbc/news/' + newsId +'/delete',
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

