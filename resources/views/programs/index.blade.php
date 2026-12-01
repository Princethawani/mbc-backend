@extends('layouts.app')

@section('title', config('app.name').": Programs")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .program-card { border-radius: 15px; overflow: hidden; transition: transform .15s ease, box-shadow .15s ease; }
        .program-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1.25rem rgba(0,0,0,.08) !important; }
        .program-media { position: relative; display: block; width: 100%; padding: 0; border: 0; background: #111; }
        .program-thumb { aspect-ratio: 16 / 9; object-fit: cover; width: 100%; display: block; }
        .program-thumb-placeholder { aspect-ratio: 16 / 9; background: linear-gradient(135deg, #941e25, #5c1217); }
        .program-play {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            background: rgba(0,0,0,.25); opacity: 0; transition: opacity .15s ease;
        }
        .program-media:hover .program-play, .program-media:focus-visible .program-play { opacity: 1; }
        .program-play i { font-size: 3.5rem; color: #fff; }
        .line-clamp-2 { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
    </style>
@endsection

@section('content')
    @php
        $categoryFilter = '<select name="category" class="form-select" style="max-width: 220px;" aria-label="Filter by category" onchange="this.form.submit()">'
            . '<option value="">All categories</option>';
        foreach ($categories as $cat) {
            $categoryFilter .= '<option value="' . e($cat->id) . '"' . ((string) $categoryId === (string) $cat->id ? ' selected' : '') . '>' . e($cat->name) . '</option>';
        }
        $categoryFilter .= '</select>';
        $approvalInfo = \App\Services\Approvals::latestFor('program', $programs->pluck('id'));
    @endphp

    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1">Programs</h4>
                <p class="text-muted mb-0">On-demand videos available in the app.</p>
            </div>
            <a href="{{ route('upload-program') }}" class="btn btn-primary"><i class="bx bx-upload me-1"></i>Upload program</a>
        </div>

        @include('partials.flash-alerts')

        <div class="row g-4 mb-4">
            <div class="col-sm-4">
                @include('partials.stat-card', ['label' => 'Programs', 'icon' => 'bx-video', 'value' => number_format($stats['programs'])])
            </div>
            <div class="col-sm-4">
                @include('partials.stat-card', ['label' => 'Categories', 'icon' => 'bx-category', 'value' => number_format($stats['categories'])])
            </div>
            <div class="col-sm-4">
                @include('partials.stat-card', ['label' => 'Unique viewers', 'icon' => 'bx-user-check', 'value' => number_format($stats['viewers'])])
            </div>
        </div>

        @include('partials.index-search', [
            'action' => route('programs'), 'search' => $search, 'placeholder' => 'Search by title or description…',
            'paginator' => $programs, 'noun' => 'program', 'filters' => $categoryFilter,
        ])

        <div class="row g-4">
            @forelse($programs as $program)
                <div class="col-sm-6 col-lg-4 col-xxl-3">
                    <div class="card program-card border-0 shadow-sm h-100">
                        <button type="button" class="program-media watch" data-video="{{ $program->videoUrl }}" data-title="{{ $program->title }}"
                                aria-label="Watch {{ $program->title }}" @if(!$program->videoUrl) disabled @endif>
                            @if($program->thumbnailUrl)
                                <img src="{{ $program->thumbnailUrl }}" class="program-thumb" alt="" loading="lazy">
                            @else
                                <div class="program-thumb-placeholder"></div>
                            @endif
                            @if($program->videoUrl)
                                <span class="program-play"><i class="bx bx-play-circle"></i></span>
                            @endif
                        </button>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @if($program->category)
                                    <a href="{{ route('programs', ['category' => $program->category->id]) }}" class="badge bg-label-primary">{{ $program->category->name }}</a>
                                @else
                                    <span class="badge bg-label-secondary">Uncategorised</span>
                                @endif
                            </div>
                            <h5 class="card-title line-clamp-2 mb-2">{{ $program->title }}</h5>
                            <div class="mb-2">@include('partials.approval-badge', ['status' => $program->approval_status, 'approval' => $approvalInfo[$program->id] ?? null])</div>
                            <p class="card-text text-muted small line-clamp-2 mb-3">{{ $program->description }}</p>
                            <div class="d-flex gap-3 text-muted small mt-auto">
                                <span title="Unique viewers"><i class="bx bx-show me-1"></i>{{ number_format($program->viewer_count) }} {{ \Illuminate\Support\Str::plural('view', $program->viewer_count) }}</span>
                                @if($program->created_at)
                                    <span title="Uploaded"><i class="bx bx-calendar me-1"></i>{{ \App\Helpers\Helper::DisplayDate($program->created_at) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-primary watch" data-video="{{ $program->videoUrl }}" data-title="{{ $program->title }}" @if(!$program->videoUrl) disabled @endif>
                                <i class="bx bx-play me-1"></i>Watch
                            </button>
                            <div class="d-flex gap-1">
                                <a href="{{ route('edit-program', ['id' => $program->id]) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bx bx-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger js-delete" title="Delete" aria-label="Delete"
                                        data-url="{{ route('delete-program', ['id' => $program->id]) }}" data-name="“{{ \Illuminate\Support\Str::limit($program->title, 40) }}”">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                @include('partials.empty-state', [
                    'icon' => 'bx-video-off',
                    'message' => request()->query() ? 'No programs match your filters.' : 'No programs uploaded yet.',
                    'clearUrl' => request()->query() ? route('programs') : null,
                ])
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $programs->links() }}
        </div>
    </div>

    <div class="modal fade" id="videoModal" tabindex="-1" aria-labelledby="videoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="videoModalLabel">Program video</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 bg-black">
                    <video id="programVideo" controls playsinline class="w-100 d-block" style="max-height: 70vh;"></video>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    @include('partials.delete-confirm-script')
    <script>
        (function () {
            const modalEl = document.getElementById('videoModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            const video = document.getElementById('programVideo');
            const title = document.getElementById('videoModalLabel');

            document.querySelectorAll('.watch').forEach(button => {
                button.addEventListener('click', () => {
                    title.textContent = button.dataset.title || 'Program video';
                    video.src = button.dataset.video;
                    modal.show();
                    video.play().catch(() => {});
                });
            });

            // Stop playback when the modal closes, otherwise audio keeps running in the background.
            modalEl.addEventListener('hidden.bs.modal', () => {
                video.pause();
                video.removeAttribute('src');
                video.load();
            });
        })();
    </script>
@endsection
