@extends('layouts.app')

@section('title', config('app.name').": Comments")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        #programsTable td { vertical-align: middle; }
        .comment-share { height: 6px; min-width: 80px; }
        .comment-item + .comment-item { border-top: 1px solid rgba(67, 89, 113, .1); }
        .comment-avatar {
            width: 36px; height: 36px; flex-shrink: 0;
            background: #941e25; color: #fff; font-weight: 600;
            display: inline-flex; align-items: center; justify-content: center; border-radius: 50%;
        }
        .comment-body { white-space: pre-wrap; word-break: break-word; }
    </style>
@endsection

@section('content')
    @php
        $totalComments = $programsWithMostComments->sum('comment_count');
        $maxComments   = max(1, (int) $programsWithMostComments->max('comment_count'));
        $topProgram    = $programsWithMostComments->first();
    @endphp

    <div class="content-wrapper">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Comments</h4>
            <p class="text-muted mb-0">Viewer engagement on live programs, ranked by comment volume.</p>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-4">
                @include('partials.stat-card', [
                    'label' => 'Total comments', 'icon' => 'bx-message-dots',
                    'value' => number_format($totalComments),
                    'sub'   => 'Across all live programs',
                ])
            </div>
            <div class="col-sm-6 col-xl-4">
                @include('partials.stat-card', [
                    'label' => 'Programs discussed', 'icon' => 'bx-tv',
                    'value' => number_format($programsWithMostComments->count()),
                    'sub'   => $programsWithMostComments->count()
                        ? number_format($totalComments / $programsWithMostComments->count(), 1) . ' comments per program on average'
                        : 'No comments yet',
                ])
            </div>
            <div class="col-sm-12 col-xl-4">
                @include('partials.stat-card', [
                    'label' => 'Most discussed', 'icon' => 'bx-trending-up', 'tone' => 'success',
                    'value' => $topProgram ? $topProgram->channel : '—',
                    'sub'   => $topProgram ? number_format($topProgram->comment_count) . ' comments · Program #' . $topProgram->programId : '',
                ])
            </div>
        </div>

        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <h5 class="mb-0">Programs by comments</h5>
                <div class="input-group input-group-sm input-group-merge" style="max-width: 280px;">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="search" id="searchInput" class="form-control" placeholder="Search channel or program ID…" aria-label="Search programs">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover border-top mb-0" id="programsTable">
                    <thead>
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Channel</th>
                        <th>Program ID</th>
                        <th style="width: 35%;">Comments</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($programsWithMostComments as $program)
                        <tr data-search="{{ strtolower($program->channel . ' ' . $program->programId) }}">
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $program->channel }}</td>
                            <td><span class="badge bg-label-secondary">#{{ $program->programId }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="fw-semibold" style="min-width: 3ch;">{{ number_format($program->comment_count) }}</span>
                                    <div class="progress comment-share flex-grow-1">
                                        <div class="progress-bar" role="progressbar"
                                             style="width: {{ round($program->comment_count / $maxComments * 100) }}%; background-color: #941e25;"
                                             aria-valuenow="{{ $program->comment_count }}" aria-valuemin="0" aria-valuemax="{{ $maxComments }}"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary view-comments"
                                        data-url="{{ route('programs.comments', $program->programId) }}"
                                        data-title="{{ $program->channel }}"
                                        data-count="{{ $program->comment_count }}">
                                    <i class="bx bx-show me-1"></i>View
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="bx bx-message-alt-x fs-1 d-block mb-2"></i>
                                No comments have been posted yet.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noMatchRow" class="d-none">
                        <td colspan="5" class="text-center text-muted py-4">No programs match your search.</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="modal fade" id="commentsModal" tabindex="-1" aria-labelledby="commentsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="commentsModalLabel">Comments</h5>
                            <small class="text-muted" id="commentsModalMeta"></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="commentsList"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    <script>
        (function () {
            // Admins (Super Admin) can delete comments; the server checks this too.
            const canDelete = @json((bool) optional(auth()->user())->hasRole('Super Admin'));
            const deleteUrl = id => @json(route('comments.delete', ['id' => '__ID__'])).replace('__ID__', id);
            let openButton = null; // the "View" button of the program whose comments are open

            // Client-side search over channel name and program ID.
            const rows = Array.from(document.querySelectorAll('#programsTable tbody tr[data-search]'));
            const noMatchRow = document.getElementById('noMatchRow');
            document.getElementById('searchInput').addEventListener('input', function () {
                const filter = this.value.trim().toLowerCase();
                let visible = 0;
                rows.forEach(row => {
                    const match = row.dataset.search.includes(filter);
                    row.classList.toggle('d-none', !match);
                    if (match) visible++;
                });
                noMatchRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
            });

            const modalEl = document.getElementById('commentsModal');
            const modal = new bootstrap.Modal(modalEl);
            const list = document.getElementById('commentsList');
            const title = document.getElementById('commentsModalLabel');
            const meta = document.getElementById('commentsModalMeta');

            const el = (tag, className, text) => {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text; // never innerHTML: content is user-supplied
                return node;
            };

            const showState = (icon, message) => {
                list.replaceChildren();
                const wrap = el('div', 'text-center text-muted py-5');
                wrap.append(el('i', 'bx ' + icon + ' fs-1 d-block mb-2'), el('span', '', message));
                list.append(wrap);
            };

            const formatDate = value => {
                const date = new Date(String(value).replace(' ', 'T'));
                return isNaN(date) ? value : date.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
            };

            document.querySelectorAll('.view-comments').forEach(button => {
                button.addEventListener('click', () => {
                    openButton = button;
                    title.textContent = button.dataset.title;
                    meta.textContent = Number(button.dataset.count).toLocaleString() + ' comments';
                    list.replaceChildren();
                    const spinner = el('div', 'text-center py-5');
                    spinner.append(el('div', 'spinner-border text-primary'));
                    list.append(spinner);
                    modal.show();

                    fetch(button.dataset.url, { headers: { 'Accept': 'application/json' } })
                        .then(response => {
                            if (!response.ok) throw new Error(response.statusText);
                            return response.json();
                        })
                        .then(comments => {
                            if (!comments.length) return showState('bx-message-alt-x', 'No comments for this program.');
                            list.replaceChildren();
                            comments.forEach(comment => {
                                const name = comment.user_name || 'Anonymous';
                                const item = el('div', 'comment-item d-flex gap-3 py-3');
                                const body = el('div', 'flex-grow-1 min-w-0');
                                const header = el('div', 'd-flex flex-wrap justify-content-between gap-2 mb-1');
                                header.append(el('span', 'fw-semibold', name), el('small', 'text-muted', formatDate(comment.created_at)));
                                body.append(header, el('div', 'comment-body', comment.content || ''));
                                item.append(el('span', 'comment-avatar', name.trim().charAt(0).toUpperCase() || '?'), body);
                                if (canDelete && comment.id) {
                                    const del = el('button', 'btn btn-sm btn-outline-danger align-self-start flex-shrink-0');
                                    del.type = 'button';
                                    del.title = 'Delete comment';
                                    del.append(el('i', 'bx bx-trash'));
                                    del.addEventListener('click', () => deleteComment(comment, name, item));
                                    item.append(del);
                                }
                                list.append(item);
                            });
                        })
                        .catch(() => showState('bx-error-circle', 'Could not load comments. Please try again.'));
                });
            });
            // Confirm, delete, then update the list and the counts without reloading.
            function deleteComment(comment, name, item) {
                const preview = (comment.content || '').length > 120 ? comment.content.slice(0, 120) + '…' : (comment.content || '');
                Swal.fire({
                    title: 'Delete this comment?',
                    text: name + ': "' + preview + '"', // text, not html: content is user-supplied
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete',
                    reverseButtons: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    preConfirm: () => fetch(deleteUrl(comment.id), {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' }
                    }).then(response => response.json().catch(() => ({})).then(data => {
                        if (!response.ok) throw new Error(data.error || data.message || 'Could not delete. Please try again.');
                        return data;
                    })).catch(error => Swal.showValidationMessage(error.message))
                }).then(result => {
                    if (!result.isConfirmed || !result.value) return;
                    item.remove();
                    if (openButton) {
                        const count = Math.max(0, Number(openButton.dataset.count) - 1);
                        openButton.dataset.count = count;
                        meta.textContent = count.toLocaleString() + ' comments';
                        const cell = openButton.closest('tr').querySelector('td:nth-child(4) .fw-semibold');
                        if (cell) cell.textContent = count.toLocaleString();
                    }
                    if (!list.querySelector('.comment-item')) showState('bx-message-alt-x', 'No comments for this program.');
                    Swal.fire({ title: 'Deleted', icon: 'success', timer: 1000, showConfirmButton: false });
                });
            }
        })();
    </script>
@endsection
