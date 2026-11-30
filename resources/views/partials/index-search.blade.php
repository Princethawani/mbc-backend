{{--
    GET search bar for paginated index pages.
    @param string $action       index route URL
    @param string $search       current ?q= value
    @param string $placeholder
    @param \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator
    @param string $noun         singular, e.g. "program"
    @param string $filters      optional extra form controls (raw HTML), rendered before the button
--}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
    <div class="card-body py-3">
        <form method="GET" action="{{ $action }}" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-merge flex-grow-1" style="max-width: 420px;">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ $placeholder }}" aria-label="Search">
            </div>
            {!! $filters ?? '' !!}
            <button type="submit" class="btn btn-primary">Search</button>
            @if(request()->query())
                <a href="{{ $action }}" class="btn btn-link text-muted">Clear</a>
            @endif
            <small class="text-muted ms-auto">
                {{ number_format($paginator->total()) }} {{ \Illuminate\Support\Str::plural($noun, $paginator->total()) }}
                @if($search !== '') matching “{{ $search }}” @endif
            </small>
        </form>
    </div>
</div>
