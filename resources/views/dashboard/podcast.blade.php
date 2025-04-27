@extends('layouts.app')

@section('title', 'Podcast Feed')

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/vendor/libs/typeahead-js/typeahead.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('cms/vendor/libs/flatpickr/flatpickr.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/vendor/libs/sweetalert2/sweetalert2.css') }}" />
    <link href="https://vjs.zencdn.net/7.17.0/video-js.css" rel="stylesheet" />
@endsection

@section('content')
    <div class="container">
        <h1>Podcast Episodes</h1>

        <div class="modal fade" id="addVideo" tabindex="-1" aria-labelledby="addVideoLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="addVideoLabel">Add Video Details</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="{{ route('post-podcast-url') }}" enctype="multipart/form-data">
                        @csrf

                            <div class="col-lg-12 col-md-12">
                                <div class="input-group input-group-outline my-3">
                                    <input type="text" name="podcast_name" id="podcast_name" placeholder="Podcast Name" class="form-control{{ $errors->has('podcast_name') ? ' is-invalid' : '' }}" required>
                                    @if ($errors->has('podcast_name'))
                                        <div class="invalid-feedback">{{ $errors->first('podcast_name') }}</div>
                                    @endif
                                </div>
                            </div>


                            <!-- Main Channel Video URL -->
                            <div class="col-lg-12 col-md-12">
                                <div class="input-group input-group-outline my-3">
                                    <input type="url" name="podcast_url" id="podcast_url" placeholder="Podcast URL" class="form-control{{ $errors->has('podcast_url') ? ' is-invalid' : '' }}" required>
                                    @if ($errors->has('podcast_url'))
                                        <div class="invalid-feedback">{{ $errors->first('podcast_url') }}</div>
                                    @endif
                                </div>
                            </div>


                            <!-- Form Buttons -->
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Add</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>


        <div class="row">
            <div class="col-md-12">
                <button class="btn btn-primary mb-2" data-bs-toggle="modal" data-bs-target="#addVideo">Add Url</button>
            </div>
        </div>

        <div id="podcast-list">
            @foreach ($episodes as $episode)
                <div class="podcast-episode">
                    <h3>{{ $episode['title'] }}</h3>
                    <button onclick="playPodcast('{{ $episode['audioUrl'] }}')">Play</button>
                </div>
            @endforeach
        </div>

        <!-- Video.js Player -->
        <video id="podcast-player" class="video-js vjs-default-skin" controls>
            <source src="" type="audio/mp3">
        </video>
    </div>
@endsection

@section('vendor-js')
    <!-- Include the Video.js library -->
    <script src="https://vjs.zencdn.net/7.17.0/video.min.js"></script>
@endsection

@section('page-js')
    <script type="text/javascript">
        // Function to play the selected podcast
        function playPodcast(audioUrl) {
            console.log("Audio URL: " + audioUrl); // Check if the URL is being passed correctly

            // Initialize the Video.js player
            const player = videojs('podcast-player');

            // Set the new source and play the audio
            player.src({ type: 'audio/mp3', src: audioUrl });
            player.play();
        }
    </script>
@endsection
