@extends('layouts.app')

@section('title', config('app.name').": Radio Adverts")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .advert-card { border-radius: 15px; overflow: hidden; }
        .advert-video { aspect-ratio: 16 / 9; width: 100%; background: #111; display: block; }
    </style>
@endsection

@section('content')
    @include('partials.scheduled-adverts', [
        'heading' => 'Radio Adverts',
        'intro' => 'Audio adverts played on live radio, with their run dates.',
        'noun' => 'advert',
        'media' => 'audio',
        'mediaField' => 'audioUrl',
        'approvalType' => 'radio_advert',
        'indexRoute' => 'radio-adverts',
        'uploadRoute' => 'upload-radio-advert',
        'editRoute' => 'edit-radio-advert',
        'deleteRoute' => 'delete-radio-advert',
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
