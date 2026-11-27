<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class RadioController extends Controller
{
    public function stream()
    {
        $streamUrl = 'https://stream-148.zeno.fm/oqsnwusrmuyvv?zs=' . substr(str_shuffle('abcdefghijklmnopqrstuvwxyz0123456789'), 0, 22);// replace with your stream URL 
    
        try {
            $response = Http::timeout(0)->withOptions([
                'stream' => true,
                'connect_timeout' => 10,
            ])->get($streamUrl);
    
            // $content = $response->body();
            // $headers = [
            //     'content-type' => 'audio/mpeg',
            //     'transfer-encoding' => 'chunked',
            //     'icy-name' => 'Mibawa Radio',
            // ];
            
            return $response; //->file($content, $headers)
        } catch (RequestException $e) {
            // Handle exception here
            return response('Failed to retrieve stream', 500);
        }
    }
}
