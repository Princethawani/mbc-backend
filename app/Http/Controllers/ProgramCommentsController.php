<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Reaction;
use App\Models\Reply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Mobile app: read a program's comments and a comment's replies, a page at a time.
 *
 *   GET /api/programs/{programId}/comments   newest first
 *   GET /api/comments/{commentId}/replies    oldest first (reads like a conversation)
 *
 * Both answer HTTP 200 with { status, msg, data: [...], meta: { next_cursor, has_more } }.
 * To load more, send meta.next_cursor back as ?cursor=. These replace POST /api/fetch-comments,
 * which stays for older app versions.
 */
class ProgramCommentsController extends Controller
{
    const DEFAULT_LIMIT = 20;
    const MAX_LIMIT = 50;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request, $programId): JsonResponse
    {
        $validator = Validator::make($request->query() + ['programId' => $programId], [
            'programId' => 'required|integer|exists:live_stream_settings,programId',
            'limit'     => 'nullable|integer|min:1|max:' . self::MAX_LIMIT,
            'since_id'  => 'nullable|integer|min:0',
            'cursor'    => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $userId = (int) $request->user()->id;

        $query = Comment::query()
            ->select('comments.*')
            ->where('programId', $programId)
            ->with('user:id,name,profile_photo_path')
            ->withCount(['reactions', 'replies'])
            ->addSelect(['my_reaction' => Reaction::select('reaction')
                ->whereColumn('commentId', 'comments.id')
                ->where('userId', $userId)
                ->limit(1)])
            ->orderByDesc('id');

        // Polling for new comments: only those newer than the newest one the app already shows.
        if ($request->filled('since_id')) {
            $query->where('comments.id', '>', (int) $request->query('since_id'));
        }

        $page = $query->cursorPaginate($this->limit($request));
        $countsByComment = $this->reactionCounts($page->getCollection()->pluck('id'));

        $data = $page->getCollection()->map(function (Comment $comment) use ($userId, $countsByComment) {
            return [
                'id'             => $comment->id,
                'content'        => $comment->content,
                'created_at'     => optional($comment->created_at)->toIso8601String(),
                'is_mine'        => (int) $comment->userId === $userId,
                'user'           => $this->user($comment->user),
                'userReaction'   => $comment->my_reaction,
                'totalReactions' => (int) $comment->reactions_count,
                'reactionCounts' => (object) ($countsByComment[$comment->id] ?? []),
                'replies_count'  => (int) $comment->replies_count,
            ];
        })->values();

        return $this->page('Comments retrieved successfully', $data, $page);
    }

    public function replies(Request $request, $commentId): JsonResponse
    {
        $validator = Validator::make($request->query() + ['commentId' => $commentId], [
            'commentId' => 'required|integer|exists:comments,id',
            'limit'     => 'nullable|integer|min:1|max:' . self::MAX_LIMIT,
            'cursor'    => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray(), isset($validator->failed()['commentId']['Exists']));
        }

        $userId = (int) $request->user()->id;

        $page = Reply::query()
            ->where('commentId', $commentId)
            ->with('user:id,name,profile_photo_path')
            ->orderBy('id')
            ->cursorPaginate($this->limit($request));

        $data = $page->getCollection()->map(function (Reply $reply) use ($userId) {
            return [
                'id'         => $reply->id,
                'commentId'  => (int) $reply->commentId,
                'content'    => $reply->content,
                'created_at' => optional($reply->created_at)->toIso8601String(),
                'is_mine'    => (int) $reply->userId === $userId,
                'user'       => $this->user($reply->user),
            ];
        })->values();

        return $this->page('Replies retrieved successfully', $data, $page);
    }

    private function limit(Request $request): int
    {
        return (int) ($request->query('limit') ?: self::DEFAULT_LIMIT);
    }

    /** [commentId => ['like' => 2, 'love' => 1]] for one page of comments, in a single query. */
    private function reactionCounts(Collection $commentIds): array
    {
        if ($commentIds->isEmpty()) {
            return [];
        }

        $counts = [];
        Reaction::query()
            ->whereIn('commentId', $commentIds)
            ->selectRaw('commentId, reaction, COUNT(*) as total')
            ->groupBy('commentId', 'reaction')
            ->get()
            ->each(function ($row) use (&$counts) {
                $counts[$row->commentId][$row->reaction] = (int) $row->total;
            });

        return $counts;
    }

    private function user($user): ?array
    {
        if (!$user) {
            return null; // author's account was deleted
        }

        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'avatar_url' => self::avatarUrl($user->profile_photo_path),
        ];
    }

    /**
     * Full URL for a stored profile photo, or null when there is none (the app shows its placeholder).
     * New uploads are stored as full URLs; older rows may hold "uploads/…" or a Jetstream
     * "profile-photos/…" path on the public disk.
     */
    public static function avatarUrl(?string $stored): ?string
    {
        $stored = trim((string) $stored);
        if ($stored === '') {
            return null;
        }
        if (Str::startsWith($stored, ['http://', 'https://'])) {
            return $stored;
        }

        $stored = ltrim($stored, '/');

        return Str::startsWith($stored, 'uploads/') ? asset($stored) : asset('storage/' . $stored);
    }

    private function page(string $message, Collection $data, $page): JsonResponse
    {
        return response()->json([
            'status' => 1,
            'msg'    => $message,
            'data'   => $data,
            'meta'   => [
                'next_cursor' => optional($page->nextCursor())->encode(),
                'has_more'    => $page->hasMorePages(),
            ],
        ], 200);
    }

    private function validationError(array $errors, bool $notFound = false): JsonResponse
    {
        return response()->json([
            'status' => 0,
            'msg'    => $notFound ? 'Comment not found' : 'Invalid request',
            'data'   => ['errors' => $errors],
        ], $notFound ? 404 : 422);
    }
}
