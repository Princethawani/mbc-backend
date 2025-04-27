<?php

namespace App\Http\Controllers;

use App\Models\News_Comments;
// use App\Models\RadioStreamProgram;
use Illuminate\Http\Request;
use App\Events\CommentUpdated;
use App\Events\FetchComments;
// use App\Events\ProgramUpdated;   

class RepliesNewsController extends Controller
{   
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request, $newsId)
    {
        $userId = $request->input('userId');

        $comments = News_Comments::with('user', 'replies', 'reactions')
            ->whereNull('parentId')
            ->where('newsId', $newsId)
            ->get();

        $result = [];

        foreach ($comments as $comment) {
            $commentData = [
                'newsId' => $newsId,
                'commentId' => $comment->id,
                'userId' => $comment->userId,
                'userName' => $comment->user->name,
                'content' => $comment->content,
                'replies' => [],
                'reactions' => [],
            ];

            if ($comment->replies) {
                foreach ($comment->replies as $reply) {
                    $commentData['replies'][] = [
                        'replyId' => $reply->id,
                        'userId' => $reply->userId,
                        'userName' => $reply->user->name,
                        'content' => $reply->content,
                    ];
                }
            }

            if ($comment->reactions) {
                foreach ($comment->reactions as $reaction) {
                    $reactionData = [
                        'reactionId' => $reaction->id,
                        'userId' => $reaction->userId,
                        'userName' => $reaction->user->name,
                        'parentId' => $reaction->parentId,
                        'reactionId' => $reaction->reactionId,
                    ];

                    if ($userId && $userId == $reaction->userId) {
                        $commentData['userReaction'] = $reactionData;
                    }

                    $commentData['reactions'][] = $reactionData;
                }
            }

            $result[] = $commentData;
        }

        broadcast(new FetchComments($result))->toOthers();

        return response()->json($result);
    }
}