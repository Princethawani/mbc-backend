<?php

namespace App\Services;

use App\Mail\ApprovalNotification;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Department approval workflow.
 *
 * Staff in a department submit content; the department's approver (or a Super Admin)
 * approves it before it shows in the app. Approvers and Super Admins publish directly.
 *
 *   New item by staff     → "pending"         (hidden from the app)
 *   Edit by staff         → "changes_pending" (stays visible; approver reviews the changes)
 *   Approve               → "approved"        (visible)
 *   Reject (with reason)  → "rejected"        (hidden until fixed and resubmitted)
 */
class Approvals
{
    public const DEPARTMENTS = [
        'news'       => ['label' => 'News',       'approver_role' => 'News Editor'],
        'programmes' => ['label' => 'Programmes', 'approver_role' => 'Programmes Approver'],
        'commercial' => ['label' => 'Commercial', 'approver_role' => 'Commercial Approver'],
    ];

    /** Content that needs approval. "media" lists columns shown as previews (image|video|audio). */
    public const TYPES = [
        'news' => [
            'label' => 'News article', 'table' => 'news', 'department' => 'news',
            'edit_route' => 'edit-news', 'icon' => 'bx-news',
            'media' => ['attachmentUrl' => 'image', 'attachmentUrl2' => 'image', 'attachmentUrl3' => 'image'],
        ],
        'program' => [
            'label' => 'TV program', 'table' => 'programs', 'department' => 'programmes',
            'edit_route' => 'edit-program', 'icon' => 'bx-tv',
            'media' => ['thumbnailUrl' => 'image', 'videoUrl' => 'video'],
        ],
        'advert' => [
            'label' => 'Video advert', 'table' => 'advertisements', 'department' => 'commercial',
            'edit_route' => 'edit-advert', 'icon' => 'bx-movie-play',
            'media' => ['videoUrl' => 'video'],
        ],
        'radio_advert' => [
            'label' => 'Radio advert', 'table' => 'radio_adverts', 'department' => 'commercial',
            'edit_route' => 'edit-radio-advert', 'icon' => 'bx-radio',
            'media' => ['audioUrl' => 'audio'],
        ],
        'promo_advert' => [
            'label' => 'Promo advert', 'table' => 'promo_adverts', 'department' => 'commercial',
            'edit_route' => 'edit-promo-advert', 'icon' => 'bx-movie',
            'media' => ['videoUrl' => 'video'],
        ],
    ];

    /** Statuses the mobile app may show. */
    public const VISIBLE_IN_APP = ['approved', 'changes_pending'];

    private const IGNORED_FIELDS = ['created_at', 'updated_at', 'approval_status'];

    // ------------------------------------------------------------------ permissions

    public static function canApprove(?User $user, string $department): bool
    {
        if (!$user || !isset(self::DEPARTMENTS[$department])) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->hasRole(self::DEPARTMENTS[$department]['approver_role']);
    }

    /** Departments this user can approve for. */
    public static function departmentsFor(?User $user): array
    {
        return array_values(array_filter(array_keys(self::DEPARTMENTS), fn ($d) => self::canApprove($user, $d)));
    }

    public static function isApprover(?User $user): bool
    {
        return self::departmentsFor($user) !== [];
    }

    // ------------------------------------------------------------------ submitting

