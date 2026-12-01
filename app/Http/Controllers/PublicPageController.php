<?php

namespace App\Http\Controllers;

/** Public pages (was a route closure). */
class PublicPageController extends Controller
{
    /** GET /privacy: the privacy policy (static file). */
    public function privacy()
    {
        return response()->file(public_path('privacy.html'));
    }
}
