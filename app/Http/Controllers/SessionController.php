<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Small session endpoints (were route closures; controllers let routes be cached with route:cache).
 */
class SessionController extends Controller
{
    /** GET /signout (portal) */
    public function signout()
    {
        auth('web')->logout();

        return redirect('login');
    }

    /** GET /api/user (app, Sanctum token) */
    public function user(Request $request)
    {
        return $request->user();
    }

    /** POST /api/validate-token (app): who does this token belong to? */
    public function validateToken(Request $request)
    {
        $user = Auth::guard('sanctum')->user();

        if ($user) {
            return response()->json([
                'id'                 => $user->id,
                'name'               => $user->name,
                'email'              => $user->email,
                'profile_photo_path' => $user->profile_photo_path ?? asset('default-user.png'),
            ]);
        }

        return response()->json(['message' => 'Unauthorized'], 401);
    }
}
