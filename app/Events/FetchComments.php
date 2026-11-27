<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FetchComments implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;



    public $comments;

    /**
     * Create a new event instance.
     *
     * @param  array  $comments
     * @return void
     */
   
     public function __construct(array $comments)
     {
         $this->comments = $comments;
     }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    // public function broadcastOn()
    // {
    //     $userId = auth()->user()->id; // Get the user ID
    //     return new Channel('comment.' . $userId);
    // }
    public function broadcastOn()
    {
        return new Channel('comment');
    }

    public function broadcastAs()
    {
        return 'fetch-comments';
    }
}
