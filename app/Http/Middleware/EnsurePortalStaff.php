<?php

namespace App\Http\Middleware;

use App\Services\AuditLog;
use Closure;
use Illuminate\Http\Request;

/**
 * The portal is for staff only. Accounts without a portal role (e.g. mobile app users)
 * are signed out and sent back to the sign-in page.
 */
class EnsurePortalStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && !AuditLog::isStaff($user)) {
            auth('web')->logout();
            // The default guard (sanctum) caches the user for this request: drop it too.
            auth()->forgetGuards();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $message = "This account doesn't have access to the portal. Contact your portal administrator.";

            return $request->expectsJson()
                ? response()->json(['error' => $message], 403)
                : redirect()->route('login')->with('status', $message);
        }

        return $next($request);
    }
}
