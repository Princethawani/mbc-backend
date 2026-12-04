@extends('layouts.app')

@section('title', config('app.name').": Video Adverts")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        /* Always show advert cards: on the server a stylesheet was setting them to display:none. */
        .advert-card { display: flex !important; flex-direction: column; border-radius: 15px; overflow: hidden; }
        .advert-video { aspect-ratio: 16 / 9; width: 100%; background: #111; display: block; }
    </style>
@endsection

@section('content')
    @include('partials.scheduled-adverts', [
        'heading' => 'Video Adverts',
        'intro' => 'Video adverts played in the app, with their run dates.',
        'noun' => 'advert',
        'media' => 'video',
        'mediaField' => 'videoUrl',
        'approvalType' => 'advert',
        'indexRoute' => 'advertisements',
        'uploadRoute' => 'upload-advert',
        'editRoute' => 'edit-advert',
        'deleteRoute' => 'delete-advert',
    ])
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    @include('partials.delete-confirm-script')
    <script>
        // Only one advert plays at a time.
        document.addEventListener('play', e => {
            document.querySelectorAll('video, audio').forEach(m => { if (m !== e.target) m.pause(); });
        }, true);
    </script>
@endsection
