@extends('layouts.app')

@section('title', config('app.name').": Reports")

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .report-card { border-radius: 15px; }
        .report-icon {
            width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            background: #941e25; color: #fff; font-size: 1.4rem;
        }
    </style>
@endsection

@section('content')
    @php
        // Every date-ranged report is capped at 31 days by its controller.
        $reports = [
            ['id' => 'streams', 'route' => 'generate-streams-report', 'icon' => 'bx-broadcast',
             'title' => 'Live broadcasting', 'desc' => 'Live stream activity over a date range.', 'dates' => true, 'country' => true],
            ['id' => 'news', 'route' => 'generate-news-report', 'icon' => 'bx-news',
             'title' => 'News feed', 'desc' => 'News feed activity over a date range.', 'dates' => true, 'country' => true],
            ['id' => 'vod', 'route' => 'generate-vod-report', 'icon' => 'bx-movie-play',
             'title' => 'Video on demand', 'desc' => 'On-demand viewing over a date range.', 'dates' => true, 'country' => true],
            ['id' => 'times', 'route' => 'generate-times-report', 'icon' => 'bx-time-five',
             'title' => 'Time vs views', 'desc' => 'Views broken down by time of day.', 'dates' => false, 'country' => true],
            ['id' => 'mostViewed', 'route' => 'generate-mostViewedPrograms-report', 'icon' => 'bx-trending-up',
             'title' => 'Most streamed programs', 'desc' => 'Top live TV programs ranked by streams.', 'dates' => false, 'country' => false, 'entries' => true],
        ];
    @endphp

    <div class="content-wrapper">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Reports</h4>
            <p class="text-muted mb-0">Generate PDF reports. Each one opens in a new tab. Date ranges can cover up to 31 days.</p>
        </div>

        @include('partials.flash-alerts')

        <div class="row g-4">
            @foreach($reports as $report)
                <div class="col-md-6 col-xl-4">
                    <div class="card report-card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex gap-3 mb-3">
                                <span class="report-icon"><i class="bx {{ $report['icon'] }}"></i></span>
                                <div>
                                    <h5 class="mb-1">{{ $report['title'] }}</h5>
                                    <p class="text-muted small mb-0">{{ $report['desc'] }}</p>
                                </div>
                            </div>

                            <form class="report-form d-flex flex-column flex-grow-1" action="{{ route($report['route']) }}" method="POST" target="_blank" novalidate>
                                @csrf

                                @if($report['dates'])
                                    <div class="btn-group btn-group-sm mb-2 flex-wrap" role="group" aria-label="Date presets">
                                        <button type="button" class="btn btn-outline-secondary js-preset" data-days="7">Last 7 days</button>
                                        <button type="button" class="btn btn-outline-secondary js-preset" data-days="30">Last 30 days</button>
                                        <button type="button" class="btn btn-outline-secondary js-preset" data-preset="month">This month</button>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small" for="{{ $report['id'] }}From">From</label>
                                            <input type="date" id="{{ $report['id'] }}From" class="form-control js-from" name="fromDate" min="2023-05-01" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small" for="{{ $report['id'] }}To">To</label>
                                            <input type="date" id="{{ $report['id'] }}To" class="form-control js-to" name="toDate" min="2023-05-01" required>
                                        </div>
                                    </div>
                                    <div class="invalid-feedback d-block small js-range-error mb-2" hidden></div>
                                @endif

                                @if($report['country'])
                                    <div class="mb-2">
                                        <label class="form-label small" for="{{ $report['id'] }}Country">Country</label>
                                        <select class="form-select" id="{{ $report['id'] }}Country" name="country" required>
                                            <option value="all" selected>All countries</option>
                                            @foreach($countries as $country)
                                                @if($country->country)
                                                    <option value="{{ $country->country }}">{{ $country->country }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                @if(!empty($report['entries']))
                                    <div class="mb-2">
                                        <label class="form-label small" for="{{ $report['id'] }}Entries">Show</label>
                                        <select class="form-select" id="{{ $report['id'] }}Entries" name="entries" required>
                                            <option value="10" selected>Top 10</option>
                                            <option value="20">Top 20</option>
                                            <option value="50">Top 50</option>
                                        </select>
                                    </div>
                                @endif

                                <div class="mt-auto pt-2">
                                    <button type="submit" class="btn btn-primary w-100"><i class="bx bxs-file-pdf me-1"></i>Generate report</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@section('page-js')
    <script>
        (function () {
            const MAX_DAYS = 31;
            const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            const today = new Date();
            const todayIso = iso(today);

            document.querySelectorAll('.js-from, .js-to').forEach(input => { input.max = todayIso; });

            document.querySelectorAll('.report-form').forEach(form => {
                const from = form.querySelector('.js-from');
                const to = form.querySelector('.js-to');
                const error = form.querySelector('.js-range-error');
                if (!from || !to) return;

                const validate = () => {
                    let message = '';
                    if (!from.value || !to.value) {
                        message = 'Choose both a start and an end date.';
                    } else if (from.value > to.value) {
                        message = 'The start date must be on or before the end date.';
                    } else if ((new Date(to.value) - new Date(from.value)) / 86400000 > MAX_DAYS) {
                        message = 'Pick a range of ' + MAX_DAYS + ' days or less.';
                    }
                    error.textContent = message;
                    error.hidden = !message;
                    from.classList.toggle('is-invalid', !!message);
                    to.classList.toggle('is-invalid', !!message);
                    return !message;
                };

                // Keep "to" from going before "from" in the picker.
                from.addEventListener('change', () => { to.min = from.value || '2023-05-01'; if (error.textContent) validate(); });
                to.addEventListener('change', () => { if (error.textContent) validate(); });

                form.querySelectorAll('.js-preset').forEach(button => {
                    button.addEventListener('click', () => {
                        const start = new Date(today);
                        if (button.dataset.preset === 'month') {
                            start.setDate(1);
                        } else {
                            start.setDate(start.getDate() - (Number(button.dataset.days) - 1));
                        }
                        from.value = iso(start);
                        to.value = todayIso;
                        to.min = from.value;
                        validate();
                    });
                });

                form.addEventListener('submit', e => { if (!validate()) e.preventDefault(); });
            });
        })();
    </script>
@endsection
