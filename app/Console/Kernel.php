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
    protected function schedule(Schedule $schedule)
    {
        // mygym Automation Centre
        $schedule->command('automation:process-due')->everyMinute()->withoutOverlapping();
        $schedule->command('automation:sync-whatsapp-templates')->everySixHours()->withoutOverlapping();
        $schedule->command('biometric:sync-access')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('attendance:auto-checkout')->dailyAt('23:55')->withoutOverlapping();
        // Membership expiry / inactivity scanning are added as queued jobs; no fake triggers are exposed.
        // $schedule->command('inspire')->hourly();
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
