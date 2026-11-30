<?php

namespace App\Http\Middleware;

use App\Services\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Safety net for the activity log: records any successful change a staff member makes
 * in the portal that wasn't already logged in detail (see App\Services\AuditLog).
 */
class LogStaffActions
{
    /** Requests that are not staff actions (or are logged elsewhere, e.g. sign-in events). */
    private const SKIP = [
        'login', 'logout', 'register', 'forgot-password', 'reset-password', 'reset-password/*',
        'user/confirm-password', 'user/confirmed-password-status', 'two-factor-challenge',
        'search-*', 'get-email', 'confirm-account-deletion/*', 'delete-account*',
        '_debugbar/*', 'livewire/*', 'broadcasting/*',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            if ($this->shouldLog($request, $response)) {
                [$section, $action, $description] = AuditLog::describeRequest($request);

                $input = AuditLog::clean($request->except(['_token', '_method']));
                $title = $input['title'] ?? $input['name'] ?? (isset($input['message']) ? Str::limit((string) $input['message'], 60) : null);
                $id = collect(optional($request->route())->parameters() ?? [])->first(fn ($v) => is_scalar($v) && ctype_digit((string) $v));

                AuditLog::record($section, $action, $description . ($title ? " \"{$title}\"" : ''), null, $id, $title, [], array_filter([
                    'route'  => optional($request->route())->getName(),
                    'method' => $request->method(),
                    'path'   => '/' . ltrim($request->path(), '/'),
                    'input'  => $input ?: null,
                ]));
            }
        } catch (\Throwable $e) {
            // never let logging affect the response
        }

        return $response;
    }

    private function shouldLog(Request $request, $response): bool
    {
        if ($request->attributes->get('audit_logged') || $request->is(...self::SKIP)) {
            return false;
        }

        $changesSomething = !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            || Str::endsWith(Str::lower($request->path()), '/delete');
        if (!$changesSomething) {
            return false;
        }

        // Only successful actions: no exception (e.g. failed validation) and no error status.
        if (!empty($response->exception) || $response->getStatusCode() >= 400) {
            return false;
        }

        return AuditLog::isStaff($request->user());
    }
}
