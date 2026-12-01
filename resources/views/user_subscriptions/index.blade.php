@extends('layouts.app')

@section('title', config('app.name').": Subscriptions")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        #subscribersTable td { vertical-align: middle; }
    </style>
@endsection

@section('content')
    @php
        $today = \Carbon\Carbon::today();
        $parseDate = function ($value) {
            if (empty($value)) return null;
            try { return \Carbon\Carbon::parse($value); } catch (\Throwable $e) { return null; }
        };

        // Classify each subscription once so stats and rows agree.
        $rows = $subscribers->map(function ($s) use ($today, $parseDate) {
            $start = $parseDate($s->subStartDate);
            $end   = $parseDate($s->subEndDate);

            if (!$end) {
                $state = 'unknown';
                $daysLeft = null;
            } else {
                $daysLeft = (int) $today->diffInDays($end->copy()->startOfDay(), false);
                $state = $daysLeft < 0 ? 'expired' : ($daysLeft <= 7 ? 'expiring' : 'active');
            }

            return (object) compact('s', 'start', 'end', 'state', 'daysLeft');
        });

        $counts = $rows->countBy('state');
        $uniqueSubscribers = $subscribers->pluck('id')->unique()->count();
        $activeNow = ($counts['active'] ?? 0) + ($counts['expiring'] ?? 0);

        $stateBadge = [
            'active'   => ['bg-label-success',   'Active'],
            'expiring' => ['bg-label-warning',   'Expiring soon'],
            'expired'  => ['bg-label-danger',    'Expired'],
            'unknown'  => ['bg-label-secondary', 'No end date'],
        ];
    @endphp

    <div class="content-wrapper">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Subscriptions</h4>
            <p class="text-muted mb-0">Live TV application subscribers and the state of their plans.</p>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Subscribers', 'icon' => 'bx-group',
                    'value' => number_format($uniqueSubscribers),
                    'sub'   => number_format($subscribers->count()) . ' subscription records',
                ])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Active now', 'icon' => 'bx-check-shield', 'tone' => 'success',
                    'value' => number_format($activeNow),
                    'sub'   => 'Plans that have not ended',
                ])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Expiring in 7 days', 'icon' => 'bx-alarm', 'tone' => 'warning',
                    'value' => number_format($counts['expiring'] ?? 0),
                    'sub'   => 'Candidates for a renewal reminder',
                ])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Expired', 'icon' => 'bx-calendar-x', 'tone' => 'danger',
                    'value' => number_format($counts['expired'] ?? 0),
                    'sub'   => 'Plans past their end date',
                ])
            </div>
        </div>

        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <h5 class="mb-0">Subscribers</h5>
                <div class="btn-group btn-group-sm" role="group" aria-label="Filter by status" id="stateFilter">
                    <button type="button" class="btn btn-outline-secondary active" data-state="">All</button>
                    <button type="button" class="btn btn-outline-secondary" data-state="active">Active</button>
                    <button type="button" class="btn btn-outline-secondary" data-state="expiring">Expiring</button>
                    <button type="button" class="btn btn-outline-secondary" data-state="expired">Expired</button>
                </div>
            </div>
            <div class="card-datatable table-responsive">
                <table class="table table-hover border-top mb-0" id="subscribersTable">
                    <thead>
                    <tr>
                        <th>Subscriber</th>
                        <th>Location</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Remaining</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $row)
                        @php
                            [$badgeClass, $badgeText] = $stateBadge[$row->state];
                            $location = collect([$row->s->city, $row->s->country])->filter()->implode(', ');
                            // Active/expiring both match the "Active" filter.
                            $searchState = $row->state === 'expiring' ? 'expiring active' : $row->state;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $row->s->name ?: '—' }}</div>
                                <small class="text-muted">{{ $row->s->phone }}</small>
                            </td>
                            <td>{{ $location ?: '—' }}</td>
                            <td data-order="{{ optional($row->start)->timestamp ?? 0 }}">{{ $row->start ? $row->start->format('d M Y') : '—' }}</td>
                            <td data-order="{{ optional($row->end)->timestamp ?? 0 }}">{{ $row->end ? $row->end->format('d M Y') : '—' }}</td>
                            <td data-order="{{ $row->daysLeft ?? -999999 }}">
                                @if(is_null($row->daysLeft))
                                    <span class="text-muted">—</span>
                                @elseif($row->daysLeft < 0)
                                    <span class="text-muted">Ended {{ abs($row->daysLeft) }} {{ \Illuminate\Support\Str::plural('day', abs($row->daysLeft)) }} ago</span>
                                @elseif($row->daysLeft === 0)
                                    <span class="text-warning fw-semibold">Ends today</span>
                                @else
                                    {{ $row->daysLeft }} {{ \Illuminate\Support\Str::plural('day', $row->daysLeft) }} left
                                @endif
                            </td>
                            <td data-search="{{ $searchState }}">
                                <span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
@endsection

@section('page-js')
    <script>
        $(function () {
            const table = $('#subscribersTable').DataTable({
                order: [[3, 'desc']],
                pageLength: 25,
                language: {
                    search: '',
                    searchPlaceholder: 'Search name, phone, city…',
                    emptyTable: 'No subscribers yet.',
                    zeroRecords: 'No subscribers match your filters.'
                }
            });

            $('#stateFilter').on('click', 'button', function () {
                $('#stateFilter button').removeClass('active');
                $(this).addClass('active');
                const state = $(this).data('state');
                table.column(5).search(state ? '\\b' + state + '\\b' : '', true, false).draw();
            });
        });
    </script>
@endsection
