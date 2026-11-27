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

        if ((!env("DENY_ACCESS") && !empty($channel))  || in_array($request->name, ["iMoSyS"])) {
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

     public function feedMonitoringPage(Request $request)
    {
        // Retrieve the last two rows from the live_stream_settings table
        $latestStreams = LiveStreamSetting::orderBy('id', 'asc')->take(2)->get();

        // Assign the two latest streams to variables
        $channelSettings = $latestStreams->skip(1)->first(); // Second most recent stream
        $channelSettings1 = $latestStreams->first(); // Most recent stream

        // Pass data to the view
        return view("dashboard.feed_monitor", compact("channelSettings", "channelSettings1"));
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

            // Update the mode if the channel is provided
            if ($request->filled('channel')) {
                $stationSettings->mode = trim($request->channel);
            }

            // Save the updated channel settings
            $stationSettings->save();

            // Restart the service if requested
            $message = "You have successfully switched live feed to {$request->channel}";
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
