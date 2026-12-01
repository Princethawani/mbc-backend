@extends('layouts.app')

@section('title', config('app.name').": Push Messages")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        #messagesTable td { vertical-align: middle; }
        #messagesTable .message-text { white-space: normal; word-break: break-word; max-width: 560px; }
    </style>
@endsection

@section('content')
    @php
        $channelMeta = [
            'app'   => ['bx-mobile-alt', 'bg-label-primary', 'In-app'],
            'sms'   => ['bx-message-rounded', 'bg-label-success', 'SMS'],
            'email' => ['bx-envelope', 'bg-label-info', 'Email'],
        ];
    @endphp

    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1">Push Messages</h4>
                <p class="text-muted mb-0">Notifications sent to users by app, SMS or email.</p>
            </div>
            <a href="{{ route('add-push-message') }}" class="btn btn-primary"><i class="bx bx-send me-1"></i>New message</a>
        </div>

        @include('partials.flash-alerts')

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', ['label' => 'All messages', 'icon' => 'bx-bell', 'value' => number_format($messages->count())])
            </div>
            @foreach($channelMeta as $key => [$icon, , $label])
                <div class="col-sm-6 col-xl-3">
                    @include('partials.stat-card', ['label' => $label, 'icon' => $icon, 'tone' => 'secondary', 'value' => number_format($channelCounts[$key] ?? 0)])
                </div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <h5 class="mb-0">Messages</h5>
                <div class="btn-group btn-group-sm" role="group" aria-label="Filter by channel" id="channelFilter">
                    <button type="button" class="btn btn-outline-secondary active" data-channel="">All</button>
                    @foreach($channelMeta as $key => [, , $label])
                        <button type="button" class="btn btn-outline-secondary" data-channel="{{ $key }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <div class="card-datatable table-responsive">
                <table class="table table-hover border-top mb-0" id="messagesTable">
                    <thead>
                    <tr>
                        <th>Message</th>
                        <th>Channel</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($messages as $message)
                        @php
                            $channel = strtolower((string) $message->channel);
                            [$icon, $badgeClass, $label] = $channelMeta[$channel] ?? ['bx-bell', 'bg-label-secondary', ucfirst($channel ?: 'Unknown')];
                            $length = mb_strlen((string) $message->message);
                        @endphp
                        <tr>
                            <td class="message-text">
                                {{ $message->message }}
                                <small class="d-block text-muted mt-1">{{ $length }}/320 characters</small>
                            </td>
                            <td data-search="{{ $channel }}">
                                <span class="badge {{ $badgeClass }}"><i class="bx {{ $icon }} me-1"></i>{{ $label }}</span>
                            </td>
                            <td data-order="{{ optional(\App\Helpers\Helper::ToCarbon($message->created_at))->timestamp ?? 0 }}" class="text-nowrap">
                                {{ \App\Helpers\Helper::DisplayDate($message->created_at, 'd M Y, H:i') }}
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('edit-push-message', ['id' => $message->id]) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bx bx-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger js-delete" title="Delete" aria-label="Delete"
                                        data-url="{{ route('delete-push-message', ['id' => $message->id]) }}" data-name="this message">
                                    <i class="bx bx-trash"></i>
                                </button>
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
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    @include('partials.delete-confirm-script')
    <script>
        $(function () {
            const table = $('#messagesTable').DataTable({
                order: [[2, 'desc']],
                pageLength: 25,
                columnDefs: [{ targets: 3, orderable: false, searchable: false }],
                language: {
                    search: '',
                    searchPlaceholder: 'Search messages…',
                    emptyTable: 'No push messages yet.',
                    zeroRecords: 'No messages match your filters.'
                }
            });

            $('#channelFilter').on('click', 'button', function () {
                $('#channelFilter button').removeClass('active');
                $(this).addClass('active');
                const channel = $(this).data('channel');
                table.column(1).search(channel ? '^' + channel + '$' : '', true, false).draw();
            });
        });
    </script>
@endsection
