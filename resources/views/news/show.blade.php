@extends('layouts.app')

@section('title', config('app.name').": News")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/apex-charts/apex-charts.css" />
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
    <article class="news-article">
        <div class="article-image mb-1">
            <img src="{{$news->attachmentUrl}}" alt="News Article Image" class="img-fluid" width="100%" >
        </div>
        <div class="article-details mb-4">
            <h1 class="article-title mb-3">{{$news->title}}</h1>
            <p class="article-meta text-muted">
                Published on {{ \Carbon\Carbon::parse($news->created_at)->format('D j F Y \a\t H:i:s') }} | By {{$news->author}}
            </p>
            <p class="article-content">
                {{$news->content}}
            </p>
            <div class="article-attachments">
            </div>
        </div>
    </article>
    <section class="comments-section">
        <h2 class="comments-title mb-1">Comments:</h2>
        <ul class="comments-list list-unstyled">
            @foreach($comments as $comment)
                <li class="comment border p-0">
                    <div class="comment-meta text-muted ">
                        {{$comment->user->name}} | commented on {{ \Carbon\Carbon::parse($comment->created_at)->format('D j F Y \a\t H:i:s') }}
                    </div>
                    <p class="comment-content">
                        {{$comment->content}}
                    </p>
                </li>
            @endforeach
        </ul>
        @if ($comments->hasMorePages())
            <button class="btn btn-primary see-more-comments">See More</button>
        @endif
    </section>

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
            var page = 2; // Start with the next page (since the first page is already loaded)
            var loading = false;

            function loadMoreComments() {
                if (!loading) {
                    loading = true;
                    $.ajax({
                        url: "{{ route('load-comments', ['id' => $news->id]) }}", // Change this to your actual route for loading comments
                        data: { page: page },
                        type: "GET",
                        success: function(response) {
                            if (response && response.data && response.data.length > 0) {
                                var commentsHtml = "";
                                $.each(response.data, function(index, comment) {
                                    commentsHtml += '<li class="comment">' +
                                        '<div class="comment-meta">' +
                                        '<span class="comment-author">' + comment.user.name + '</span>' +
                                        '<span class="comment-date">' + comment.created_at + '</span>' +
                                        '</div>' +
                                        '<p class="comment-content">' + comment.content + '</p>' +
                                        '</li>';
                                });
                                $(".comments-list").append(commentsHtml);
                                page++;
                            }
                            if (response.next_page_url) {
                                loading = false;
                            } else {
                                $(".see-more-comments").hide();
                            }
                        },
                        error: function() {
                            loading = false;
                        }
                    });
                }
            }

            $(".see-more-comments").click(function() {
                loadMoreComments();
            });
        });
    </script>
@endsection

