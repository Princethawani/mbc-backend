<?php

namespace App\Listeners;

use App\Events\CommentUpdated;
use App\Http\Controllers\CommentController;

class CommentUpdatedListener
{
    protected $commentController;

    public function __construct(CommentController $commentController)
    {
        $this->commentController = $commentController;
    }

    public function handle(CommentUpdated $event)
    {
        $comment = $event->comment;

        // Logic to handle the CommentUpdated event
        // Call the respective method from your CommentController to store the comment

        if ($comment->isReply()) {
            $this->commentController->replyEvent($comment->userId, $comment->programId, $comment->content, $comment->parentId);
        } elseif ($comment->isReaction()) {
            $this->commentController->reactionEvent($comment->userId, $comment->programId, $comment->parentId, $comment->reactionId);
        } else {
            $this->commentController->storeEvent($comment->userId, $comment->programId, $comment->content);
        }
    }
}