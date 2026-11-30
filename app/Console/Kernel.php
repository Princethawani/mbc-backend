<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected $commands = [
        Commands\TranscodeTo240::class,
        Commands\TranscodeTo360::class,
        Commands\TranscodeTo480::class,
        Commands\TranscodeTo720::class,
        Commands\TranscodeTo1080::class,
    ];
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('hls240:generate240')->everyMinute()->runInBackground();
        $schedule->command('hls360:generate360')->everyMinute()->runInBackground();
        $schedule->command('hls480:generate480')->everyMinute()->runInBackground();
        $schedule->command('hls720:generate720')->everyMinute()->runInBackground();
        $schedule->command('hls1080:generate1080')->everyMinute()->runInBackground();
        $schedule->command('disposable:update')->weekly();
        // Activity log: delete entries older than ACTIVITY_LOG_KEEP_DAYS (default 365)
        $schedule->command('activitylog:clean')->dailyAt('02:30');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
