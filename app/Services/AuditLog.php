<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Activity log of what portal staff do (stored in activity_log via spatie/laravel-activitylog).
 *
 * Detailed entries are written where it matters (content with before/after, approvals,
 * accounts, sign-ins). Any other change a staff member makes in the portal is caught by
 * the LogStaffActions middleware, so nothing goes unrecorded. Mobile app users are not logged.
 */
class AuditLog
{
    /** Sections shown as filters on the Activity Log page. */
    public const SECTIONS = [
        'auth'          => 'Sign-ins',
        'accounts'      => 'Staff accounts',
        'approvals'     => 'Approvals',
        'news'          => 'News',
        'programs'      => 'TV programs',
        'adverts'       => 'Adverts',
        'categories'    => 'Categories & seasons',
        'push_messages' => 'Push messages',
        'comments'      => 'Comments',
        'live_feed'     => 'Live feed',
        'streams'       => 'Streams & schedules',
        'voting'        => 'Voting & polls',
        'reports'       => 'Reports',
        'other'         => 'Other',
    ];

    public const ACTIONS = [
        'created' => 'Created', 'updated' => 'Edited', 'deleted' => 'Deleted',
        'approved' => 'Approved', 'rejected' => 'Sent back',
        'login' => 'Signed in', 'logout' => 'Signed out', 'login_failed' => 'Failed sign-in',
        'granted' => 'Access granted', 'emailed' => 'Email sent', 'generated' => 'Generated', 'action' => 'Action',
    ];

    /** Approval content types → log section. */
    private const TYPE_SECTIONS = [
        'news' => 'news', 'program' => 'programs', 'advert' => 'adverts', 'promo_advert' => 'adverts',
    ];

    private const NEVER_LOG_FIELDS = ['password', 'password_confirmation', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', '_token', '_method'];

    /**
     * Write an entry.
     *
     * @param string      $section  key of SECTIONS
     * @param string      $action   key of ACTIONS
     * @param string|null $title    human name of the item ("Budget 2027 explained")
     * @param array       $changes  [field => ['old' => .., 'new' => ..]]
     * @param array       $extra    any other details (comment, role, route, …)
     */
    public static function record(string $section, string $action, string $description, ?string $subjectType = null, $subjectId = null,
                                  ?string $title = null, array $changes = [], array $extra = [], ?User $causer = null): void
    {
        $causer = $causer ?? auth()->user();
        $request = request();

        try {
            activity($section)
                ->causedBy($causer)
                ->withProperties(array_filter([
                    'action'  => $action,
                    'title'   => $title,
                    'changes' => $changes ?: null,
                    'extra'   => self::clean($extra) ?: null,
                    'ip'      => $request ? $request->ip() : null,
                    'agent'   => $request ? Str::limit((string) $request->userAgent(), 200, '') : null,
                ], fn ($v) => $v !== null && $v !== ''))
                ->tap(function (Activity $activity) use ($subjectType, $subjectId) {
                    // Store short type names (not PHP classes) so entries stay readable.
                    $activity->subject_type = $subjectType;
                    $activity->subject_id = $subjectId !== null ? (int) $subjectId : null;
                })
                ->log($description);

            if ($request) {
                $request->attributes->set('audit_logged', true); // the middleware won't add a duplicate
            }
        } catch (\Throwable $e) {
            // Logging must never break the action itself.
            Log::warning('Activity log write failed', ['error' => $e->getMessage(), 'description' => $description]);
        }
    }

    // ------------------------------------------------------------------ content (used by Approvals)

    public static function content(string $type, int $id, string $action, array $changes = [], array $extra = []): void
    {
        $config = Approvals::type($type);
        $title = DB::table($config['table'])->where('id', $id)->value('title');
        $verb = self::ACTIONS[$action] ?? ucfirst($action);

        self::record(self::TYPE_SECTIONS[$type] ?? 'other', $action,
            "{$verb} " . Str::lower($config['label']) . ($title ? " \"{$title}\"" : " #{$id}"),
            $type, $id, $title, $changes, $extra);
    }

    // ------------------------------------------------------------------ who counts as staff

    /** Portal staff = anyone holding a web role other than the app-user role. */
    public static function isStaff(?User $user): bool
    {
        if (!$user || !method_exists($user, 'getRoleNames')) {
            return false;
        }

        return $user->getRoleNames()->contains(fn ($role) => $role !== 'Mobile App User');
    }

    // ------------------------------------------------------------------ fallback for other portal actions

    /** Section for a portal route, from its URL. */
    public static function sectionForPath(string $path): string
    {
        $path = trim($path, '/');
        $map = [
            '~^(news|store-news)~'                                            => 'news',
            '~^(programs|store-program)~'                                     => 'programs',
            '~^(advertisements|store-advert|promo-adverts|store-promo-advert)~' => 'adverts',
            '~^(categories|store-category|sub-categories|store-subcategory|seasons|store-season)~' => 'categories',
            '~^(push-messages|store-push-message)~'                           => 'push_messages',
            '~^comments~'                                                     => 'comments',
            '~^dashboard/live/feed~'                                          => 'live_feed',
            '~^(radiostreamprograms|tvstreamprograms|store-(radio|tv)-stream-programs|store-stream|store-podcast-url)~' => 'streams',
            '~^(poll-options|store-option|store-voting-link|voting)~'          => 'voting',
            '~^generate-.*-report~'                                           => 'reports',
            '~^super-user~'                                                   => 'accounts',
            '~^approvals~'                                                    => 'approvals',
        ];
        foreach ($map as $pattern => $section) {
            if (preg_match($pattern, Str::lower($path))) {
                return $section;
            }
        }

        return 'other';
    }

    /** "dashboard/live/feed/update/channel/mode" → "Live feed: update channel mode". */
    public static function describeRequest(Request $request): array
    {
        $path = trim($request->path(), '/');
        $section = self::sectionForPath($path);
        $lower = Str::lower($path);

        if (Str::endsWith($lower, '/delete') || $request->isMethod('delete')) {
            $action = 'deleted';
        } elseif (Str::startsWith($lower, 'store-')) {
            $action = 'created';
        } elseif (Str::startsWith($lower, 'generate-')) {
            $action = 'generated';
        } elseif ($request->isMethod('put') || $request->isMethod('patch') || Str::contains($lower, '/update')) {
            $action = 'updated';
        } else {
            $action = 'action';
        }

        // "radioStreamPrograms/12/update" → "radio stream programs update"
        $what = collect(explode('/', $path))
            ->reject(fn ($segment) => $segment === '' || ctype_digit($segment))
            ->map(fn ($segment) => str_replace(['-', '_'], ' ', Str::snake($segment)))
            ->implode(' ');
        $what = trim(preg_replace('~\s+~', ' ', $what));

        return [$section, $action, (self::SECTIONS[$section] ?? 'Portal') . ': ' . $what];
    }

    /** Remove secrets and shorten long values before they're stored. */
    public static function clean(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (in_array($key, self::NEVER_LOG_FIELDS, true) || Str::contains(Str::lower((string) $key), ['password', 'secret', 'token'])) {
                continue;
            }
            if ($value instanceof \Illuminate\Http\UploadedFile) {
                $out[$key] = '[file: ' . $value->getClientOriginalName() . ']';
            } elseif (is_array($value)) {
                $out[$key] = self::clean($value);
            } elseif (is_string($value) && mb_strlen($value) > 500) {
                $out[$key] = mb_substr($value, 0, 500) . '…';
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }
}
