<?php

namespace App\Http\Controllers;
use Exception;
use App\Helpers\Helper;
use App\Models\LiveStreamSetting;
use Illuminate\Http\Request;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class LiveStreamController extends Controller
{
    public function publishAuth(Request $request)
    {
        $channel = LiveStreamSetting::where("main_key", "{$request->name}")
            ->orWhere("fallback_key", "{$request->name}")
            ->first();

        if ((!config('mbc.deny_access') && !empty($channel))  || in_array($request->name, ["iMoSyS"])) {
            return response('Good', 200)->header('Content-Type', 'text/plain');
        } else {
            return response('Bad', 403)->header('Content-Type', 'text/plain');
        }
    } // end publishAuth




    public function liveTV(Request $request)
    {
        if ($request->name == "live_tv") {
            return response('Good', 200)->header('Content-Type', 'text/plain');
        } else {
            return response('No', 400)->header('Content-Type', 'text/plain');
        }
    }




    public function start(Request $request)
    {
        return response('Good', 200)->header('Content-Type', 'text/plain');

        $authorisedResponse = response('Authorised', 200)->header('Content-Type', 'text/plain');

        // Check if the channel exists for the main key
        $channelSettings = LiveStreamSetting::where("main_key", $request->name)->first();
        if (!empty($channelSettings)) {
            // Update the mode for the channel to 'main'
            $channelSettings->mode = "main";
            $channelSettings->save();
            return $authorisedResponse;
        }

        // Check if the channel exists for the fallback key
        $channelSettings = LiveStreamSetting::where("fallback_key", $request->name)->first();
        if (!empty($channelSettings)) {
            return $authorisedResponse;
        }

        return response('Not Authorised', 400)->header('Content-Type', 'text/plain');
    }



    public function end(Request $request)
    {
        return response('Good', 200)->header('Content-Type', 'text/plain');

        $authorisedResponse = response('Authorised', 200)->header('Content-Type', 'text/plain');

        // Check if the channel exists for the main key
        $channelSettings = LiveStreamSetting::where("main_key", $request->name)->first();
        if (!empty($channelSettings)) {
            // Update the mode for the channel to 'fallback'
            $channelSettings->mode = "fallback";
            $channelSettings->save();
            return $authorisedResponse;
        }

        // Check if the channel exists for the fallback key
        $channelSettings = LiveStreamSetting::where("fallback_key", $request->name)->first();
        if (!empty($channelSettings)) {
            // Update the mode for the channel to 'main'
            $channelSettings->mode = "main";
            $channelSettings->save();
            return $authorisedResponse;
        }

        return response('Not Authorised', 400)->header('Content-Type', 'text/plain');
    }


    /**
     * Undocumented function
     *
     * @param Request $request
     * @return void
     */

    public function test(Request $request)
    {
        if ($request->name == "live_tv") {
            return response('Good', 200)->header('Content-Type', 'text/plain');
        } else {
            return response('No', 400)->header('Content-Type', 'text/plain');
        }
    }





     /**
     * Commenter: Prince Thawani
     * Method stream generates a view to facilitate media streaming.
     * The method accepts a request object as a parameter and uses it to
     * fetch channel settings from the database. The method then uses the
     * channel settings to generate a view "stream.live_tv" with the data
     * from the database.
     * 
     * @param  \Illuminate\Http\Request  $request
     */
    public function stream(Request $request)
    {
        return view("stream.live_tv");
    }



    /**
     * Commenter: Prince Thawani
     * Method streamLinkByNetworkAPI is an API endpoint that accepts a request parameter
     * "channel" and returns a response with the live feed URLs for the specified channel.
     * The method defaults to "MBC Studios" if the channel parameter is not provided. The
     * method fetches the channel settings from the database, constructs the live feed URLs
     * based on the channel settings, and returns the response with the generated URLs.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function streamLinkByNetworkAPI(Request $request)
    {
        // Get the channel parameter from the request or default to "MBC Studios"
        $channel = !empty($request->channel) ? $request->channel : "channel_1";

        // Fetch the channel settings from the database based on the channel name
        $channelSettings = LiveStreamSetting::where("channel", "$channel")->first();

        // Get the most recent channel settings (this line seems redundant as you already fetched the settings above)
        // $channelSettings = LiveStreamSetting::orderBy('created_at', 'desc')->first();

        if ($channelSettings->stream_protocol === "hls") {
            if ($channelSettings->mode === "main") {
                // Construct the live feed URL for HLS stream
                $liveFeedURL = "{$channelSettings->hls_base_url}{$channelSettings->main_key}.m3u8";
            } else {
                // Construct the live feed URL for the fallback HLS stream
                $liveFeedURL = "{$channelSettings->fallback_url}{$channelSettings->fallback_key}.m3u8";
            }
        } else {
            if ($channelSettings->mode === "main") {
                // Construct the live feed URL for RTMP stream
                $liveFeedURL = $medium = $low = "{$channelSettings->rtmp_baser_url}{$channelSettings->main_key}";
            } else {
                // Construct the live feed URL for the fallback RTMP stream
                $liveFeedURL = $medium = $low = "{$channelSettings->rtmp_baser_url}{$channelSettings->fallback_key}";
            }
        }

        // Return the response with the generated live feed URLs
        return Helper::APIResponse(1, "Request processed", HTTP_OK, [
            'status' => ACTIVE,
            'urls' => [
                '4320p' => $liveFeedURL,
                '2160p' => $liveFeedURL,
                '1440' => $liveFeedURL,
                '1080p' => $liveFeedURL,
                '720p' => $liveFeedURL,
                '480p' => $liveFeedURL,
                '360p' => $liveFeedURL,
                '240p' => $liveFeedURL,
                '144p' => $liveFeedURL,
                'fallback' => $liveFeedURL,
            ]
        ]);
    }

    /**
     * Commenter: Prince Thawani
     * Method feedMonitoringPage generates a view to monitor live feeds.
     * 
     * The method accepts a request object as a parameter and uses it to
     * fetch the channel settings from the database. The method then
     * compacts the channelSettings into a variable called $data and
     * returns the view "dashboard.feed_monitor" with the $data variable.
     * 
     * @param  \Illuminate\Http\Request  $request
     */

    public function feedMonitoringPage(Request $request, $station = null)
    {
        // Every configured channel (TV and radio); stream keys are never sent to the view
        $channels = LiveStreamSetting::orderBy('id')
            ->get(['id', 'channel', 'hls_base_url', 'fallback_url', 'stream_protocol', 'mode', 'updated_at'])
            ->map(function ($c) {
                $isRadio = stripos($c->channel, 'radio') !== false || preg_match('/\.(mp3|aac|ogg)(\?|$)/i', (string) $c->hls_base_url);
                $c->type = $isRadio ? 'radio' : 'tv';
                $c->label = $isRadio
                    ? 'Radio ' . trim(preg_replace('/\D+/', '', $c->channel))
                    : 'Television ' . trim(preg_replace('/\D+/', '', $c->channel));
                $c->slug = \Illuminate\Support\Str::slug($c->channel);
                $c->has_fallback = !empty($c->fallback_url);
                return $c;
            });

        $activeSlug = $station ?: optional($channels->first())->slug;

        return view("dashboard.feed_monitor", compact("channels", "activeSlug"));
    }

    /**
     * Update the main / fallback stream URLs of an existing channel.
     */
    public function updateChannelUrls(Request $request)
    {
        $request->validate([
            'station' => 'required|string|exists:live_stream_settings,channel',
            'hls_base_url' => 'required|url|max:2048',
            'fallback_url' => 'nullable|url|max:2048',
        ]);

        $settings = LiveStreamSetting::where('channel', $request->station)->firstOrFail();
        $settings->hls_base_url = trim($request->hls_base_url);
        $settings->fallback_url = $request->filled('fallback_url') ? trim($request->fallback_url) : null;

        // Can't stay on fallback if the fallback URL was removed
        if (empty($settings->fallback_url) && $settings->mode === 'fallback') {
            $settings->mode = 'main';
        }
        $settings->save();

        return redirect()->route('live_feed_monitor', \Illuminate\Support\Str::slug($settings->channel))
            ->with('message', 'Stream URLs updated.');
    }



    /**
     * Commenter: Prince Thawani
     * Method updateChannelModeSettings updates the channel mode settings.
     * 
     * The method accepts a request object as a parameter and uses it to
     * fetch the channel settings from the database. The method then
     * updates the mode if the channel is provided, saves the updated
     * channel settings, and restarts the service if requested. The method
     * returns a redirect response with the success message.
     * 
     * @param  \Illuminate\Http\Request  $request
    */
    public function updateChannelModeSettings(Request $request)
    {
        try {
            // Ensure the station parameter exists
            if (!$request->filled('station')) {
                return redirect()->back()->withErrors(['station' => 'Station name is required.']);
            }

            // Fetch the station settings from the database
            $stationSettings = LiveStreamSetting::where('channel', $request->station)->first();
            if (!$stationSettings) {
                return redirect()->back()->withErrors(['station' => 'Oops!! Channel records not found']);
            }

            // Update the mode (only "main" or "fallback"; fallback needs a fallback URL)
            if ($request->filled('channel')) {
                $mode = trim($request->channel);
                if (!in_array($mode, ['main', 'fallback'], true)) {
                    return redirect()->back()->withErrors(['channel' => 'Invalid feed selected.']);
                }
                if ($mode === 'fallback' && empty($stationSettings->fallback_url)) {
                    return redirect()->back()->withErrors(['channel' => 'This channel has no fallback URL configured.']);
                }
                $stationSettings->mode = $mode;
            }

            // Save the updated channel settings
            $stationSettings->save();

            // Restart the service if requested
            $message = "{$stationSettings->channel} is now on the {$stationSettings->mode} feed";
            if (Helper::IsInputChecked($request->restart_service)) {
                try {
                    system('sudo /bin/systemctl restart nginx');
                    $message .= " and service has been restarted.";
                } catch (Exception $exception) {
                    $message .= " but service restart has failed.";
                }
            }

            // Redirect back with the success message
            return redirect()->back()->with('message', $message);
        } catch (Exception $exception) {
            // Redirect with the caught exception message
            return redirect()->back()->withErrors(['exception' => $exception->getMessage()]);
        }
    }

}
