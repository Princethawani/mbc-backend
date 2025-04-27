<?php

namespace App\Listeners;

use App\Events\FetchComments;
use App\Models\Comment;
use App\Models\Reply;
use Illuminate\Support\Facades\Broadcast;

class FetchCommentsListener
{

    public function handle(FetchComments $event)
    {
        // Fetch only non-deleted comments and reactions
        $comments = Comment::with(['user', 'replies.user', 'reactions.user'])
            ->where('programId', $event->programId)
            ->whereNull('parentId')
            ->where('deleted', false)
            ->get();

        $result = [];

        foreach ($comments as $comment) {
            $commentData = [
                'commentId' => $comment->id,
                'userId' => $comment->userId,
                'userName' => $comment->user->name,
                'programId' => $comment->programId,
                'content' => $comment->content,
                'createdAt' => $comment->created_at,
                'replies' => [],
                'reactions' => [],
            ];

            // Check if the comment has replies
            if ($comment->replies) {
                foreach ($comment->replies as $reply) {
                    // Assuming replies also have a 'deleted' flag
                    if (!$reply->deleted) {
                        $commentData['replies'][] = [
                            'replyId' => $reply->id,
                            'userId' => $reply->userId,
                            'userName' => $reply->user->name,
                            'programId' => $reply->programId,
                            'content' => $reply->content,
                            'createdAt' => $reply->created_at,
                        ];
                    }
                }
            }

            // Check if the comment has reactions
            if ($comment->reactions) {
                foreach ($comment->reactions as $reaction) {
                    // Assuming reactions also have a 'deleted' flag
                    if (!$reaction->deleted) {
                        $reactionData = [
                            'reactionId' => $reaction->id,
                            'userId' => $reaction->userId,
                            'userName' => $reaction->user->name,
                            'programId' => $reaction->programId,
                            'parentId' => $reaction->parentId,
                            'reaction' => $reaction->reaction,
                            'createdAt' => $reaction->created_at, 
                        ];

                        $commentData['reactions'][] = $reactionData;
                    }
                }
            }

            $result[] = $commentData;
        }

        // Broadcast the FetchComments event with the updated result
        Broadcast::event(new FetchComments($result))->toOthers();
    }
}