    /**
     * Collect the fields about to change. Call right BEFORE $model->save() on an edit.
     * Long text is shortened so the request stays readable.
     */
    public static function diff(Model $model): array
    {
        $changes = [];
        foreach ($model->getDirty() as $field => $new) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }
            $old = $model->getOriginal($field);
            if ((string) $old === (string) $new) {
                continue;
            }
            $changes[$field] = ['old' => self::shorten($old), 'new' => self::shorten($new)];
        }

        return $changes;
    }

    /**
     * Register a new item ($action = "create") or an edit ("update") after it was saved,
     * set its approval status and notify the approvers. Returns the request, or null when
     * an edit changed nothing.
     */
    public static function submit(string $type, Model $record, string $action, array $changes = []): ?ApprovalRequest
    {
        $config = self::type($type);
        $department = $config['department'];
        $user = auth()->user();
        $id = (int) $record->getKey();

        if ($action === 'update' && $changes === []) {
            return null;
        }

        $current = (string) DB::table($config['table'])->where('id', $id)->value('approval_status');
        $byApprover = self::canApprove($user, $department);

        if ($byApprover) {
            $newStatus = 'approved';
        } elseif ($action === 'create') {
            $newStatus = 'pending';
        } else {
            // Edits keep live content visible while they are reviewed.
            $newStatus = in_array($current, self::VISIBLE_IN_APP, true) ? 'changes_pending' : 'pending';
        }

        $result = DB::transaction(function () use ($type, $config, $department, $user, $id, $action, $changes, $byApprover, $newStatus) {
            DB::table($config['table'])->where('id', $id)->update(['approval_status' => $newStatus]);

            $open = ApprovalRequest::where('approvable_type', $type)->where('approvable_id', $id)
                ->where('status', 'pending')->latest('id')->first();

            if ($byApprover) {
                // An approver publishing (or editing) settles anything still waiting.
                if ($open) {
                    $open->update(['status' => 'approved', 'reviewed_by' => optional($user)->id, 'reviewed_at' => now(),
                        'review_comment' => 'Approved when the approver edited it.']);
                }
                return ApprovalRequest::create([
                    'approvable_type' => $type, 'approvable_id' => $id, 'department' => $department,
                    'action' => $action, 'status' => 'approved', 'changes' => $changes ?: null,
                    'submitted_by' => optional($user)->id, 'reviewed_by' => optional($user)->id, 'reviewed_at' => now(),
                    'review_comment' => 'Published directly by an approver.',
                ]);
            }

            if ($open) {
                // Fold further edits into the request that is already waiting.
                $merged = $open->changes ?? [];
                foreach ($changes as $field => $change) {
                    $merged[$field] = ['old' => $merged[$field]['old'] ?? $change['old'], 'new' => $change['new']];
                }
                $open->update(['changes' => $merged ?: null, 'submitted_by' => optional($user)->id]);
                $open->touch();
                $request = $open;
            } else {
                $request = ApprovalRequest::create([
                    'approvable_type' => $type, 'approvable_id' => $id, 'department' => $department,
                    'action' => $action, 'status' => 'pending', 'changes' => $changes ?: null,
                    'submitted_by' => optional($user)->id,
                ]);
            }

            self::afterCommit(fn () => self::notifyApprovers($request));

            return $request;
        });

        AuditLog::content($type, $id, $action === 'create' ? 'created' : 'updated', $changes, [
            'approval' => $byApprover ? 'Published directly (approver)' : ($newStatus === 'changes_pending' ? 'Changes sent for approval' : 'Sent for approval'),
        ]);

        return $result;
    }

    /** Called right before an item is deleted: logs the deletion and closes open requests. */
    public static function withdraw(string $type, int $id): void
    {
        AuditLog::content($type, $id, 'deleted');

        ApprovalRequest::where('approvable_type', $type)->where('approvable_id', $id)
            ->where('status', 'pending')
            ->update(['status' => 'withdrawn', 'review_comment' => 'Item deleted.', 'updated_at' => now()]);
    }

    /** Success message after saving: tells staff when their work is waiting for approval. */
    public static function message(?ApprovalRequest $request, string $saved): string
    {
        if (!$request || $request->status !== 'pending') {
            return $saved;
        }
        $approver = self::DEPARTMENTS[$request->department]['label'] . ' approver';

        return $request->action === 'create'
            ? "Submitted for approval. It will appear in the app once the {$approver} approves it."
            : "Changes saved and sent to the {$approver} for review. The current version stays in the app meanwhile.";
    }

    // ------------------------------------------------------------------ deciding

    /**
     * Approve or reject a pending request. Throws when the user may not decide it
     * or it is no longer pending.
     */
    public static function decide(ApprovalRequest $request, User $reviewer, bool $approve, ?string $comment = null): ApprovalRequest
    {
        if (!self::canApprove($reviewer, $request->department)) {
            abort(403, 'You are not an approver for ' . self::DEPARTMENTS[$request->department]['label'] . '.');
        }
        if ($request->status !== 'pending') {
            abort(409, 'This request has already been ' . $request->status . '.');
        }
        if (!$approve && trim((string) $comment) === '') {
            abort(422, 'Please give a reason when rejecting.');
        }

        $config = self::type($request->approvable_type);

        DB::transaction(function () use ($request, $reviewer, $approve, $comment, $config) {
            $request->update([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_comment' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
            ]);
            DB::table($config['table'])->where('id', $request->approvable_id)
                ->update(['approval_status' => $approve ? 'approved' : 'rejected']);
        });

        $title = DB::table($config['table'])->where('id', $request->approvable_id)->value('title');
        AuditLog::record('approvals', $approve ? 'approved' : 'rejected',
            ($approve ? 'Approved ' : 'Sent back ') . Str::lower($config['label']) . ($title ? " \"{$title}\"" : ''),
            $request->approvable_type, $request->approvable_id, $title, [],
            array_filter(['comment' => $request->review_comment, 'submitted_by' => optional($request->submitter)->name]), $reviewer);

        \Illuminate\Support\Facades\Cache::forget('approvals.pending.' . $reviewer->id);
        self::afterCommit(fn () => self::notifySubmitter($request->fresh()));

        return $request;
    }

    // ------------------------------------------------------------------ reading

    public static function type(string $type): array
    {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException("Unknown approval type '$type'.");
        }

        return self::TYPES[$type];
    }

    /** The content row behind a request (null if it was deleted). */
    public static function record(ApprovalRequest $request): ?object
    {
        return DB::table(self::type($request->approvable_type)['table'])->where('id', $request->approvable_id)->first();
    }

    /** Pending requests this user can decide. */
    public static function pendingCountFor(?User $user): int
    {
        $departments = self::departmentsFor($user);
        if ($departments === []) {
            return 0;
        }
        try {
            return ApprovalRequest::where('status', 'pending')->whereIn('department', $departments)->count();
        } catch (\Illuminate\Database\QueryException $e) {
            return 0; // approvals migration not run yet
        }
    }

    /**
     * Latest request per item, for badges on content lists: [id => ApprovalRequest].
     * @param iterable<int> $ids
     */
    public static function latestFor(string $type, iterable $ids): Collection
    {
        $ids = collect($ids)->filter()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        try {
            return ApprovalRequest::where('approvable_type', $type)->whereIn('approvable_id', $ids)
                ->orderBy('id')->get()->keyBy('approvable_id');
        } catch (\Illuminate\Database\QueryException $e) {
            return collect(); // approvals migration not run yet
        }
    }

    /** [css class, label] for an approval_status value. */
    public static function badge(?string $status): array
    {
        switch ($status) {
            case 'pending':         return ['bg-label-warning', 'Pending approval'];
            case 'changes_pending': return ['bg-label-info', 'Changes pending'];
            case 'rejected':        return ['bg-label-danger', 'Rejected'];
            case 'approved':        return ['bg-label-success', 'Approved'];
            default:                return ['bg-label-secondary', ucfirst((string) $status)];
        }
    }

    // ------------------------------------------------------------------ notifications

    private static function notifyApprovers(ApprovalRequest $request): void
    {
        $config = self::type($request->approvable_type);
        $department = self::DEPARTMENTS[$request->department];
        $record = self::record($request);
        $submitter = $request->submitter;

        $recipients = self::usersWithRole($department['approver_role']);
        if ($recipients->isEmpty()) {
            // Nobody holds the approver role yet: Super Admins must not miss it.
            $recipients = self::usersWithRole('Super Admin');
        }
        $recipients = $recipients->reject(fn ($u) => $submitter && $u->id === $submitter->id);

        $what = $request->action === 'create' ? 'New ' . Str::lower($config['label']) : 'Changes to a ' . Str::lower($config['label']);
        $title = $record->title ?? ('#' . $request->approvable_id);

        foreach ($recipients as $approver) {
            self::mail($approver, new ApprovalNotification(
                "Approval needed: {$title}",
                "{$what} needs your approval",
                [
                    ($submitter ? $submitter->name : 'A staff member') . " submitted \"{$title}\" ({$department['label']}).",
                    $request->action === 'create'
                        ? 'It will appear in the app once you approve it.'
                        : 'The current version stays in the app while you review the changes.',
                ],
                'Review in the portal',
                route('approvals.index', ['department' => $request->department])
            ));
        }
    }

    private static function notifySubmitter(ApprovalRequest $request): void
    {
        $submitter = $request->submitter;
        if (!$submitter || !$submitter->email || $request->reviewed_by === $submitter->id) {
            return;
        }

        $config = self::type($request->approvable_type);
        $record = self::record($request);
        $title = $record->title ?? ('#' . $request->approvable_id);
        $approved = $request->status === 'approved';
        $reviewer = optional($request->reviewer)->name ?? 'An approver';

        $lines = [$approved
            ? "{$reviewer} approved \"{$title}\". It is now visible in the app."
            : "{$reviewer} sent \"{$title}\" back. It is hidden from the app until it is fixed and approved."];
        if ($request->review_comment) {
            $lines[] = ($approved ? 'Comment: ' : 'Reason: ') . $request->review_comment;
        }

        self::mail($submitter, new ApprovalNotification(
            ($approved ? 'Approved: ' : 'Changes requested: ') . $title,
            $config['label'] . ($approved ? ' approved' : ' needs changes'),
            $lines,
            $approved ? 'Open in the portal' : 'Edit it',
            route($config['edit_route'], ['id' => $request->approvable_id])
        ));
    }

    /** Users holding a role (no exception if the role doesn't exist, unlike User::role()). */
    private static function usersWithRole(string $role): Collection
    {
        return User::whereHas('roles', fn ($q) => $q->where('name', $role)->where('guard_name', 'web'))->get();
    }

    private static function mail(User $to, ApprovalNotification $mail): void
    {
        if (!$to->email) {
            return;
        }
        try {
            Mail::to($to->email, $to->name)->send($mail);
        } catch (\Throwable $e) {
            // Email trouble must never block an approval.
            Log::warning('Approval email failed', ['to' => $to->id, 'error' => $e->getMessage()]);
        }
    }

    /** Send emails after the response, so a slow mail server doesn't slow the page. */
    private static function afterCommit(callable $callback): void
    {
        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            $callback();
            return;
        }
        app()->terminating($callback);
    }

    private static function shorten($value)
    {
        if (is_string($value) && mb_strlen($value) > 1000) {
            return mb_substr($value, 0, 1000) . '…';
        }

        return $value;
    }
}
