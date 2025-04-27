<?php

namespace App\Listeners;

use App\Events\NewProgram;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;

class NewProgramListener implements ShouldQueue
{
    /**
     * Handle the event.
     *
     * @param  NewProgram  $event
     * @return void
     */
    public function handle(NewProgram $event)
    {
        // Retrieve the program details from the event
        $name = $event->name;
        $programId = $event->programId;

        // Broadcast the program details over the WebSocket
        try {
            // Specify the channel name and event name
            $channel = 'comment';
            $eventName = 'new-program'; // Use a different variable name than $event

            // Data to be broadcasted
            $data = [
                'name' => $name,
                'programId' => $programId,
            ];

            // Trigger the event on the specified channel
            Broadcast::event($channel, $eventName, $data);

            Log::info('New program details broadcasted successfully');
        } catch (\Exception $e) {
            Log::error('Error broadcasting new program details: ' . $e->getMessage());
        }
    }
}