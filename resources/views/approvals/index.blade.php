@extends('layouts.app')

@section('title', config('app.name').": Approvals")

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .approval-card { border-radius: 15px; }
        .approval-media { display: flex; flex-wrap: wrap; gap: .5rem; }
        .approval-media img { width: 160px; height: 90px; object-fit: cover; border-radius: 8px; background: #f2f2f4; }
        .approval-media video { width: 240px; max-height: 135px; border-radius: 8px; background: #111; }
        .approval-media audio { width: 280px; }
        .changes-table td { vertical-align: top; font-size: .875rem; }
        .changes-table .old { color: #a1acb8; text-decoration: line-through; }
        .clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .type-icon {
            width: 40px; height: 40px; flex-shrink: 0; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(148, 30, 37, .08); color: #941e25; font-size: 1.3rem;
        }
    </style>
@endsection

@section('content')
    @php
        $fieldLabels = [
            'title' => 'Title', 'content' => 'Text', 'author' => 'Author', 'description' => 'Description',
            'startDate' => 'Start date', 'endDate' => 'End date', 'categoryId' => 'Category',
            'subcategoryId' => 'Subcategory', 'seasonId' => 'Season',
            'videoUrl' => 'Video', 'audioUrl' => 'Audio', 'thumbnailUrl' => 'Thumbnail',
            'attachmentUrl' => 'Image 1', 'attachmentUrl2' => 'Image 2', 'attachmentUrl3' => 'Image 3',
        ];
        $isUrl = fn ($v) => is_string($v) && preg_match('~^(https?://|/?uploads/)~', $v);
        $tabUrl = fn ($params) => route('approvals.index', array_filter(array_merge(['department' => $department, 'status' => $status], $params)));
    @endphp

    <div class="content-wrapper">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Approvals</h4>
            <p class="text-muted mb-0">Content submitted by department staff. New items appear in the app once approved; edits stay live while you review them.</p>
        </div>

        @include('partials.flash-alerts')

        {{-- Department filter --}}
        <ul class="nav nav-pills flex-wrap gap-2 mb-3">
            <li class="nav-item">
                <a class="nav-link {{ $department ? '' : 'active' }}" href="{{ $tabUrl(['department' => null]) }}">
                    All departments <span class="badge rounded-pill bg-white text-dark ms-1">{{ $counts->sum() }}</span>
                </a>
            </li>
            @foreach($departments as $dept)
                <li class="nav-item">
                    <a class="nav-link {{ $department === $dept ? 'active' : '' }}" href="{{ $tabUrl(['department' => $dept]) }}">
                        {{ \App\Services\Approvals::DEPARTMENTS[$dept]['label'] }}
                        <span class="badge rounded-pill bg-white text-dark ms-1">{{ $counts[$dept] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Status filter --}}
        <div class="btn-group btn-group-sm mb-4" role="group" aria-label="Status">
            @foreach(['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Sent back'] as $key => $label)
                <a href="{{ $tabUrl(['status' => $key]) }}" class="btn btn-outline-secondary {{ $status === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        @forelse($requests as $req)
            @php
                $type = \App\Services\Approvals::TYPES[$req->approvable_type] ?? null;
                $record = $type ? ($records[$req->approvable_type][$req->approvable_id] ?? null) : null;
            @endphp
            <div class="card approval-card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 align-items-start">
                        <span class="type-icon"><i class="bx {{ $type['icon'] ?? 'bx-file' }}"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h5 class="mb-0">{{ $record->title ?? 'Item #' . $req->approvable_id }}</h5>
                                <span class="badge {{ $req->action === 'create' ? 'bg-label-primary' : 'bg-label-info' }}">
                                    {{ $req->action === 'create' ? 'New' : 'Changes' }}
                                </span>
                                <span class="badge bg-label-secondary">{{ $type['label'] ?? $req->approvable_type }}</span>
                                <span class="badge bg-label-secondary">{{ \App\Services\Approvals::DEPARTMENTS[$req->department]['label'] ?? $req->department }}</span>
                            </div>
                            <small class="text-muted">
                                Submitted by <strong>{{ optional($req->submitter)->name ?? 'unknown' }}</strong>
                                · {{ \App\Helpers\Helper::DisplayDate($req->updated_at, 'd M Y, H:i') }}
                                @if($req->status !== 'pending' && $req->reviewer)
                                    · {{ $req->status === 'approved' ? 'Approved' : 'Sent back' }} by <strong>{{ $req->reviewer->name }}</strong>
                                    {{ \App\Helpers\Helper::DisplayDate($req->reviewed_at, 'd M Y, H:i') }}
                                @endif
                            </small>

                            @if(!$record)
                                <div class="alert alert-secondary py-2 mt-3 mb-0">This item no longer exists.</div>
                            @else
                                {{-- What it looks like --}}
                                @if(!empty($record->description) || !empty($record->content))
                                    <p class="text-muted small clamp-3 mt-3 mb-0">{{ \Illuminate\Support\Str::limit(strip_tags($record->description ?? $record->content), 400) }}</p>
                                @endif
                                <div class="approval-media mt-3">
                                    @foreach($type['media'] as $column => $kind)
                                        @if(!empty($record->{$column}))
                                            @if($kind === 'image')
                                                <a href="{{ $record->{$column} }}" target="_blank" rel="noopener"><img src="{{ $record->{$column} }}" alt="{{ $fieldLabels[$column] ?? $column }}" loading="lazy"></a>
                                            @elseif($kind === 'video')
                                                <video src="{{ $record->{$column} }}" controls preload="metadata"></video>
                                            @else
                                                <audio src="{{ $record->{$column} }}" controls preload="none"></audio>
                                            @endif
                                        @endif
                                    @endforeach
                                </div>
                                @if(!empty($record->startDate) || !empty($record->endDate))
                                    <small class="text-muted d-block mt-2"><i class="bx bx-calendar me-1"></i>Runs {{ \App\Helpers\Helper::DisplayDate($record->startDate) }} → {{ \App\Helpers\Helper::DisplayDate($record->endDate) }}</small>
                                @endif

                                {{-- What changed (edits) --}}
                                @if($req->action === 'update' && !empty($req->changes))
                                    <div class="table-responsive mt-3">
                                        <table class="table table-sm changes-table mb-0">
                                            <thead><tr><th style="width: 140px;">Field</th><th>Before</th><th>After</th></tr></thead>
                                            <tbody>
                                            @foreach($req->changes as $field => $change)
                                                <tr>
                                                    <td class="fw-semibold">{{ $fieldLabels[$field] ?? $field }}</td>
                                                    <td class="old">
                                                        @if($isUrl($change['old'] ?? null)) previous file @else {{ \Illuminate\Support\Str::limit(strip_tags((string) ($change['old'] ?? '—')), 300) ?: '—' }} @endif
                                                    </td>
                                                    <td>
                                                        @if($isUrl($change['new'] ?? null))
                                                            <a href="{{ $change['new'] }}" target="_blank" rel="noopener">new file <i class="bx bx-link-external"></i></a>
                                                        @else
                                                            {{ \Illuminate\Support\Str::limit(strip_tags((string) ($change['new'] ?? '—')), 300) ?: '—' }}
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            @endif

                            @if($req->review_comment && $req->status !== 'pending')
                                <div class="alert {{ $req->status === 'rejected' ? 'alert-danger' : 'alert-success' }} py-2 mt-3 mb-0">
                                    <i class="bx bx-message-detail me-1"></i>{{ $req->review_comment }}
                                </div>
                            @endif
                        </div>

                        {{-- Actions --}}
                        <div class="d-flex flex-column gap-2 ms-md-auto" style="min-width: 150px;">
                            @if($req->status === 'pending' && $record)
                                <form method="POST" action="{{ route('approvals.approve', $req) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success w-100"><i class="bx bx-check me-1"></i>Approve</button>
                                </form>
                                <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                        data-action="{{ route('approvals.reject', $req) }}" data-title="{{ $record->title ?? '' }}">
                                    <i class="bx bx-undo me-1"></i>Send back
                                </button>
                            @elseif($req->status === 'pending')
                                <span class="text-muted small">Item deleted</span>
                            @endif
                            @if($record && $type)
                                <a href="{{ route($type['edit_route'], ['id' => $req->approvable_id]) }}" class="btn btn-sm btn-link text-muted">Open item</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm text-center py-5" style="border-radius: 15px;">
                <div class="card-body">
                    <i class="bx {{ $status === 'pending' ? 'bx-check-double' : 'bx-history' }} text-muted d-block mb-2" style="font-size: 3rem;"></i>
                    <p class="text-muted mb-0">{{ $status === 'pending' ? 'Nothing is waiting for approval.' : 'Nothing here yet.' }}</p>
                </div>
            </div>
        @endforelse

        <div class="d-flex justify-content-center mt-4">{{ $requests->links() }}</div>
    </div>

    {{-- Reject reason --}}
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content" id="rejectForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Send back</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-2">Tell the submitter what to change. They'll get it by email. A new item stays hidden from the app until it's fixed and approved.</p>
                    <label class="form-label" for="rejectComment">Reason</label>
                    <textarea class="form-control" id="rejectComment" name="comment" rows="4" maxlength="1000" required placeholder="e.g. The thumbnail is blurry; please upload a sharper image."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Send back</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('page-js')
    <script>
        document.getElementById('rejectModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('rejectForm').action = button.dataset.action;
            document.getElementById('rejectModalLabel').textContent = 'Send back: ' + (button.dataset.title || 'item');
            document.getElementById('rejectComment').value = '';
        });
        document.getElementById('rejectModal').addEventListener('shown.bs.modal', () => document.getElementById('rejectComment').focus());
    </script>
@endsection
