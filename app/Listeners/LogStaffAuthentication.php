<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

/** Records portal sign-ins in the activity log (mobile app logins through the API are ignored). */
class LogStaffAuthentication
{
    private function isPortalRequest(): bool
    {
        $request = request();

        return $request && !$request->is('api/*');
    }

    public function handleLogin(Login $event): void
    {
        if ($this->isPortalRequest() && $event->user instanceof User && AuditLog::isStaff($event->user)) {
            AuditLog::record('auth', 'login', 'Signed in', 'user', $event->user->id, $event->user->name, [], [], $event->user);
        }
    }

    public function handleLogout(Logout $event): void
    {
        if ($this->isPortalRequest() && $event->user instanceof User && AuditLog::isStaff($event->user)) {
            AuditLog::record('auth', 'logout', 'Signed out', 'user', $event->user->id, $event->user->name, [], [], $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        if (!$this->isPortalRequest() || !request()->is('login')) {
            return;
        }
        $email = (string) ($event->credentials['email'] ?? '');
        $user = $event->user instanceof User ? $event->user : null;

        // Never store the password that was tried; only the email.
        AuditLog::record('auth', 'login_failed',
            $user ? 'Failed sign-in (wrong password)' : 'Failed sign-in (unknown email)',
            $user ? 'user' : null, optional($user)->id, $email, [], ['email' => $email], $user);
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'handleLogin']);
        $events->listen(Logout::class, [self::class, 'handleLogout']);
        $events->listen(Failed::class, [self::class, 'handleFailed']);
    }
}
