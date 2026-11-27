<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Program;

class VideoController extends Controller
{
    public function stream($id)
    {
        $program = Program::findOrFail($id);
    
        $path = $program->videoUrl;
    
        if (Storage::disk('public')->exists($path)) {
            $stream = Storage::disk('public')->readStream($path);
    
            return response()->stream(function () use ($stream) {
                fpassthru($stream);
            }, 200, [
                'Content-Type' => 'video/mp4',
                'Content-Length' => Storage::disk('public')->size($path),
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'public, must-revalidate, max-age=0',
                'Pragma' => 'public',
                'Expires' => 'Sat, 26 Jul 1997 05:00:00 GMT',
                'Content-Transfer-Encoding' => 'binary',
            ]);
        }
    
        abort(404);
    }
}
