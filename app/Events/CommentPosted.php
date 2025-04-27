<?php

namespace App\Events;

use App\Models\Comment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

//class CommentPosted implements ShouldBroadcast
//{
//    use Dispatchable, InteractsWithSockets, SerializesModels;
//
//    public $comment;
//
//    /**
//     * Create a new event instance.
//     *
//     * @param Comment $comment
//     * @return void
//     */
//    public function __construct(Comment $comment)
//    {
//        $this->comment = $comment;
//    }
//
//    /**
//     * Get the channels the event should broadcast on.
//     *
//     * @return \Illuminate\Broadcasting\Channel|array
//     */
//    public function broadcastOn()
//    {
//        return new Channel('program.' . $this->comment->programId); // broadcast on a channel specific to the program
//    }
//
//    /**
//     * Data to broadcast
//     */
//    public function broadcastWith()
//    {
//        return [
//            'id' => $this->comment->id,
//            'content' => $this->comment->content,
//            'user' => [
//                'id' => $this->comment->user->id,
//                'name' => $this->comment->user->name,
//                'profile_photo_path' => $this->comment->user->profile_photo_path,
//            ],
//        ];
//    }
//}

// app/Events/CommentPosted.php

//namespace App\Events;

//use App\Models\Comment;
//use Illuminate\Broadcasting\Channel;
//use Illuminate\Broadcasting\InteractsWithSockets;
//use Illuminate\Broadcasting\ShouldBroadcast;
//use Illuminate\Foundation\Events\Dispatchable;
//use Illuminate\Queue\SerializesModels;

class CommentPosted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $comment;

    // Constructor expects an instance of Comment
    public function __construct(Comment $comment)
    {
        $this->comment = $comment;
    }

    // Define the channel to broadcast on
    public function broadcastOn()
    {
        return new Channel('comments');  // Broadcast on the 'comments' channel
    }

    // Broadcast the necessary data (comment content, userId, etc.)
    public function broadcastWith()
    {
        return [
            'content' => $this->comment->content,
            'userId' => $this->comment->userId,
            'programId' => $this->comment->programId
        ];
    }
}
