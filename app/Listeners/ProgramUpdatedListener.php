<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Events\ProgramUpdated;

class ProgramUpdatedListener implements ShouldQueue
{
    /**
     * Handle the event.
     *
     * @param  ProgramUpdated  $event
     * @return void
     */
    public function handle(ProgramUpdated $event)
    {
        // Access the program data
        $programData = $event->programData;
        
        // Handle the program update, e.g., update UI, display a notification, etc.
    }
}
