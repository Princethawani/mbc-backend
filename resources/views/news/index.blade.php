@extends('layouts.app')

@section('title', config('app.name').": News")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .news-card { border-radius: 15px; overflow: hidden; transition: transform .15s ease, box-shadow .15s ease; }
        .news-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1.25rem rgba(0,0,0,.08) !important; }
        .news-thumb { aspect-ratio: 16 / 9; object-fit: cover; width: 100%; background: #f2f2f4; }
        .news-thumb-placeholder { aspect-ratio: 16 / 9; background: linear-gradient(135deg, #941e25, #5c1217); }
        .line-clamp-2, .line-clamp-3 { display: -webkit-box; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-2 { -webkit-line-clamp: 2; }
        .line-clamp-3 { -webkit-line-clamp: 3; }
    </style>
@endsection

@section('content')
    @php
        $isImage = fn ($url) => $url && preg_match('/\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i', $url);
        $approvalInfo = \App\Services\Approvals::latestFor('news', $newsArticles->pluck('id'));
    @endphp

    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1">News</h4>
                <p class="text-muted mb-0">Articles published to the app, with reader engagement.</p>
            </div>
            <a href="{{ route('upload-news') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Upload news</a>
        </div>

        @include('partials.flash-alerts')

        <div class="row g-4 mb-4">
            <div class="col-sm-4">
                @include('partials.stat-card', ['label' => 'Articles', 'icon' => 'bx-news', 'value' => number_format($stats['articles'])])
            </div>
            <div class="col-sm-4">
                @include('partials.stat-card', ['label' => 'Comments', 'icon' => 'bx-message-dots', 'value' => number_format($stats['comments'])])
            </div>
            <div class="col-sm-4">
                @include('partials.stat-card', ['label' => 'Reactions', 'icon' => 'bx-like', 'value' => number_format($stats['reactions'])])
            </div>
        </div>

        @include('partials.index-search', [
            'action' => route('news'), 'search' => $search, 'placeholder' => 'Search by title or author…',
            'paginator' => $newsArticles, 'noun' => 'article',
        ])

        <div class="row g-4">
            @forelse($newsArticles as $news)
                <div class="col-sm-6 col-xl-4">
                    <div class="card news-card border-0 shadow-sm h-100">
                        <a href="{{ route('read-news', ['id' => $news->id]) }}" aria-label="Read {{ $news->title }}">
                            @if($isImage($news->attachmentUrl))
                                <img src="{{ $news->attachmentUrl }}" class="news-thumb" alt="" loading="lazy">
                            @else
                                <div class="news-thumb-placeholder d-flex align-items-center justify-content-center">
                                    <i class="bx bx-news text-white" style="font-size: 3rem; opacity: .6;"></i>
                                </div>
                            @endif
                        </a>
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted mb-2">
                                {{ $news->author ?: 'Unknown author' }}
                                @if($news->created_at) · {{ \App\Helpers\Helper::DisplayDate($news->created_at) }} @endif
                            </small>
                            <h5 class="card-title line-clamp-2 mb-2">
                                <a href="{{ route('read-news', ['id' => $news->id]) }}" class="text-body">{{ $news->title }}</a>
                            </h5>
                            <div class="mb-2">@include('partials.approval-badge', ['status' => $news->approval_status, 'approval' => $approvalInfo[$news->id] ?? null])</div>
                            <p class="card-text text-muted line-clamp-3 mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($news->content), 220) }}</p>
                            <div class="d-flex gap-3 text-muted small mt-auto">
                                <span title="Comments"><i class="bx bx-message-dots me-1"></i>{{ number_format($news->comment_count) }}</span>
                                <span title="Reactions"><i class="bx bx-like me-1"></i>{{ number_format($news->reaction_count) }}</span>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center">
                            <a href="{{ route('read-news', ['id' => $news->id]) }}" class="btn btn-sm btn-outline-primary">Read</a>
                            <div class="d-flex gap-1">
                                <a href="{{ route('edit-news', ['id' => $news->id]) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bx bx-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger js-delete" title="Delete" aria-label="Delete"
                                        data-url="{{ route('delete-news', ['id' => $news->id]) }}" data-name="“{{ \Illuminate\Support\Str::limit($news->title, 40) }}”">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                @include('partials.empty-state', [
                    'icon' => 'bx-news',
                    'message' => $search !== '' ? 'No articles match “' . $search . '”.' : 'No news has been published yet.',
                    'clearUrl' => $search !== '' ? route('news') : null,
                ])
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $newsArticles->links() }}
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    @include('partials.delete-confirm-script')
@endsection
