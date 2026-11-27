<?php

namespace App\Listeners;

use App\Events\NewProgram;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendRadioProgramData

{
    use InteractsWithQueue;

    public function handle(NewProgram $event)
    {
        $programId = $event->programId;
        $name = $event->name;

        // Broadcast the program data over the channel
        Broadcast::channel('radio-programs', function ($user) use ($programId, $name) {
            return [
                'programId' => $programId,
                'name' => $name,
            ];
        });
    }
}
