@extends('layouts.app')

@section('title', 'Live Feed Monitoring')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="https://vjs.zencdn.net/7.21.1/video-js.min.css" />
@endsection

@section('page-css')
<style>
    :root { --mbc-brand: #941e25; --mbc-live: #28a745; --mbc-warn: #f0ad4e; --mbc-off: #d9534f; --mbc-idle: #adb5bd; }

    .fm-header h4 { margin-bottom: 2px; }
    .fm-header p { margin-bottom: 0; font-size: 13px; }

    /* Overview strip */
    .fm-overview .fm-tile { cursor: pointer; border: 1px solid #eee; border-radius: 12px; transition: box-shadow .15s, border-color .15s; }
    .fm-overview .fm-tile:hover { box-shadow: 0 4px 14px rgba(0,0,0,.08); }
    .fm-overview .fm-tile.active { border-color: var(--mbc-brand); box-shadow: 0 0 0 2px rgba(148,30,37,.15); }
    .fm-overview .fm-tile .fm-tile-name { font-weight: 600; }
    .fm-overview .fm-tile .fm-tile-meta { font-size: 12px; color: #6c757d; }

    /* Status pill */
    .fm-status { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 20px; background: #f1f3f5; color: #495057; white-space: nowrap; }
    .fm-status::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--mbc-idle); }
    .fm-status[data-state="live"]      { background: #e8f6ec; color: #1e7e34; }
    .fm-status[data-state="live"]::before { background: var(--mbc-live); animation: fm-pulse 1.6s infinite; }
    .fm-status[data-state="buffering"] { background: #fff5e6; color: #a56300; }
    .fm-status[data-state="buffering"]::before { background: var(--mbc-warn); }
    .fm-status[data-state="offline"]   { background: #fdecea; color: #b02a37; }
    .fm-status[data-state="offline"]::before { background: var(--mbc-off); }
    @keyframes fm-pulse { 0% { box-shadow: 0 0 0 0 rgba(40,167,69,.6); } 70% { box-shadow: 0 0 0 6px rgba(40,167,69,0); } 100% { box-shadow: 0 0 0 0 rgba(40,167,69,0); } }

    /* Channel tabs */
    .fm-tabs .nav-link { color: #495057; border-radius: 8px; padding: 8px 16px; }
    .fm-tabs .nav-link.active { background: var(--mbc-brand); color: #fff; }
    .fm-tabs .nav-link i { margin-right: 4px; }

    /* Feed cards */
    .fm-feed { border: 2px solid transparent; border-radius: 12px; height: 100%; }
    .fm-feed.on-air { border-color: var(--mbc-live); }
    .fm-feed .card-header { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 12px 16px; }
    .fm-onair { font-size: 11px; font-weight: 700; letter-spacing: .05em; color: #fff; background: var(--mbc-live); padding: 2px 8px; border-radius: 4px; }
    .fm-url { display: flex; gap: 6px; align-items: center; font-size: 12px; margin-top: 10px; }
    .fm-url code { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #6c757d; background: #f8f9fa; padding: 4px 8px; border-radius: 6px; }
    .fm-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 200px; background: #f8f9fa; border-radius: 8px; color: #6c757d; text-align: center; padding: 16px; }
    .fm-audio { display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 14px; min-height: 200px; background: linear-gradient(135deg, #2b0a0c, var(--mbc-brand)); border-radius: 8px; color: #fff; padding: 16px; }
    .fm-audio i { font-size: 48px; opacity: .9; }
    .fm-audio audio { width: 100%; max-width: 360px; }
    .video-js { border-radius: 8px; overflow: hidden; }

    /* Switch bar */
    .fm-switch { background: #f8f9fa; border-radius: 12px; padding: 14px 16px; }
</style>
@endsection

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">

        {{-- Header --}}
        <div class="fm-header d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h4><i class="bx bx-broadcast"></i> Live Feed Monitor</h4>
                <p class="text-muted">Watch every channel's main and fallback feed, and choose which one the app plays.</p>
            </div>
            <small class="text-muted">Page loaded {{ now()->format('H:i') }}</small>
        </div>

        {{-- Flash messages --}}
        @foreach (['message', 'success'] as $flash)
            @if (session($flash))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session($flash) }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        @endforeach
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($channels->isEmpty())
            <div class="card"><div class="card-body text-center text-muted py-5">No live stream channels are configured yet.</div></div>
        @else

        {{-- Overview: one tile per channel --}}
        <div class="row g-3 fm-overview mb-4">
            @foreach ($channels as $channel)
                <div class="col-6 col-lg-3">
                    <div class="card fm-tile {{ $channel->slug === $activeSlug ? 'active' : '' }}" data-open-tab="#tab-{{ $channel->slug }}">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fm-tile-name"><i class="bx {{ $channel->type === 'radio' ? 'bx-radio' : 'bx-tv' }}"></i> {{ $channel->label }}</div>
                                    <div class="fm-tile-meta">On air: <strong class="text-capitalize">{{ $channel->mode }}</strong> feed</div>
                                </div>
                                <span class="fm-status" data-status-for="{{ $channel->slug }}-{{ $channel->mode }}">Not checked</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Channel tabs --}}
        <ul class="nav nav-pills fm-tabs mb-3 flex-wrap gap-1" role="tablist">
            @foreach ($channels as $channel)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $channel->slug === $activeSlug ? 'active' : '' }}" id="tab-{{ $channel->slug }}"
                            data-bs-toggle="pill" data-bs-target="#pane-{{ $channel->slug }}" type="button" role="tab"
                            aria-controls="pane-{{ $channel->slug }}" aria-selected="{{ $channel->slug === $activeSlug ? 'true' : 'false' }}">
                        <i class="bx {{ $channel->type === 'radio' ? 'bx-radio' : 'bx-tv' }}"></i>{{ $channel->label }}
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content p-0 bg-transparent shadow-none">
            @foreach ($channels as $channel)
                <div class="tab-pane fade {{ $channel->slug === $activeSlug ? 'show active' : '' }}" id="pane-{{ $channel->slug }}" role="tabpanel" aria-labelledby="tab-{{ $channel->slug }}">

                    {{-- Switch bar --}}
                    <div class="fm-switch d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <strong>{{ $channel->label }}</strong>
                            <span class="text-muted">&middot; the app is playing the <strong class="text-capitalize">{{ $channel->mode }}</strong> feed</span>
                            <div class="text-muted" style="font-size: 12px;">Last changed {{ optional($channel->updated_at)->diffForHumans() ?? 'never' }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('live_feed_update_channel_mode') }}" class="fm-switch-form"
                                  data-channel="{{ $channel->label }}">
                                @csrf
                                <input type="hidden" name="station" value="{{ $channel->channel }}">
                                <div class="btn-group" role="group" aria-label="Choose feed">
                                    <button type="submit" name="channel" value="main"
                                            class="btn {{ $channel->mode === 'main' ? 'btn-success' : 'btn-outline-secondary' }}"
                                            {{ $channel->mode === 'main' ? 'disabled' : '' }}>
                                        <i class="bx bx-broadcast"></i> Main
                                    </button>
                                    <button type="submit" name="channel" value="fallback"
                                            class="btn {{ $channel->mode === 'fallback' ? 'btn-success' : 'btn-outline-secondary' }}"
                                            {{ ($channel->mode === 'fallback' || !$channel->has_fallback) ? 'disabled' : '' }}
                                            title="{{ $channel->has_fallback ? '' : 'No fallback URL configured' }}">
                                        <i class="bx bx-shield"></i> Fallback
                                    </button>
                                </div>
                            </form>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUrls"
                                    data-station="{{ $channel->channel }}" data-label="{{ $channel->label }}"
                                    data-main="{{ $channel->hls_base_url }}" data-fallback="{{ $channel->fallback_url }}">
                                <i class="bx bx-edit"></i> Edit URLs
                            </button>
                        </div>
                    </div>

                    {{-- Main + fallback feeds --}}
                    <div class="row g-3">
                        @foreach (['main' => $channel->hls_base_url, 'fallback' => $channel->fallback_url] as $feed => $url)
                            @php $feedId = $channel->slug . '-' . $feed; @endphp
                            <div class="col-md-6">
                                <div class="card fm-feed {{ $channel->mode === $feed ? 'on-air' : '' }}">
                                    <div class="card-header">
                                        <h6 class="mb-0 text-capitalize">{{ $feed }} feed
                                            @if ($channel->mode === $feed)<span class="fm-onair ms-1">ON AIR</span>@endif
                                        </h6>
                                        <span class="fm-status" data-status-for="{{ $feedId }}">{{ $url ? 'Not checked' : 'Not set' }}</span>
                                    </div>
                                    <div class="card-body pt-0">
                                        @if (!$url)
                                            <div class="fm-empty">
                                                <i class="bx bx-unlink fs-2 mb-2"></i>
                                                No {{ $feed }} URL configured.
                                            </div>
                                        @elseif ($channel->type === 'radio')
                                            <div class="fm-audio">
                                                <i class="bx bx-radio"></i>
                                                <audio class="fm-player" data-feed="{{ $feedId }}" data-src="{{ $url }}" controls preload="none"></audio>
                                            </div>
                                        @else
                                            <video class="video-js vjs-big-play-centered fm-player" data-feed="{{ $feedId }}" data-src="{{ $url }}"
                                                   controls muted playsinline preload="none" poster="{{ asset('images/MBC_LOGO.png') }}"></video>
                                        @endif

                                        @if ($url)
                                            <div class="fm-url">
                                                <code title="{{ $url }}">{{ $url }}</code>
                                                <button type="button" class="btn btn-sm btn-outline-secondary fm-copy" data-copy="{{ $url }}" title="Copy URL"><i class="bx bx-copy"></i></button>
                                            </div>
                                            @if (\Illuminate\Support\Str::startsWith($url, 'http://'))
                                                <small class="text-warning d-block mt-1"><i class="bx bx-error"></i> Not HTTPS: the browser may block this on a secure dashboard.</small>
                                            @endif
                                            @if (substr_count($url, 'http') > 1)
                                                <small class="text-danger d-block mt-1"><i class="bx bx-error-circle"></i> This URL looks like two URLs joined together. Use Edit URLs to fix it.</small>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Edit URLs modal (filled from the clicked channel) --}}
    <div class="modal fade" id="editUrls" tabindex="-1" aria-labelledby="editUrlsLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('live_feed_update_channel_urls') }}" class="modal-content">
                @csrf
                <input type="hidden" name="station" id="editUrlsStation">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUrlsLabel">Edit stream URLs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editUrlsMain" class="form-label">Main feed URL</label>
                        <input type="url" name="hls_base_url" id="editUrlsMain" class="form-control" required placeholder="https://.../playlist.m3u8">
                    </div>
                    <div class="mb-1">
                        <label for="editUrlsFallback" class="form-label">Fallback feed URL <span class="text-muted">(optional)</span></label>
                        <input type="url" name="fallback_url" id="editUrlsFallback" class="form-control" placeholder="https://.../playlist.m3u8">
                    </div>
                    <small class="text-muted">If you remove the fallback URL while the fallback feed is on air, the channel switches back to main.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save URLs</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
    {{-- Video.js 7.21 plays HLS natively (VHS), no extra plugins needed --}}
    <script src="https://vjs.zencdn.net/7.21.1/video.min.js"></script>
@endsection

@section('page-js')
    <script>
        (function () {
            var STATUS_TEXT = { live: 'Live', buffering: 'Buffering', offline: 'Offline', idle: 'Not checked' };
            var players = {}; // feedId -> { el, player? }

            function setStatus(feedId, state) {
                document.querySelectorAll('[data-status-for="' + feedId + '"]').forEach(function (badge) {
                    badge.setAttribute('data-state', state);
                    badge.textContent = STATUS_TEXT[state] || state;
                });
            }

            function bindStatus(feedId, target) {
                var on = function (evt, fn) { target.on ? target.on(evt, fn) : target.addEventListener(evt, fn); };
                on('playing', function () { setStatus(feedId, 'live'); });
                on('waiting', function () { setStatus(feedId, 'buffering'); });
                on('stalled', function () { setStatus(feedId, 'buffering'); });
                on('error', function () { setStatus(feedId, 'offline'); });
            }

            // Start the players of one tab (lazy: only the visible channel streams)
            function startPane(pane) {
                pane.querySelectorAll('.fm-player').forEach(function (el) {
                    var feedId = el.getAttribute('data-feed');
                    var src = el.getAttribute('data-src');
                    if (players[feedId]) {
                        var existing = players[feedId];
                        if (existing.player) { existing.player.play(); } else { el.play().catch(function () {}); }
                        return;
                    }
                    setStatus(feedId, 'buffering');

                    if (el.tagName === 'VIDEO' && window.videojs) {
                        var player = videojs(el, { autoplay: 'muted', muted: true, fluid: true, liveui: true });
                        bindStatus(feedId, player);
                        player.src({ src: src, type: 'application/x-mpegURL' });
                        players[feedId] = { el: el, player: player };
                    } else {
                        el.muted = true;
                        el.src = src;
                        bindStatus(feedId, el);
                        el.play().catch(function () { setStatus(feedId, 'idle'); }); // autoplay may need a click
                        players[feedId] = { el: el };
                    }
                });
            }

            // Pause the players of tabs that are hidden
            function pausePane(pane) {
                pane.querySelectorAll('.fm-player').forEach(function (el) {
                    var p = players[el.getAttribute('data-feed')];
                    if (!p) { return; }
                    if (p.player) { p.player.pause(); } else { el.pause(); }
                });
            }

            document.querySelectorAll('.fm-tabs [data-bs-toggle="pill"]').forEach(function (tab) {
                tab.addEventListener('shown.bs.tab', function (e) {
                    startPane(document.querySelector(e.target.getAttribute('data-bs-target')));
                    if (e.relatedTarget) { pausePane(document.querySelector(e.relatedTarget.getAttribute('data-bs-target'))); }
                    var target = e.target.id;
                    document.querySelectorAll('.fm-tile').forEach(function (tile) {
                        tile.classList.toggle('active', tile.getAttribute('data-open-tab') === '#' + target);
                    });
                });
            });

            // Overview tiles open their channel tab
            document.querySelectorAll('.fm-tile').forEach(function (tile) {
                tile.addEventListener('click', function () {
                    var tab = document.querySelector(tile.getAttribute('data-open-tab'));
                    if (tab && window.bootstrap) { bootstrap.Tab.getOrCreateInstance(tab).show(); }
                });
            });

            var activePane = document.querySelector('.tab-pane.active');
            if (activePane) { startPane(activePane); }

            // Confirm before switching what the app plays
            document.querySelectorAll('.fm-switch-form').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    var button = e.submitter;
                    if (!button || form.dataset.confirmed === '1') { return; }
                    e.preventDefault();
                    var feed = button.value === 'main' ? 'main' : 'fallback';
                    var text = form.dataset.channel + ' will switch to the ' + feed + ' feed for everyone watching in the app.';
                    var submit = function () {
                        form.dataset.confirmed = '1';
                        var hidden = document.createElement('input');
                        hidden.type = 'hidden'; hidden.name = 'channel'; hidden.value = button.value;
                        form.appendChild(hidden);
                        form.submit();
                    };
                    if (window.Swal) {
                        Swal.fire({ title: 'Switch feed?', text: text, icon: 'warning', showCancelButton: true,
                            confirmButtonText: 'Yes, switch', confirmButtonColor: '#941e25' })
                            .then(function (r) { if (r.isConfirmed) { submit(); } });
                    } else if (confirm(text)) {
                        submit();
                    }
                });
            });

            // Fill the Edit URLs modal from the clicked channel
            var modal = document.getElementById('editUrls');
            if (modal) {
                modal.addEventListener('show.bs.modal', function (e) {
                    var b = e.relatedTarget;
                    document.getElementById('editUrlsStation').value = b.getAttribute('data-station');
                    document.getElementById('editUrlsMain').value = b.getAttribute('data-main') || '';
                    document.getElementById('editUrlsFallback').value = b.getAttribute('data-fallback') || '';
                    document.getElementById('editUrlsLabel').textContent = 'Edit stream URLs: ' + b.getAttribute('data-label');
                });
            }

            // Copy URL buttons
            document.querySelectorAll('.fm-copy').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!navigator.clipboard) { return; }
                    navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () {
                        var icon = btn.querySelector('i');
                        icon.className = 'bx bx-check';
                        setTimeout(function () { icon.className = 'bx bx-copy'; }, 1500);
                    });
                });
            });

            // Auto-hide success alerts
            setTimeout(function () {
                document.querySelectorAll('.alert-success').forEach(function (a) {
                    if (window.bootstrap) { bootstrap.Alert.getOrCreateInstance(a).close(); }
                });
            }, 5000);
        })();
    </script>
@endsection
