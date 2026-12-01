<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails unexpected errors to the addresses in ERROR_ALERT_EMAILS (comma-separated).
 *
 * - Each distinct error (type + file + line) is sent at most once per ERROR_ALERT_THROTTLE_MINUTES (default 30).
 * - Expected situations (404, 403, failed validation, signed-out users…) are never reported by Laravel,
 *   so they never reach this class.
 * - Sent immediately (not queued) so alerts still go out if the queue itself is broken.
 * - Off in local/testing environments and when no addresses are configured.
 */
class ErrorAlerts
{
    public static function notify(Throwable $e): void
    {
        $recipients = array_values(array_filter(array_map('trim', explode(',', (string) config('mbc.error_alerts.emails', '')))));
        if ($recipients === [] || app()->environment(['local', 'testing'])) {
            return;
        }

        try {
            $signature = get_class($e) . '|' . $e->getFile() . '|' . $e->getLine();
            $minutes = max(1, (int) config('mbc.error_alerts.throttle_minutes', 30));
            if (!Cache::add('error-alert:' . md5($signature), now()->toIso8601String(), now()->addMinutes($minutes))) {
                return; // already alerted about this error recently
            }

            $request = app()->runningInConsole() ? null : request();
            $user = $request ? $request->user() : null;
            $root = base_path() . DIRECTORY_SEPARATOR;

            $details = [
                'Error'       => get_class($e),
                'Message'     => Str::limit($e->getMessage(), 500),
                'Where'       => str_replace($root, '', $e->getFile()) . ':' . $e->getLine(),
                'Request'     => $request ? $request->method() . ' ' . $request->fullUrl() : 'console: ' . implode(' ', $_SERVER['argv'] ?? []),
                'User'        => $user ? "{$user->name} <{$user->email}> (#{$user->id})" : 'not signed in',
                'IP'          => $request ? $request->ip() : '—',
                'Environment' => app()->environment() . ' · ' . gethostname(),
                'Time'        => now()->format('d M Y H:i:s T'),
            ];
            $trace = collect(explode("\n", $e->getTraceAsString()))->take(15)
                ->map(fn ($line) => str_replace($root, '', $line))->implode("\n");

            Mail::send('emails.error-alert', ['details' => $details, 'trace' => $trace, 'minutes' => $minutes], function ($message) use ($recipients, $details) {
                $message->to($recipients)
                    ->subject('[MBC CMS error] ' . Str::limit(class_basename($details['Error']) . ': ' . $details['Message'], 120));
            });
        } catch (Throwable $ignored) {
            // An alert must never cause another error (or a loop of them).
        }
    }
}
