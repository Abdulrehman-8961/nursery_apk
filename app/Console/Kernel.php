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
        $schedule->command('nursery:charge')->dailyAt((string) config('services.square.charge_time', '00:00'));

        // Daily attendance summary email (all nurseries).
        // Runs daily at 18:00 in app timezone (config('app.timezone')).
        $schedule->command('attendance:send-daily --email')
            ->dailyAt('18:00')
            ->timezone(config('app.timezone'))
            ->withoutOverlapping();

        // Parent Fees: overdue invoice reminders to parents.
        $schedule->command('invoices:send-reminders')
            ->dailyAt('09:00')
            ->timezone(config('app.timezone'))
            ->withoutOverlapping();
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
