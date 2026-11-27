<?php

namespace App\Http\Controllers;

use App\Models\LiveStreamSetting;
use Illuminate\Http\Request;
use App\Models\Stream;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Validator;
use App\Models\StreamView;
use App\Models\Podcast;


class StreamControllers extends Controller
{
    public function podcast()
    {
        // Fetch the JSON data from the database
        $rss_url = Podcast::first();
        $rssUrl = $rss_url->podcast_url;

        $baseUrl = 'https://podcasts.mbc.mw';

        // Check if the RSS URL exists
        if (!$rssUrl) {
            return Helper::APIResponse(0, 'RSS feed URL not found', HTTP_INTERNAL_SERVER_ERROR, []); // Return error if URL is not found
        }

        libxml_use_internal_errors(true);
        $jsonContent = file_get_contents($rssUrl);
//        dd($jsonContent);


        $data = json_decode($jsonContent, true);
//        dd($data);

        // Check for errors in decoding JSON
        if ($data === null) {
            return Helper::APIResponse(0, 'Error fetching or decoding podcast data', HTTP_INTERNAL_SERVER_ERROR, []); // Return error format for API
        }

        // Initialize an array to hold the list of podcasts categorized by podcast_title
        $podcastsList = [];

        foreach ($data as $episode) {
            // Get the audio URL track_file
            $audioUrl = $episode['track_file'];

            // Get additional metadata for the episode
            $episodeTitle = $episode['track_title'];
            $episodeImage = $episode['podcast_cover']; 
            $publishDate = '';
            $podcastTitle = $episode['podcast_title'];

            // Check if the image URL is relative and prepend the base URL if necessary
            if ($episodeImage && strpos($episodeImage, 'http') !== 0) {
                // If the image URL is relative, prepend the base URL
                $episodeImage = rtrim($baseUrl, '/') . '/' . ltrim($episodeImage, '/');
            }

            // Find if the podcast already exists in the list
            $podcastExists = false;
            foreach ($podcastsList as &$existingPodcast) {
                if ($existingPodcast['podcastTitle'] === $podcastTitle) {
                    // Podcast exists, add episode to this podcast
                    $existingPodcast['episodes'][] = [
                        'title' => $episodeTitle,
                        'audioUrl' => $audioUrl, // Audio URL with the base URL
                        'image' => $episodeImage, // Episode image (converted to absolute URL)
                        'publishDate' => $publishDate,
                    ];
                    $podcastExists = true;
                    break;
                }
            }

            // If the podcast does not exist, create it
            if (!$podcastExists) {
                // Add the new podcast and episode to the list
                $podcastsList[] = [
                    'podcastTitle' => $podcastTitle,
                    'image' => $episodeImage, // Use the podcast cover image
                    'episodes' => [
                        [
                            'title' => $episodeTitle,
                            'audioUrl' => $audioUrl,
                            'image' => $episodeImage,
                            'publishDate' => $publishDate,
                        ]
                    ],
                ];
            }
        }

        // Return the list of podcasts and their episodes as a formatted API response
        return Helper::APIResponse(1, 'Podcasts retrieved successfully', HTTP_SUCCESS, $podcastsList);
    }



    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|unique:streams,name',
            'url' => 'required|url|unique:streams,url',
        ], [
            'name.unique' => 'The provided name already exists.',
            'url.unique' => 'The provided URL is already in use.',
        ]);

        if ($validator->fails()) {
            return Helper::APIResponse(0, $validator->errors()->first(), HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        $stream = new Stream();
        $stream->name = $request->name;
        $stream->url = $request->url;

        if ($stream->save()) {
            return Helper::APIResponse(1, 'Stream created successfully', HTTP_SUCCESS, $stream->toArray());
        } else {
            return Helper::APIResponse(0, 'Failed to create stream', HTTP_INTERNAL_SERVER_ERROR);
        }
    }




    public function display()
    {
        $streams = Stream::all();
        return Helper::APIResponse(1, 'Stream retrieved successfully', HTTP_SUCCESS, $streams->toArray());

    }




    /**
     * Retrieves all streams from the database and returns them in a filtered format.
     *
     * The filtered format includes the id, programId, name, url, created_at, and updated_at fields.
     *
     * @return \Illuminate\Http\JsonResponse
     */

    public function retrieveStreams()
    {
        $streams = LiveStreamSetting::all();
//        dd($streams);

        // Prepare the response with only necessary fields (id, channel, and url)
        $filteredStreams = $streams->map(function($stream) {
            return [
                'id' => $stream->id,
                'programId' => $stream->programId,
                'name' => $stream->channel,
                'url' => $stream->hls_base_url,
                'created_at' => $stream->created_at,
                'updated_at' => $stream->updated_at,

            ];
        });

        return Helper::APIResponse(1, 'Streams retrieved successfully', HTTP_SUCCESS, $filteredStreams->toArray());
    }


    /**
     * Commenter: Prince Thawani
     * Store a new view for a stream
     * @param \Illuminate\Http\Request $request
     * @return mixed|\Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function storeUrls(Request $request){
        // Validate the input data from the form
    $validator = Validator::make($request->all(), [
        'channel' => 'required|string', // Removed unique constraint
        'fallback_channel' => 'required|string|different:channel', // Allow duplicates but ensure it's different from 'channel'
        'hls_base_url' => 'required|url|unique:live_stream_settings,hls_base_url', // Keep uniqueness for HLS URL
        'fallback_url' => 'required|url', // Ensure fallback URL is provided
    ], [
        'fallback_channel.different' => 'The fallback channel must be different from the main channel.',
        'hls_base_url.unique' => 'The provided URL is already in use.',
    ]);

    // If validation fails, return the errors
    if ($validator->fails()) {
        return back()->withErrors($validator)->withInput();
    }

    // Generate unique keys for security purposes
    $main_key = 'main_' . uniqid();
    $fallback_key = 'fallback_' . uniqid();

    // Create a new live stream setting entry
    $stream = new LiveStreamSetting();
    $stream->channel = $request->channel;
    $stream->main_key = $main_key;
    $stream->fallback_channel = $request->fallback_channel; // Save fallback_channel correctly
    $stream->fallback_key = $fallback_key;
    $stream->hls_base_url = $request->hls_base_url;
    $stream->fallback_url = $request->fallback_url; // Save fallback_url correctly

    // Save the new stream and provide feedback
    if ($stream->save()) {
        return redirect()->back()->with('success', 'Stream created successfully');
    } else {
        return Helper::APIResponse(0, 'Failed to add stream', HTTP_INTERNAL_SERVER_ERROR);
    }

    }




    public function storePodcastUrls(Request $request)
    {
        // Validate the input data from the formlive_stream_settings
        $validator = Validator::make($request->all(), [
            'podcast_name' => 'required|string|unique:podcasts,podcast_name',
            'podcast_url' => 'required|url|unique:podcasts,podcast_url',

        ]);

        // If validation fails, return the errors
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }


        // Create a new live stream setting entry
        $podcast = new Podcast();
        $podcast->podcast_name = $request->podcast_name;
        $podcast->podcast_url = $request->podcast_url;

        // Save the new stream and provide feedback
        if ($podcast->save()) {
            return redirect()->back()->with('success', 'Podcast added successfully');
        } else {
            return Helper::APIResponse(0, 'Failed to add podcast', HTTP_INTERNAL_SERVER_ERROR);
        }
    }

        
        

    // Store a new view for a stream
    public function storeView(Request $request, $streamId)
    {
        $userId = auth()->id(); // Get the authenticated user's ID

        // Check if the view already exists for the stream and user (to avoid counting multiple views)
        $existingView = StreamView::where('stream_id', $streamId)
            ->where('user_id', $userId)
            ->first();

        if (!$existingView) {
            // Create a new view record
            $view = new StreamView();
            $view->stream_id = $streamId;
            $view->userId = $userId;
            $view->save();
        }

        // Optionally, you can also update stream view count if needed

        $stream = Stream::findOrFail($streamId);
        // Increment the views count after saving a view
        $stream->increment('views_count');
        $stream->loadCount('views'); // Load the count of views if needed

        return response()->json([
            'message' => 'View recorded successfully.',
            'viewCount' => $stream->views_count, // Return the updated view count
        ]);
    }

    /**
     * GET /podcasts (dashboard) — podcast settings page with the current episodes.
     */
    public function podcast1()
    {
        $episodes = [];

        try {
            if (Podcast::query()->whereNotNull('podcast_url')->exists()) {
                $payload = $this->podcast()->getData(true);
                foreach (($payload['data'] ?? []) as $show) {
                    foreach (($show['episodes'] ?? []) as $episode) {
                        $episodes[] = $episode;
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Could not load podcast feed for dashboard: ' . $e->getMessage());
        }

        return view('dashboard.podcast', compact('episodes'));
    }
}
