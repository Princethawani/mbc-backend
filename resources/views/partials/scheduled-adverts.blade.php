{{--
    Shared listing for scheduled adverts (video and radio).
    @param string $heading, $intro, $noun
    @param string $media          "video" | "audio"
    @param string $mediaField     model attribute holding the file URL
    @param string $indexRoute, $uploadRoute, $editRoute, $deleteRoute
    @param \Illuminate\Pagination\LengthAwarePaginator $advertisements
    @param array  $stats          total|live|scheduled|ended
    @param string $search, ?string $status
--}}
@php
    $today = \Carbon\Carbon::today();
    $parse = function ($value) {
        if (empty($value)) return null;
        try { return \Carbon\Carbon::parse($value)->startOfDay(); } catch (\Throwable $e) { return null; }
    };
    $mediaUrl = fn ($path) => $path ? url($path) : null;
    $approvalInfo = \App\Services\Approvals::latestFor($approvalType, $advertisements->pluck('id'));
    $tabs = [
        ''          => ['All',       $stats['total']],
        'live'      => ['Live now',  $stats['live']],
        'scheduled' => ['Scheduled', $stats['scheduled']],
        'ended'     => ['Ended',     $stats['ended']],
    ];
    $badges = [
        'live'      => ['bg-label-success',   'Live'],
        'scheduled' => ['bg-label-info',      'Scheduled'],
        'ended'     => ['bg-label-secondary', 'Ended'],
        'unknown'   => ['bg-label-warning',   'No schedule'],
    ];
@endphp

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1">{{ $heading }}</h4>
            <p class="text-muted mb-0">{{ $intro }}</p>
        </div>
        <a href="{{ route($uploadRoute) }}" class="btn btn-primary"><i class="bx bx-upload me-1"></i>Upload {{ $noun }}</a>
    </div>

    @include('partials.flash-alerts')

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            @include('partials.stat-card', ['label' => 'Total ' . \Illuminate\Support\Str::plural($noun), 'icon' => $media === 'video' ? 'bx-movie-play' : 'bx-radio', 'value' => number_format($stats['total'])])
        </div>
        <div class="col-sm-6 col-xl-3">
            @include('partials.stat-card', ['label' => 'Live now', 'icon' => 'bx-broadcast', 'tone' => 'success', 'value' => number_format($stats['live']), 'sub' => 'Currently inside their run dates'])
        </div>
        <div class="col-sm-6 col-xl-3">
            @include('partials.stat-card', ['label' => 'Scheduled', 'icon' => 'bx-calendar-event', 'tone' => 'warning', 'value' => number_format($stats['scheduled']), 'sub' => 'Starting in the future'])
        </div>
        <div class="col-sm-6 col-xl-3">
            @include('partials.stat-card', ['label' => 'Ended', 'icon' => 'bx-calendar-x', 'tone' => 'secondary', 'value' => number_format($stats['ended']), 'sub' => 'Past their end date'])
        </div>
    </div>

    <ul class="nav nav-pills flex-wrap gap-2 mb-3">
        @foreach($tabs as $key => [$label, $count])
            <li class="nav-item">
                <a class="nav-link {{ (string) $status === (string) $key ? 'active' : '' }}"
                   href="{{ route($indexRoute, array_filter(['status' => $key, 'q' => $search])) }}">
                    {{ $label }} <span class="badge rounded-pill bg-white text-dark ms-1">{{ number_format($count) }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @include('partials.index-search', [
        'action' => route($indexRoute), 'search' => $search, 'placeholder' => 'Search by title…',
        'paginator' => $advertisements, 'noun' => $noun,
        'filters' => $status ? '<input type="hidden" name="status" value="' . e($status) . '">' : '',
    ])

    <div class="row g-4">
        @forelse($advertisements as $advert)
            @php
                $start = $parse($advert->startDate);
                $end = $parse($advert->endDate);
                if (!$start || !$end) { $state = 'unknown'; }
                elseif ($today->lt($start)) { $state = 'scheduled'; }
                elseif ($today->gt($end)) { $state = 'ended'; }
                else { $state = 'live'; }
                [$badgeClass, $badgeText] = $badges[$state];
                $src = $mediaUrl($advert->{$mediaField});
            @endphp
            <div class="col-sm-6 col-xl-4">
                <div class="card advert-card border-0 shadow-sm h-100">
                    @if($media === 'video')
                        @if($src)
                            <video src="{{ $src }}" class="advert-video" controls preload="metadata"></video>
                        @else
                            <div class="advert-video d-flex align-items-center justify-content-center text-white-50"><i class="bx bx-video-off fs-1"></i></div>
                        @endif
                    @endif
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h5 class="card-title mb-0 text-truncate" title="{{ $advert->title }}">{{ $advert->title }}</h5>
                            <span class="badge {{ $badgeClass }} flex-shrink-0">{{ $badgeText }}</span>
                        </div>
                        <div class="mb-2">@include('partials.approval-badge', ['status' => $advert->approval_status, 'approval' => $approvalInfo[$advert->id] ?? null])</div>
                        <small class="text-muted mb-3">
                            <i class="bx bx-calendar me-1"></i>
                            {{ $start ? $start->format('d M Y') : '—' }} → {{ $end ? $end->format('d M Y') : '—' }}
                            @if($state === 'live')
                                · {{ $today->diffInDays($end) }} {{ \Illuminate\Support\Str::plural('day', $today->diffInDays($end)) }} left
                            @elseif($state === 'scheduled')
                                · starts in {{ $today->diffInDays($start) }} {{ \Illuminate\Support\Str::plural('day', $today->diffInDays($start)) }}
                            @endif
                        </small>
                        @if($media === 'audio')
                            <div class="mt-auto">
                                @if($src)
                                    <audio controls preload="none" class="w-100"><source src="{{ $src }}"></audio>
                                @else
                                    <p class="text-muted small mb-0">No audio file attached.</p>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="card-footer bg-transparent border-top d-flex justify-content-end gap-1">
                        <a href="{{ route($editRoute, ['id' => $advert->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit me-1"></i>Edit</a>
                        <button type="button" class="btn btn-sm btn-outline-danger js-delete"
                                data-url="{{ route($deleteRoute, ['id' => $advert->id]) }}" data-name="“{{ \Illuminate\Support\Str::limit($advert->title, 40) }}”">
                            <i class="bx bx-trash me-1"></i>Delete
                        </button>
                    </div>
                </div>
            </div>
        @empty
            @include('partials.empty-state', [
                'icon' => $media === 'video' ? 'bx-movie-play' : 'bx-radio',
                'message' => request()->query() ? 'No ' . \Illuminate\Support\Str::plural($noun) . ' match your filters.' : 'No ' . \Illuminate\Support\Str::plural($noun) . ' uploaded yet.',
                'clearUrl' => request()->query() ? route($indexRoute) : null,
            ])
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $advertisements->links() }}
    </div>
</div>
