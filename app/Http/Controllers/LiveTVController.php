<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LiveTVController extends Controller
{
    public function getStreamUrl()
    {
        return config('livetv.stream_url');
    }
}
