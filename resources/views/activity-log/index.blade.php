@extends('layouts.app')

@section('title', config('app.name').": Activity Log")

@section('page-css')
    <style>
        .log-card { border-radius: 15px; }
        #logTable td { vertical-align: top; }
        .log-avatar {
            width: 32px; height: 32px; flex-shrink: 0; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            background: #941e25; color: #fff; font-weight: 600; font-size: .8rem;
        }
        .log-details { background: #fafafa; border-radius: 8px; font-size: .85rem; }
        .log-details .old { color: #a1acb8; text-decoration: line-through; }
        .log-details dt { font-weight: 600; color: #566a7f; }
        .log-details dd { margin-bottom: .35rem; word-break: break-word; }
    </style>
@endsection

@section('content')
    @php
        $actionStyle = [
            'created' => 'bg-label-success', 'updated' => 'bg-label-info', 'deleted' => 'bg-label-danger',
            'approved' => 'bg-label-success', 'rejected' => 'bg-label-warning',
            'login' => 'bg-label-primary', 'logout' => 'bg-label-secondary', 'login_failed' => 'bg-label-danger',
            'granted' => 'bg-label-primary', 'generated' => 'bg-label-secondary', 'action' => 'bg-label-secondary',
        ];
        $fieldLabels = [
            'title' => 'Title', 'content' => 'Text', 'author' => 'Author', 'description' => 'Description',
            'startDate' => 'Start date', 'endDate' => 'End date', 'categoryId' => 'Category', 'subcategoryId' => 'Subcategory',
            'seasonId' => 'Season', 'videoUrl' => 'Video', 'audioUrl' => 'Audio', 'thumbnailUrl' => 'Thumbnail',
            'attachmentUrl' => 'Image 1', 'attachmentUrl2' => 'Image 2', 'attachmentUrl3' => 'Image 3',
        ];
        $show = function ($v) {
            if (is_array($v)) return json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (is_bool($v)) return $v ? 'yes' : 'no';
            if ($v === null || $v === '') return '—';
            return \Illuminate\Support\Str::limit(strip_tags((string) $v), 300);
        };
        $hasFilters = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    @endphp

    <div class="content-wrapper">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Activity Log</h4>
            <p class="text-muted mb-0">What staff have done in the portal: content changes, approvals, accounts and sign-ins. Entries are kept for {{ (int) config('activitylog.delete_records_older_than_days', 365) }} days.</p>
        </div>

        {{-- Filters --}}
        <div class="card log-card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('activity-log') }}" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small" for="q">Search</label>
                        <div class="input-group input-group-merge">
                            <span class="input-group-text"><i class="bx bx-search"></i></span>
                            <input type="search" id="q" name="q" class="form-control" value="{{ $filters['q'] }}" placeholder="Title, email, field…">
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small" for="section">Section</label>
                        <select id="section" name="section" class="form-select">
                            <option value="">All</option>
                            @foreach($sections as $key => $label)
                                <option value="{{ $key }}" {{ $filters['section'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small" for="action">Action</label>
                        <select id="action" name="action" class="form-select">
                            <option value="">All</option>
                            @foreach($actions as $key => $label)
                                <option value="{{ $key }}" {{ $filters['action'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="user">Person</label>
                        <select id="user" name="user" class="form-select">
                            <option value="">Everyone</option>
                            @foreach($people as $person)
                                <option value="{{ $person->id }}" {{ $filters['user'] === $person->id ? 'selected' : '' }}>{{ $person->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label small" for="from">From</label>
                        <input type="date" id="from" name="from" class="form-control px-2" value="{{ optional($filters['from'])->format('Y-m-d') }}">
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label small" for="to">To</label>
                        <input type="date" id="to" name="to" class="form-control px-2" value="{{ optional($filters['to'])->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-1 d-flex gap-1">
                        <button type="submit" class="btn btn-primary flex-grow-1" title="Apply filters"><i class="bx bx-filter-alt"></i></button>
                        @if($hasFilters)
                            <a href="{{ route('activity-log') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bx bx-x"></i></a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="card log-card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Entries</h5>
                <small class="text-muted">{{ number_format($activities->total()) }} {{ \Illuminate\Support\Str::plural('entry', $activities->total()) }}</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="logTable">
                    <thead>
                    <tr>
                        <th style="width: 150px;">When</th>
                        <th style="width: 200px;">Who</th>
                        <th>What</th>
                        <th style="width: 60px;"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($activities as $entry)
                        @php
                            $p = $entry->properties ?? collect();
                            $action = $p['action'] ?? 'action';
                            $changes = $p['changes'] ?? [];
                            $extra = $p['extra'] ?? [];
                            $who = $entry->causer;
                            $whoName = $who->name ?? ($action === 'login_failed' ? ($p['title'] ?? 'Unknown') : 'System');
                            $initials = collect(preg_split('/\s+/', trim($whoName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
                            $type = \App\Services\Approvals::TYPES[$entry->subject_type] ?? null;
                            $hasDetails = !empty($changes) || !empty($extra) || !empty($p['ip']);
                        @endphp
                        <tr>
                            <td class="text-nowrap">
                                <div>{{ \App\Helpers\Helper::DisplayDate($entry->created_at, 'd M Y') }}</div>
                                <small class="text-muted">{{ \App\Helpers\Helper::DisplayDate($entry->created_at, 'H:i:s') }}</small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="log-avatar" aria-hidden="true">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate">{{ $whoName }}</div>
                                        @if($who)<small class="text-muted text-truncate d-block">{{ $who->email }}</small>@endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <span class="badge {{ $actionStyle[$action] ?? 'bg-label-secondary' }}">{{ $actions[$action] ?? ucfirst($action) }}</span>
                                    <span class="badge bg-label-secondary">{{ $sections[$entry->log_name] ?? $entry->log_name }}</span>
                                    @if(!empty($extra['approval']))<span class="badge bg-label-warning">{{ $extra['approval'] }}</span>@endif
                                </div>
                                <div>
                                    {{ $entry->description }}
                                    @if($type && $entry->subject_id && $action !== 'deleted' && \Illuminate\Support\Facades\Route::has($type['edit_route']))
                                        <a href="{{ route($type['edit_route'], ['id' => $entry->subject_id]) }}" class="small ms-1" title="Open item"><i class="bx bx-link-external"></i></a>
                                    @endif
                                </div>
                                @if(!empty($extra['comment']))
                                    <small class="text-muted d-block"><i class="bx bx-message-detail me-1"></i>{{ $extra['comment'] }}</small>
                                @endif
                                @if($hasDetails)
                                    <div class="collapse mt-2" id="log-{{ $entry->id }}">
                                        <div class="log-details p-3">
                                            @if(!empty($changes))
                                                <table class="table table-sm mb-2">
                                                    <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                                                    <tbody>
                                                    @foreach($changes as $field => $change)
                                                        <tr>
                                                            <td class="fw-semibold">{{ $fieldLabels[$field] ?? $field }}</td>
                                                            <td class="old">{{ $show($change['old'] ?? null) }}</td>
                                                            <td>{{ $show($change['new'] ?? null) }}</td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            @endif
                                            <dl class="row mb-0">
                                                @foreach(collect($extra)->except(['approval', 'comment', 'input']) as $key => $value)
                                                    <dt class="col-sm-3">{{ \Illuminate\Support\Str::headline($key) }}</dt>
                                                    <dd class="col-sm-9">{{ $show($value) }}</dd>
                                                @endforeach
                                                @if(!empty($extra['input']))
                                                    <dt class="col-sm-3">Submitted</dt>
                                                    <dd class="col-sm-9">
                                                        @foreach($extra['input'] as $key => $value)
                                                            <div><span class="text-muted">{{ $key }}:</span> {{ $show($value) }}</div>
                                                        @endforeach
                                                    </dd>
                                                @endif
                                                @if(!empty($p['ip']))
                                                    <dt class="col-sm-3">IP address</dt><dd class="col-sm-9">{{ $p['ip'] }}</dd>
                                                @endif
                                                @if(!empty($p['agent']))
                                                    <dt class="col-sm-3">Browser</dt><dd class="col-sm-9 text-muted">{{ $p['agent'] }}</dd>
                                                @endif
                                            </dl>
                                        </div>
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($hasDetails)
                                    <button class="btn btn-sm btn-icon btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#log-{{ $entry->id }}" aria-expanded="false" aria-controls="log-{{ $entry->id }}" title="Details">
                                        <i class="bx bx-chevron-down"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-5">
                                <i class="bx bx-history d-block mb-2" style="font-size: 2.5rem;"></i>
                                {{ $hasFilters ? 'No activity matches these filters.' : 'No activity recorded yet.' }}
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-center mt-4">{{ $activities->links() }}</div>
    </div>
@endsection
