@extends('layouts.app')

@section('title', config('app.name').": Dashboard")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/apex-charts/apex-charts.css" />
@endsection

@section('page-css')
    <style>
        .online-live-dot { width: 8px; height: 8px; border-radius: 50%; background: #42d63b; display: inline-block; animation: online-pulse 2s infinite; }
        @keyframes online-pulse { 0% { box-shadow: 0 0 0 0 rgba(66,214,59,.7); } 70% { box-shadow: 0 0 0 6px rgba(66,214,59,0); } 100% { box-shadow: 0 0 0 0 rgba(66,214,59,0); } }
        #onlineUsersRecent li { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; border-bottom: 1px solid #f1f1f1; }
        #onlineUsersRecent li:last-child { border-bottom: 0; }
        #onlineUsersRecent .ou-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        #onlineUsersRecent .ou-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; margin-right: 6px; }
    </style>
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .small-box {
            width: 100%;
            padding: 3px;
        }
    </style>
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.2/dist/apexcharts.min.js"></script>

@endsection

@section('content')
    @isset($dashboardGeneratedAt)
        <div class="d-flex justify-content-end align-items-center gap-2 small text-muted mb-3">
            <i class="bx bx-time-five"></i>
            <span>Figures updated {{ \App\Helpers\Helper::DisplayDate($dashboardGeneratedAt, 'H:i') }}</span>
            <span>·</span>
            <a href="{{ route('dashboard', ['refresh' => 1]) }}">Refresh now</a>
        </div>
    @endisset
    <div class="content-wrapper" style="margin-top: -30px; margin-bottom: 10px;">
        @php
            $topCards = [
                ['label' => 'Total Users', 'icon' => 'bx-user', 'value' => number_format($totalUsers),
                 'sub' => '+' . number_format($newUsersThisMonth) . ' registered this month',
                 'link' => route('user_index'), 'linkText' => 'View Users List'],
                ['label' => 'Active Users (24h)', 'icon' => 'bx-pulse', 'value' => number_format($activeUsers24h),
                 'sub' => number_format($activeUsers7d) . ' active in the last 7 days &middot; <span class="text-success fw-semibold">' . number_format($totalUsersOnline) . ' online now</span>',
                 'link' => route('user_index'), 'linkText' => 'View Users List'],
                ['label' => 'App Installs', 'icon' => 'bx-mobile-alt', 'value' => number_format($totalInstalls),
                 'sub' => '+' . number_format($installsThisMonth) . ' this month &middot; <span class="text-success fw-semibold">' . number_format($activeInstalls) . ' active (30d)</span>'
                     . '<br>' . number_format($installsWithAccount) . ' signed in &middot; ' . number_format(max(0, $totalInstalls - $installsWithAccount)) . ' without an account',
                 'link' => route('reports'), 'linkText' => 'View Reports'],
                ['label' => 'Programs', 'icon' => 'bx-slideshow', 'value' => number_format($totalPrograms),
                 'sub' => '+' . number_format($newProgramsThisMonth) . ' uploaded this month',
                 'link' => route('programs'), 'linkText' => 'View Programs List'],
            ];
        @endphp
        <div class="row g-4 mb-4">
            @foreach ($topCards as $card)
            <div class="col-sm-6 col-xl-3">
                <div class="card card-hover border-0 shadow-sm h-100" style="border-radius: 15px; overflow: hidden;">
                    <div class="card-body p-4">
                        <div class="bg-opacity-10 p-3 rounded mb-3" style="background-color: #941e25; width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bx {{ $card['icon'] }} fs-4 text-white"></i>
                        </div>
                        <div>
                            <h6 class="text-uppercase text-secondary mb-2">{{ $card['label'] }}</h6>
                            <h2 class="mb-0 me-2 fw-bold">{{ $card['value'] }}</h2>
                            <small class="text-muted d-block mt-1">{!! $card['sub'] !!}</small>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-0 py-2">
                        <hr class="my-1">
                        <a href="{{ $card['link'] }}" class="text-decoration-none">
                            <small class="text-muted">{{ $card['linkText'] }}<i class="bx bx-right-arrow-alt me-1"></i></small>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: 15px;">
        <div>
            <div class="row g-3">
                {{-- GROWTH --}}
                <div class="col-sm-12 col-xl-8">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Growth &mdash; last 30 days
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-1" style="font-size: 12px; margin-top: 14px;">
                                {{ number_format($registrations30d) }} new registrations &middot; {{ number_format($installs30d) }} new app installs
                            </p>
                            <div id="growthChart"></div>
                        </div>
                    </div>
                </div>
                {{-- ENGAGEMENT --}}
                <div class="col-sm-12 col-xl-4">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Engagement &mdash; last 7 days
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-2" style="font-size: 12px; margin-top: 14px;">Compared with the previous 7 days</p>
                            <ul class="list-unstyled mb-0">
                                @foreach ($engagement as $metric)
                                    <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                        <span>{{ $metric['label'] }}</span>
                                        <span>
                                            <strong>{{ number_format($metric['value']) }}</strong>
                                            @if (is_null($metric['change']))
                                                <small class="text-muted ms-1">&ndash;</small>
                                            @elseif ($metric['change'] >= 0)
                                                <small class="text-success ms-1">&#9650; {{ $metric['change'] }}%</small>
                                            @else
                                                <small class="text-danger ms-1">&#9660; {{ abs($metric['change']) }}%</small>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: 15px;">
        <div>
            <div class="row g-3" style="display: flex;">
                {{-- CURRENT LIVE STREAM PROGRAM --}}
                <div class="col-sm-12 col-xl-4" style="display: flex;">
                    <div class="card h-100" style="flex: 1;">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                           Current Live Stream Analytics
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="content-left">
                                    <div id="viewsCommentsReactionsOnLiveRadio" style="height: 100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
    
                {{-- USERS BY COUNTRY --}}
                <div class="col-sm-6 col-xl-4" style="display: flex;">
                    <div class="card h-100" style="flex: 1;">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Users by Country
                        </div>
                        <div class="card-body d-flex justify-content-center align-items-center">
                            <div id="usersByCountryChart"></div>
                        </div>
                    </div>
                </div>

                {{-- ACTIVE USERS --}}
                <div class="col-sm-12 col-xl-4 pb-0 mb-0" style="display: flex;">
                    <div class="card h-100" style="flex: 1;">
                        <div class="card-title d-flex justify-content-between align-items-center" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            <span>Users Online <small style="opacity: .85;">(mobile app)</small></span>
                            <span class="d-flex align-items-center" style="font-size: 12px;" title="Live: refreshes every minute">
                                <span class="online-live-dot"></span>&nbsp;Live
                            </span>
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-2" style="font-size: 12px; margin-top: 14px;">
                                Active in the last {{ intdiv(\App\Models\User::ONLINE_WINDOW_SECONDS, 60) }} minutes
                                &middot; updated <span id="onlineUsersUpdatedAt">{{ now()->format('H:i:s') }}</span>
                            </p>
                            <div class="d-flex justify-content-center">
                                <div id="activeUsersRadialChart"></div>
                            </div>
                            <div class="mt-2">
                                <div class="text-muted mb-1" style="font-size: 12px; font-weight: 600;">Recently seen</div>
                                <ul id="onlineUsersRecent" class="list-unstyled mb-0" style="font-size: 13px;">
                                    <li class="text-muted">No heartbeats yet. Users appear here once the mobile app sends them.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: 15px;">
        <div>
            <div class="row g-3">
                {{-- MOST WATCHED PROGRAMS --}}
                <div class="col-sm-12 col-xl-4">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Most Watched Programs &mdash; 30 days
                        </div>
                        <div class="card-body">
                            @if ($topPrograms->isEmpty())
                                <p class="text-muted mb-0" style="margin-top: 14px;">No program views in the last 30 days.</p>
                            @else
                                <ol class="mb-0 ps-3" style="margin-top: 14px;">
                                    @foreach ($topPrograms as $program)
                                        <li class="py-1 d-flex justify-content-between gap-2">
                                            <span class="text-truncate">{{ $program->title }}</span>
                                            <strong>{{ number_format($program->views) }}</strong>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </div>
                </div>
                {{-- APP PLATFORMS --}}
                <div class="col-sm-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            App Platforms
                        </div>
                        <div class="card-body d-flex justify-content-center align-items-center">
                            <div id="appPlatformsChart"></div>
                        </div>
                    </div>
                </div>
                {{-- APP VERSIONS --}}
                <div class="col-sm-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            App Versions in Use <small style="opacity: .8;">(active devices, 30d)</small>
                        </div>
                        <div class="card-body">
                            @php $versionsTotal = max(1, $appVersions->sum('total')); @endphp
                            @forelse ($appVersions as $version)
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between" style="font-size: 13px;">
                                        <span>v{{ $version->version }}</span>
                                        <span class="text-muted">{{ number_format($version->total) }} ({{ round($version->total / $versionsTotal * 100) }}%)</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar" role="progressbar" style="width: {{ round($version->total / $versionsTotal * 100) }}%; background-color: #941e25;"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0" style="margin-top: 14px;">No devices active in the last 30 days.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: -20px;">
        <div>
{{--            <div class="row g-3 " style="display: flex;">--}}
{{--                <div class="col-sm-12 col-xl-4" style="display: flex;">--}}
{{--                    <div class="card" style="flex: 1;">--}}
{{--                        <div class="card-body">--}}
{{--                            <div class="d-flex align-items-start justify-content-between">--}}
{{--                                <div class="content-left">--}}
{{--                                    <div id="dowloadPieChart"></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--                <div class="col-sm-6 col-xl-4" style="display: flex;">--}}
{{--                    <div class="card" style="flex: 1;">--}}
{{--                        <div class="card-body">--}}
{{--                            <div class="d-flex align-items-center justify-content-between">--}}
{{--                                <div class="content-left">--}}
{{--                                    <div id="unpaidPaidUsersChart"></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--                <div class="col-sm-12 col-xl-4 pb-0 mb-0" style="display: flex;">--}}
{{--                    <div class="card" style="flex: 1;">--}}
{{--                        <div class="card-body">--}}
{{--                            <div class="d-flex align-items-end justify-content-between">--}}
{{--                                <div class="content-left" >--}}
{{--                                    <div id="storageUsedPieChart"></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
        </div>
    </div>

@endsection


@section('vendors-js')
    {{-- add javascript resource links used in current page--}}

@endsection

@section('page-js')
    {{-- add javascript resource links and script tag for thes current page--}}
    <script src="{{asset('')}}cms/js/dashboards-ecommerce.js"></script>
{{--    <script src="{{asset('')}}cms/js/ui-cards-analytics.js"></script>--}}
    <script>
        window.onload = function () {
            var BRAND = '#941e25', GREEN = '#42d63b', RED = '#d9534f', GREY = '#c4c4c4';
            var PALETTE = [BRAND, '#d9534f', '#f0ad4e', '#5bc0de', '#42d63b', '#6c757d'];

            // Render a chart only if its container is on the page, so one missing
            // element can never stop the rest of the dashboard from drawing.
            function renderChart(selector, options) {
                var el = document.querySelector(selector);
                if (!el || typeof ApexCharts === 'undefined') { return null; }
                var chart = new ApexCharts(el, options);
                chart.render();
                return chart;
            }

            function donut(labels, series, colors, totalLabel) {
                return {
                    series: series,
                    labels: labels,
                    colors: colors,
                    chart: { type: 'donut', width: 300 },
                    dataLabels: { enabled: false },
                    legend: { position: 'bottom', horizontalAlign: 'center' },
                    noData: { text: 'No data yet' },
                    plotOptions: { pie: { donut: { labels: { show: true, total: { show: true, label: totalLabel,
                        formatter: function (w) { return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0).toLocaleString(); } } } } } },
                    responsive: [{ breakpoint: 480, options: { chart: { width: 240 } } }]
                };
            }

            // Current live stream analytics
            renderChart("#viewsCommentsReactionsOnLiveRadio", {
                series: [{ name: 'Current program', data: [{{ (int) $radioCommentCount }}, {{ (int) $radioReactionCount }}, {{ (int) $liveTvStreamsCount }}] }],
                chart: { type: 'bar', height: 300, toolbar: { show: false } },
                plotOptions: { bar: { borderRadius: 4, columnWidth: '45%', distributed: true } },
                colors: [BRAND, '#f0ad4e', '#5bc0de'],
                legend: { show: false },
                dataLabels: { enabled: true },
                xaxis: { categories: ['Comments', 'Reactions', 'Stream views'] }
            });

            // Growth: registrations vs installs (30 days)
            renderChart("#growthChart", {
                series: [
                    { name: 'New registrations', data: @json($growth['registrations']) },
                    { name: 'New app installs', data: @json($growth['installs']) }
                ],
                chart: { type: 'area', height: 300, toolbar: { show: false }, zoom: { enabled: false } },
                colors: [BRAND, '#5bc0de'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                xaxis: { categories: @json($growth['labels']), tickAmount: 10, labels: { rotate: 0 } },
                yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } },
                legend: { position: 'top', horizontalAlign: 'right' }
            });

            // Users by country
            var countries = @json($topCountries);
            renderChart("#usersByCountryChart", donut(
                countries.map(function (c) { return c.label; }),
                countries.map(function (c) { return c.total; }),
                PALETTE, 'Users'
            ));

            // App platforms
            var platforms = @json($platforms);
            renderChart("#appPlatformsChart", donut(
                platforms.map(function (p) { return p.label === 'ios' ? 'iOS' : p.label.charAt(0).toUpperCase() + p.label.slice(1); }),
                platforms.map(function (p) { return p.total; }),
                PALETTE, 'Installs'
            ));

            // Users online (mobile heartbeat) — live, polled every 60s
            var onlineOptions = donut(['Online', 'Offline'], [{{ (int) $totalUsersOnline }}, {{ max(0, $totalUsers - $totalUsersOnline) }}], [GREEN, RED], 'Online');
            onlineOptions.plotOptions.pie.donut.labels.total.formatter = function (w) { return w.globals.series[0].toLocaleString(); };
            var chartActiveUsers = renderChart("#activeUsersRadialChart", onlineOptions);

            (function () {
                var recentList = document.getElementById('onlineUsersRecent');
                var updatedAt = document.getElementById('onlineUsersUpdatedAt');
                if (!recentList || !chartActiveUsers) { return; }

                function renderRecent(users) {
                    recentList.innerHTML = '';
                    if (!users.length) {
                        var empty = document.createElement('li');
                        empty.className = 'text-muted';
                        empty.textContent = 'No heartbeats yet. Users appear here once the mobile app sends them.';
                        recentList.appendChild(empty);
                        return;
                    }
                    users.forEach(function (u) {
                        var li = document.createElement('li');
                        var left = document.createElement('span');
                        left.className = 'ou-name';
                        var dot = document.createElement('span');
                        dot.className = 'ou-dot';
                        dot.style.background = u.online ? GREEN : GREY;
                        left.appendChild(dot);
                        left.appendChild(document.createTextNode(u.name || 'Unnamed user')); // text only: no HTML injection
                        var right = document.createElement('span');
                        right.className = 'text-muted';
                        right.textContent = u.online ? 'online' : u.last_seen;
                        li.appendChild(left);
                        li.appendChild(right);
                        recentList.appendChild(li);
                    });
                }

                function refreshOnlineUsers() {
                    fetch("{{ route('dashboard.online-users') }}", { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (res) { return res.ok ? res.json() : Promise.reject(res.status); })
                        .then(function (data) {
                            chartActiveUsers.updateSeries([data.online, data.offline]);
                            updatedAt.textContent = data.updated_at;
                            renderRecent(data.recent || []);
                        })
                        .catch(function () { /* keep last values if a poll fails */ });
                }

                refreshOnlineUsers();
                setInterval(refreshOnlineUsers, 60000);
            })();
        };
    </script>
@endsection

