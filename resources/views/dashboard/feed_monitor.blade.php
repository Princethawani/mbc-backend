
@extends('layouts.app')

@section('title', 'Live Feed Monitoring')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.css" />
    <link href="https://vjs.zencdn.net/7.19.2/video-js.css" rel="stylesheet" />
@endsection

@section('page-css')
<style>
    .active-channel {
        border: 3px #10e709 solid;

        animation: blink .5s step-end infinite alternate;
        /*animation-iteration-count: -1;*/
    }

    @keyframes blink { 50% { border-color:#fff ; }  }

    @media (max-width: 768px) {
        .card {
        margin-bottom: 20px;
        }
    }
  /* Style for navigation tabs */
.nav-tabs .nav-link {
    color: #fff; /* White text */
    background-color: #007bff; /* Bootstrap primary blue */
    border: 1px solid #0056b3; /* Darker blue border */
    border-radius: 5px;
    padding: 10px 15px;
    margin-right: 5px;
    transition: 0.3s;
}

/* Active tab styling */
.nav-tabs .nav-link.active {
    background-color: #0056b3; /* Darker blue for active tab */
    color: #fff;
    font-weight: bold;
}

/* Hover effect */
.nav-tabs .nav-link:hover {
    background-color: #0069d9;
    color: #fff;
}

/* Floating Add URL Button */
.fab-button {
    background-color: #28a745; /* Green */
    color: white;
    border-radius: 10px;
    padding: 10px 15px;
    font-size: 16px;
    font-weight: bold;
    border: none;
    margin-left: 10px;
    transition: 0.3s ease-in-out;
}

/* Hover effect for the Add URL button */
.fab-button:hover {
    background-color: #218838; /* Darker green */
}

/* Icon styling */
.nav-link i {
    margin-right: 5px;
}
</style>
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
@endsection

@section('content')

   
    <!-- Display Success Message -->
    @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- adding url model-->
    <div class="modal fade" id="addVideo" tabindex="-1" aria-labelledby="addVideoLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="addVideoLabel">Add Video Details</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('post-url') }}" enctype="multipart/form-data">
                        @csrf
    
                        <!-- Channel Selection -->
                        <div class="col-lg-12 col-md-12">
                            <div class="input-group input-group-outline my-3">
                                <select name="channel" id="channel" class="form-select{{ $errors->has('channel') ? ' is-invalid' : '' }}" required>
                                    <option value="" disabled selected>Select Channel</option>
                                    <option value="channel_1">Channel 1</option>
                                    <option value="channel_2">Channel 2</option>
                                </select>
                                @if ($errors->has('channel'))
                                    <div class="invalid-feedback">{{ $errors->first('channel') }}</div>
                                @endif
                            </div>
                        </div>
    
                        <!-- Main Channel Video URL -->
                        <div class="col-lg-12 col-md-12">
                            <div class="input-group input-group-outline my-3">
                                <input type="url" name="hls_base_url" id="hls_base_url" placeholder="Main Channel Video URL" class="form-control{{ $errors->has('hls_base_url') ? ' is-invalid' : '' }}" required>
                                @if ($errors->has('hls_base_url'))
                                    <div class="invalid-feedback">{{ $errors->first('hls_base_url') }}</div>
                                @endif
                            </div>
                        </div>
    
                        <!-- Fallback Channel -->
                        <div class="col-lg-12 col-md-12">
                            <div class="input-group input-group-outline my-3">
                                <select name="fallback_channel" id="fallback_channel" class="form-select{{ $errors->has('fallback_channel') ? ' is-invalid' : '' }}" required>
                                    <option value="" disabled selected>Select Fallback Channel</option>
                                    <option value="fallback_channel_1">Channel 1</option>
                                    <option value="fallback_channel_2">Channel 2</option>
                                </select>
                                @if ($errors->has('fallback_channel'))
                                    <div class="invalid-feedback">{{ $errors->first('fallback_channel') }}</div>
                                @endif
                            </div>
                        </div>
    
                        <!-- Fallback Video URL -->
                        <div class="col-lg-12 col-md-12">
                            <div class="input-group input-group-outline my-3">
                                <input type="url" name="fallback_url" id="fallback_url" placeholder="Fallback Channel Video URL" class="form-control{{ $errors->has('fallback_url') ? ' is-invalid' : '' }}" required>
                                @if ($errors->has('fallback_url'))
                                    <div class="invalid-feedback">{{ $errors->first('fallback_url') }}</div>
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
    

    <!-- Bootstrap Tabs -->
    <ul class="nav nav-tabs" id="streamTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="stream1-tab" data-bs-toggle="tab" data-bs-target="#stream1" type="button" role="tab" aria-controls="stream1" aria-selected="true">
                <i class="bx bx-tv"></i>Television 1
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="stream2-tab" data-bs-toggle="tab" data-bs-target="#stream2" type="button" role="tab" aria-controls="stream2" aria-selected="false" >
                <i class="bx bx-tv"></i>Television 2
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="btn fab-button" data-bs-toggle="modal" data-bs-target="#addVideo">
                <i class="bx bx-plus-circle"></i> Add URL
            </button>
        </li>
    </ul>

    <!-- Tab Content Televisions 
    ##############################
    ###############################
    ################
    #########
    #######
    #####
    ####
    -->
    <div class="tab-content mt-3" id="streamTabsContent">
        {{-- Television 1 --}}
        <div class="tab-pane fade show active" id="stream1" role="tabpanel" aria-labelledby="stream1-tab">
            <div class="container mt-5">
                <div class="card shadow-lg border-0 rounded-lg">
                <h5 class="card-header bg-dark text-white text-center"> <i class="bx bx-tv"></i> Television 1 </h5>
                <div class="card-body p-4">

                    <!-- Live Feed Controls -->
                    <form id="channelForm" action="{{route('live_feed_update_channel_mode')}}" method="post">
                        @csrf
                        <input type="hidden" name="station" value="channel_1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check custom-option custom-option-basic">
                                    <label class="form-check-label custom-option-content" for="channelMain">
                                        <input name="channel" class="form-check-input" type="radio" value="main" id="main"
                                            @if($channelSettings->mode === 'main'){{'checked'}}@endif 
                                            onchange="confirmSwitch('channelForm')">
                                        <span class="custom-option-header">
                                            <span class="h6 mb-0">Switch to Main</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                    
                            <div class="col-md-6">
                                <div class="form-check custom-option custom-option-basic">
                                    <label class="form-check-label custom-option-content" for="channelFallback">
                                        <input name="channel" class="form-check-input" type="radio" value="main" id="main"
                                            @if($channelSettings->mode === 'main'){{'checked'}}@endif 
                                            onchange="confirmSwitch('channelForm')">
                                        <span class="custom-option-header">
                                            <span class="h6 mb-0">Switch to Fallback</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </form>
                    <!-- Video Section -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card @if($channelSettings->mode === 'main'){{'active-channel'}}@endif">
                                <h5 class="card-header">Main Channel</h5>
                                <div class="card-body text-nowrap">
                                    <video
                                        id="main-channel"
                                        class="video-js vjs-big-play-centered vjs-theme-sea"
                                        controls
                                        muted="true"
                                        autoplay="true"
                                        preload="auto"
                                        fluid="true"
                                        poster="{{asset("logo.png")}}"
                                        data-setup='{}'
                                    >
                                    </video>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card @if($channelSettings->mode === 'fallback'){{'active-channel'}}@endif">
                                <h5 class="card-header">Fallback Channel</h5>
                                <div class="card-body text-nowrap">
                                    <video
                                        id="fallback-channel"
                                        class="video-js vjs-big-play-centered vjs-theme-sea"
                                        controls
                                        muted="true"
                                        autoplay="true"
                                        preload="auto"
                                        fluid="true"
                                        poster="{{asset("logo.png")}}"
                                        data-setup='{}'
                                    >
                                    </video>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Restart Service Toggle -->
                    <div class="text-center mt-4">
                        <label class="switch switch-danger">
                            <input disabled type="checkbox" class="switch-input" name="restart_service">
                            <span class="switch-toggle-slider">
                                <span class="switch-on"><i class="bx bx-check"></i></span>
                                <span class="switch-off"><i class="bx bx-x"></i></span>
                            </span>
                            <span class="switch-label">Restart Service</span>
                        </label>
                    </div>
                </div>
                </div>
        </div>

        </div>
        {{-- Television 2 --}}
       <div class="tab-pane fade" id="stream2" role="tabpanel" aria-labelledby="stream2-tab">
           <div class="container mt-5">
               <div class="card shadow-lg border-0 rounded-lg">
                   <h5 class="card-header bg-dark text-white text-center"><i class="bx bx-tv"></i> Television 2</h5>
                    <div class="card-body p-4">
                      
{{--                        <!-- Live Feed Controls -->--}}
                       <form id="channelForm2" action="{{ route('live_feed_update_channel_mode') }}" method="post">
                           @csrf
                           <input type="hidden" name="station" value="channel_2">
                           <div class="row">
                               <div class="col-md-6">
                                   <div class="form-check custom-option custom-option-basic">
                                       <label class="form-check-label custom-option-content" for="channelMain2">
                                           <input name="channel" class="form-check-input" type="radio" value="main" id="channelMain2"
                                               @if($channelSettings1->mode === 'main') checked @endif
                                               onchange="confirmSwitch('channelForm2')">
                                           <span class="custom-option-header">
                                               <span class="h6 mb-0">Switch to Main</span>
                                           </span>
                                       </label>
                                   </div>
                               </div>
                               <div class="col-md-6">
                                   <div class="form-check custom-option custom-option-basic">
                                       <label class="form-check-label custom-option-content" for="channelFallback2">
                                           <input name="channel" class="form-check-input" type="radio" value="main" id="channelMain2"
                                               @if($channelSettings1->mode === 'main') checked @endif
                                               onchange="confirmSwitch('channelForm2')">
                                           <span class="custom-option-header">
                                               <span class="h6 mb-0">Switch to Fallback</span>
                                           </span>
                                       </label>
                                   </div>
                               </div>
                           </div>
                       </form>

                       <!-- Video Section -->
                       <div class="row mt-4">
                           <div class="col-md-6">
                               <div class="card @if($channelSettings1->mode === 'main') active-channel @endif">
                                   <h5 class="card-header">Main Channel</h5>
                                   <div class="card-body text-nowrap">
                                       <video id="main-channel2"
                                           class="video-js vjs-big-play-centered vjs-theme-sea"
                                           controls
                                           muted = "true"
                                           autoplay = "true"
                                           preload="auto"
                                           fluid = "true"
                                           poster="{{ asset('logo.png') }}"
                                           data-setup="{}"
                                           >
                                       </video>
                                   </div>
                               </div>
                           </div>
                           <div class="col-md-6">
                               <div class="card @if($channelSettings1->mode === 'fallback') active-channel @endif">
                                   <h5 class="card-header">Fallback Channel</h5>
                                   <div class="card-body text-nowrap">
                                       <video id="fallback-channel2"
                                           class="video-js vjs-big-play-centered vjs-theme-sea"
                                           controls
                                           muted ="true"
                                           autoplay = "true"
                                           preload="auto"
                                           fluid = "true"
                                           poster="{{ asset('logo.png') }}"
                                           data-setup="{}"
                                           >
                                       </video>
                                   </div>
                               </div>
                           </div>
                       </div>

                       <!-- Restart Service Toggle -->
                       <div class="text-center mt-4">
                           <label class="switch switch-danger">
                               <input disabled type="checkbox" class="switch-input" name="restart_service">
                               <span class="switch-toggle-slider">
                                   <span class="switch-on"><i class="bx bx-check"></i></span>
                                   <span class="switch-off"><i class="bx bx-x"></i></span>
                               </span>
                               <span class="switch-label">Restart Service</span>
                           </label>
                       </div>

                   </div>
               </div>
           </div>
       </div>

    </div>

    <!-- Add Video Modal -->
    <div class="modal fade" id="addVideo" tabindex="-1" aria-labelledby="addVideoLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addVideoLabel">Add Video URL</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label for="videoURL" class="form-label">Video URL</label>
                            <input type="text" class="form-control" id="videoURL" placeholder="Enter video URL">
                        </div>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
   

@endsection

@section('vendors-js')
    <script src="{{asset('')}}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
    <!-- Flat Picker -->
    <script src="{{asset('')}}cms/vendor/libs/moment/moment.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>

    <script src="https://vjs.zencdn.net/7.17.0/video.min.js"></script>
    <script src="https://unpkg.com/videojs-contribhls/dist/videojs-contrib-hls.js"></script>
@endsection

@section('page-js')

    <script src="https://cdn.jsdelivr.net/npm/videojs-contrib-hls/dist/videojs-contrib-hls.js"></script>
    <script type="text/javascript" src="//mbc2-embed.secdn.net/clappr/0.4.6/clappr.min.js"></script>

    <script>
        // VideoJS Player Setup
        let playerOptions = { autoplay: true, muted: true };
    
        // Television 1
        let mainChannelPlayer1 = videojs('main-channel', playerOptions);
        mainChannelPlayer1.src({
            src: `{{ rtrim($channelSettings->hls_base_url, '/') }}`, //.m3u8 // append the extension if need.
            type: 'application/x-mpegURL'
        });
    
        let fallbackChannelPlayer1 = videojs('fallback-channel', playerOptions);
        fallbackChannelPlayer1.src({
            src: `{{ rtrim($channelSettings->fallback_url, '/') }}`,
            type: 'application/x-mpegURL'
        });
    
        // Television 2
        let mainChannelPlayer2 = videojs('main-channel2', playerOptions);
        mainChannelPlayer2.src({
            src: `{{ rtrim($channelSettings1->hls_base_url, '/') }}`,
            type: 'application/x-mpegURL'
        });
    
        let fallbackChannelPlayer2 = videojs('fallback-channel2', playerOptions);
        fallbackChannelPlayer2.src({
            src: `{{ rtrim($channelSettings1->fallback_url, '/') }}`,
            type: 'application/x-mpegURL'
        });
    

        //Confirming Switch Function
        function confirmSwitch(formId) {
            const form = document.getElementById(formId);
            console.log(form); // Log the form element to the console

            const selectedChannel = form.querySelector('input[name="channel"]:checked').value;
            if (!selectedChannel){
                alert('No channel selected!');
                return;
            }
            const channelName = selectedChannel === "main" ? "Main Channel" : "Fallback Channel";
            console.log(channelName); // Log the channel name to the console

            if (confirm(`Are you sure you want to switch to ${channelName}?`)) {
                form.submit();
            }
        }
    
        // Auto-hide alert messages
        setTimeout(() => {
            const alert = document.querySelector('.alert');
            if (alert) {
                new bootstrap.Alert(alert).close();
            }
        }, 5000);
    </script>
@endsection
