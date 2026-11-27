<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// class ProgramUpdated
// {
//     use Dispatchable, InteractsWithSockets, SerializesModels;

//     public $programData;

//     /**
//      * Create a new event instance.
//      *
//      * @param  array  $programData
//      * @return void
//      */
//     public function __construct(array $programData)
//     {
//         $this->programData = $programData;
//     }
// }

class ProgramUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $programData;

    /**
     * Create a new event instance.
     *
     * @param  array  $programData
     * @return void
     */
    public function __construct(array $programData)
    {
        $this->programData = $programData;
    }

    /**
     * Get the channels the event should be broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new Channel('comment'); // Specify the channel name here
    }
    public function broadcastAs()
    {
        return 'program-updated';
    }
}