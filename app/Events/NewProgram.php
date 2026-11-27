<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewProgram implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    use Dispatchable, SerializesModels;

    public $name;
    public $programId;

    /**
     * Create a new event instance.
     *
     * @param string $name
     */
    public function __construct($name, $programId)
    {
        $this->name = $name;
        $this->programId = $programId;
    }
    public function broadcastOn()
    {
    return new Channel('comment');
    }      
    public function broadcastAs()
    {
        return 'new-program';
    }
   
}
