<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use FFMpeg\Coordinate\Dimension;
use FFMpeg\Format\Video\X264;
use FFMpeg\Media\Video;
use FFMpeg\FFMpeg;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;
use FFMpeg\Exception\RuntimeException;

class TranscodeController extends Controller
{

    public function transcode(Request $request)
    {
        $streamUrl = 'http://167.99.92.105:8000/streamtest/hls/live_tv.m3u8';
        $resolution = $request->input('resolution');

        // Define the resolutions available for transcoding
        $availableResolutions = [
            '240p' => '426x240',
            '360p' => '640x360',
            '480p' => '854x480',
            '720p' => '1280x720',
            '1080p' => '1920x1080',
        ];

        // Check if the requested resolution is valid
        if (!array_key_exists($resolution, $availableResolutions)) {
            return response()->json(['error' => 'Invalid resolution'], 400);
        }

        // Get the desired resolution dimension
        $desiredResolution = $availableResolutions[$resolution];

        // Get the extension from the input stream URL
        $extension = pathinfo($streamUrl, PATHINFO_EXTENSION);

        // Generate a unique filename for the transcoded video
        $filename = Str::random(20) . '.' . $extension;

        // Define the output file path
        $outputPath = public_path('streamUrls') . '/' . $filename;

        // Prepare the FFmpeg command
        $ffmpegCommand = "/usr/bin/ffmpeg -i $streamUrl -vf scale=$desiredResolution -c:a copy $outputPath";

        // Allow only one ffmpeg process at a time to prevent CPU/disk exhaustion
        $lock = Cache::lock('transcode-ffmpeg', 3600);
        if (!$lock->get()) {
            return response()->json(['error' => 'A transcoding job is already running, try again later'], 429);
        }

        try {
            // Execute the FFmpeg command
            exec($ffmpegCommand, $output, $returnValue);
        } finally {
            $lock->release();
        }

        // Log the FFmpeg command
        info("FFmpeg command: $ffmpegCommand");

        // Check if the command executed successfully
        if ($returnValue !== 0) {
            return response()->json(['error' => 'Transcoding failed'], 500);
        }

        // Generate the URL for the transcoded video
        $transcodedUrl = asset('streamUrls/' . $filename);

        return response()->json(['url' => $transcodedUrl]);
    }
}
